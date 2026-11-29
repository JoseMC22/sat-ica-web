<?php

declare(strict_types=1);

namespace App\Http\Controllers\About;

use App\Http\Controllers\Controller;
use App\Http\Requests\AboutPageRequest;
use App\Models\AboutPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Admin CRUD for the institutional pages of "Quiénes Somos" (S10).
 *
 * Same discipline as the other admin modules (S3): every write goes through
 * App\Http\Requests\AboutPageRequest (SafeInput + HTMLPurifier allowlist on the
 * body, Spanish messages) and the model is audited (S2). Deleting is a soft
 * delete, so the institutional history and its audit trail stay recoverable.
 *
 * The `key` is not editable from the listing filters: it is a stable machine
 * identifier and the FormRequest validates it against the slug pattern.
 */
class AboutPageController extends Controller
{
    /**
     * Listing of every institutional page, published or not.
     */
    public function index(): View
    {
        return \view('admin.about.pages.index', [
            'pages' => AboutPage::query()->orderBy('key')->get(),
        ]);
    }

    /**
     * Creation form.
     */
    public function create(): View
    {
        return \view('admin.about.pages.create', [
            'page' => null,
        ]);
    }

    /**
     * Store a new page.
     */
    public function store(AboutPageRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $data['published'] = $request->boolean('published');

        $page = AboutPage::create($data);

        return \redirect()
            ->route('admin.about-pages.index')
            ->with('status', "Página «{$page->title}» creada correctamente.");
    }

    /**
     * Edit form.
     */
    public function edit(AboutPage $aboutPage): View
    {
        return \view('admin.about.pages.edit', [
            'page' => $aboutPage,
        ]);
    }

    /**
     * Update an existing page.
     */
    public function update(AboutPageRequest $request, AboutPage $aboutPage): RedirectResponse
    {
        $data = $request->validated();

        $data['published'] = $request->boolean('published');

        $aboutPage->update($data);

        return \redirect()
            ->route('admin.about-pages.index')
            ->with('status', "Página «{$aboutPage->title}» actualizada correctamente.");
    }

    /**
     * Soft delete a page (history and audit trail stay recoverable).
     */
    public function destroy(AboutPage $aboutPage): RedirectResponse
    {
        $title = $aboutPage->title;

        $aboutPage->delete();

        return \redirect()
            ->route('admin.about-pages.index')
            ->with('status', "Página «{$title}» eliminada correctamente.");
    }
}
