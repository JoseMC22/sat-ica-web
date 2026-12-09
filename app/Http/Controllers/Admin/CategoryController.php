<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Categories of the news module (S3).
 *
 * Categories are a tool of the article module, not a module of the press area:
 * there is no entry of their own in the module bar and the listing is reached
 * from the article tray, like the home hero from the banners listing.
 *
 * Every action requires the `categories.manage` permission. The route group
 * already restricts the area to the editorial roles; this screen adds the
 * permission the role matrix grants the newsroom for exactly this tool.
 *
 * A category with articles is never deleted: the articles keep their category
 * and the refusal is explained in Spanish. The categories table has no foreign
 * key from `articles`, so blocking it here is the only thing that keeps a
 * deletion from orphaning published news.
 *
 * For the same reason the slug freezes as soon as an article files under the
 * category (S5): the stored slug is the link the news already circulate with.
 * self::slugIsLocked() is the single answer both the edit form and
 * CategoryRequest rely on.
 */
class CategoryController extends Controller
{
    /**
     * Listing of every category with how many articles it files.
     */
    public function index(Request $request): View
    {
        $this->ensureCanManageCategories($request);

        return \view('admin.categories.index', [
            'categories' => Category::query()
                ->withCount('articles')
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Store a new category.
     *
     * The slug arrives already derived from the name when it was left empty
     * (CategoryRequest::prepareForValidation) and already checked for
     * uniqueness against the stored value.
     */
    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        return \redirect()
            ->route('admin.categories.index')
            ->with('status', "Categoría «{$category->name}» creada correctamente.");
    }

    /**
     * Edit form of a single category.
     */
    public function edit(Request $request, Category $category): View
    {
        $this->ensureCanManageCategories($request);

        return \view('admin.categories.edit', [
            'category'   => $category,
            'slugLocked' => self::slugIsLocked($category),
        ]);
    }

    /**
     * Update an existing category.
     */
    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();

        if (self::slugIsLocked($category)) {
            unset($data['slug']);
        }

        $category->update($data);

        return \redirect()
            ->route('admin.categories.index')
            ->with('status', "Categoría «{$category->name}» actualizada correctamente.");
    }

    /**
     * Delete a category, unless it still files articles.
     */
    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $this->ensureCanManageCategories($request);

        $articles = $category->articles()->count();

        if ($articles > 0) {
            // Nothing is deleted: the news keep the category they were filed
            // under, and the message says how many are in the way.
            return \redirect()
                ->route('admin.categories.index')
                ->with('error', \sprintf(
                    'No se puede eliminar la categoría «%s»: tiene %d %s.',
                    $category->name,
                    $articles,
                    $articles === 1 ? 'noticia asignada' : 'noticias asignadas',
                ));
        }

        $name = $category->name;

        $category->delete();

        return \redirect()
            ->route('admin.categories.index')
            ->with('status', "Categoría «{$name}» eliminada correctamente.");
    }

    /**
     * Slug of a category that is already the link of a news story.
     *
     * Same rule as the article editor (ArticleController::slugIsLocked), one
     * level up: the slug of a category is the URL its news are reached through,
     * so it stops being editable the moment the first article depends on it.
     */
    public static function slugIsLocked(Category $category): bool
    {
        return $category->articles()->exists();
    }

    /**
     * The screen is for whoever holds `categories.manage`.
     */
    private function ensureCanManageCategories(Request $request): void
    {
        $user = $request->user();

        \abort_unless($user instanceof User && $user->can('categories.manage'), 403);
    }
}
