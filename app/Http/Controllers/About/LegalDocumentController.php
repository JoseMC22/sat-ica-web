<?php

declare(strict_types=1);

namespace App\Http\Controllers\About;

use App\Http\Controllers\Controller;
use App\Http\Requests\LegalDocumentRequest;
use App\Models\LegalDocument;
use App\Services\SecureFileUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;

/**
 * Admin CRUD for the institutional normativa (S10).
 *
 * Every write goes through App\Http\Requests\LegalDocumentRequest and the
 * document itself through App\Services\SecureFileUpload::uploadDocument(),
 * which keeps the original PDF/image bytes while applying the same
 * extension/MIME/magic-byte checks as the image pipeline (S3). The model is
 * audited (S2) and deleting is a soft delete.
 */
class LegalDocumentController extends Controller
{
    public function __construct(private readonly SecureFileUpload $uploads) {}

    /**
     * Listing of every legal document, published or not.
     */
    public function index(): View
    {
        return \view('admin.about.legal-documents.index', [
            'documents' => LegalDocument::query()
                ->orderBy('document_type')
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
        return \view('admin.about.legal-documents.create', [
            'document' => null,
            'types'    => LegalDocument::TYPE_LABELS,
        ]);
    }

    /**
     * Store a new legal document.
     */
    public function store(LegalDocumentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        unset($data['file']);

        $data['published'] = $request->boolean('published');
        $data['file_path'] = $this->storeDocument($request->file('file'));

        $document = LegalDocument::create($data);

        return \redirect()
            ->route('admin.legal-documents.index')
            ->with('status', "Documento «{$document->title}» creado correctamente.");
    }

    /**
     * Edit form.
     */
    public function edit(LegalDocument $legalDocument): View
    {
        return \view('admin.about.legal-documents.edit', [
            'document' => $legalDocument,
            'types'    => LegalDocument::TYPE_LABELS,
        ]);
    }

    /**
     * Update a document, replacing the file only when a new one is submitted.
     */
    public function update(LegalDocumentRequest $request, LegalDocument $legalDocument): RedirectResponse
    {
        $data = $request->validated();

        unset($data['file']);

        $data['published'] = $request->boolean('published');

        if ($request->hasFile('file')) {
            $data['file_path'] = $this->storeDocument($request->file('file'));
        }

        $legalDocument->update($data);

        return \redirect()
            ->route('admin.legal-documents.index')
            ->with('status', "Documento «{$legalDocument->title}» actualizado correctamente.");
    }

    /**
     * Soft delete a document (history and audit trail stay recoverable).
     */
    public function destroy(LegalDocument $legalDocument): RedirectResponse
    {
        $title = $legalDocument->title;

        $legalDocument->delete();

        return \redirect()
            ->route('admin.legal-documents.index')
            ->with('status', "Documento «{$title}» eliminado correctamente.");
    }

    /**
     * Persist the upload through the document pipeline (no WebP re-encoding).
     */
    private function storeDocument(mixed $file): string
    {
        if (! $file instanceof UploadedFile) {
            throw $this->invalidResponse('file', 'Debe adjuntar el archivo del documento.');
        }

        try {
            return $this->uploads->uploadDocument($file, 'public', 'legal-documents');
        } catch (\InvalidArgumentException $e) {
            throw $this->invalidResponse('file', $e->getMessage());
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
