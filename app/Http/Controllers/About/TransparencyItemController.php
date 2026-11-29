<?php

declare(strict_types=1);

namespace App\Http\Controllers\About;

use App\Http\Controllers\Controller;
use App\Http\Requests\TransparencyItemRequest;
use App\Models\TransparencyItem;
use App\Services\SecureFileUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;

/**
 * Admin CRUD for the transparency portal items (S10).
 *
 * Same discipline as the normativa module: FormRequest validation, audited
 * model (S2), soft deletes and the document through
 * App\Services\SecureFileUpload::uploadDocument() (S3).
 */
class TransparencyItemController extends Controller
{
    public function __construct(private readonly SecureFileUpload $uploads) {}

    /**
     * Listing of every transparency item, published or not.
     */
    public function index(): View
    {
        return \view('admin.about.transparency-items.index', [
            'items' => TransparencyItem::query()
                ->orderByDesc('published_at')
                ->orderBy('title')
                ->get(),
        ]);
    }

    /**
     * Creation form.
     */
    public function create(): View
    {
        return \view('admin.about.transparency-items.create', [
            'item' => null,
        ]);
    }

    /**
     * Store a new transparency item.
     */
    public function store(TransparencyItemRequest $request): RedirectResponse
    {
        $data = $request->validated();

        unset($data['document']);

        $data['published']     = $request->boolean('published');
        $data['document_path'] = $this->storeDocument($request->file('document'));

        $item = TransparencyItem::create($data);

        return \redirect()
            ->route('admin.transparency-items.index')
            ->with('status', "Documento de transparencia «{$item->title}» creado correctamente.");
    }

    /**
     * Edit form.
     */
    public function edit(TransparencyItem $transparencyItem): View
    {
        return \view('admin.about.transparency-items.edit', [
            'item' => $transparencyItem,
        ]);
    }

    /**
     * Update an item, replacing the file only when a new one is submitted.
     */
    public function update(TransparencyItemRequest $request, TransparencyItem $transparencyItem): RedirectResponse
    {
        $data = $request->validated();

        unset($data['document']);

        $data['published'] = $request->boolean('published');

        if ($request->hasFile('document')) {
            $data['document_path'] = $this->storeDocument($request->file('document'));
        }

        $transparencyItem->update($data);

        return \redirect()
            ->route('admin.transparency-items.index')
            ->with('status', "Documento de transparencia «{$transparencyItem->title}» actualizado correctamente.");
    }

    /**
     * Soft delete an item (history and audit trail stay recoverable).
     */
    public function destroy(TransparencyItem $transparencyItem): RedirectResponse
    {
        $title = $transparencyItem->title;

        $transparencyItem->delete();

        return \redirect()
            ->route('admin.transparency-items.index')
            ->with('status', "Documento de transparencia «{$title}» eliminado correctamente.");
    }

    /**
     * Persist the optional upload through the document pipeline.
     */
    private function storeDocument(mixed $file): string
    {
        if (! $file instanceof UploadedFile) {
            throw $this->invalidResponse('document', 'Debe adjuntar el archivo del documento.');
        }

        try {
            return $this->uploads->uploadDocument($file, 'public', 'transparency-items');
        } catch (\InvalidArgumentException $e) {
            throw $this->invalidResponse('document', $e->getMessage());
        }
    }

    /**
     * 422 answer carrying a single field error (HTMX/admin contract).
     */
    private function invalidResponse(string $field, string $message): HttpResponseException
    {
        return new HttpResponseException(
            \response()->json([
                'message' => 'Los datos enviados no son válidos.',
                'errors'  => [$field => [$message]],
            ], 422),
        );
    }
}
