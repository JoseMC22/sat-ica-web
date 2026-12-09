<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Pantalla de categorías del módulo de Noticias (S3).
 *
 * Las categorías son una herramienta del módulo de Noticias, no un módulo del
 * área de prensa: no tienen entrada propia en la barra de módulos y se llegan
 * desde la bandeja de artículos, igual que el banner principal desde Banners.
 *
 * El permiso `categories.manage` existe desde el sembrado de roles y hasta ahora
 * no tenía uso: estas pruebas fijan que la pantalla lo exige, que el slug es
 * único y se genera del nombre, y que una categoría con noticias asignadas no
 * se puede borrar.
 *
 * @internal
 *
 * @small
 */
class AdminCategoriesTest extends TestCase
{
    /**
     * S3: el índice exige `categories.manage`; un rol que no lo tiene no entra.
     */
    public function testIndexRequiresTheCategoriesPermission(): void
    {
        $author = User::factory()->create();
        $author->assignRole('author');

        $this->actingAs($author)->get('/admin/categorias')->assertForbidden();
    }

    /**
     * S3: el permiso —no el rol— es lo que decide. Un editor al que se le quitó
     * `categories.manage` sigue teniendo acceso al área de prensa y aun así no
     * entra a las categorías.
     */
    public function testIndexIsRefusedToAnEditorWhoseRoleLostThePermission(): void
    {
        $editor = $this->editor();

        Role::findByName('editor', 'web')->revokePermissionTo('categories.manage');
        \app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($editor)->get('/admin/categorias')->assertForbidden();
    }

    /**
     * S3: la lista muestra cada categoría con el número de noticias que la usan.
     */
    public function testIndexListsEveryCategoryWithItsArticleCount(): void
    {
        $editor = $this->editor();

        $prensa = Category::factory()->create([
            'name'        => 'Prensa',
            'slug'        => 'prensa',
            'description' => 'Cobertura diaria.',
        ]);

        $sinUso = Category::factory()->create([
            'name'        => 'Comunicados',
            'slug'        => 'comunicados',
            'description' => null,
        ]);

        Article::factory()->count(3)->create(['user_id' => $editor->id, 'category_id' => $prensa->id]);

        $unaSola = Category::factory()->create(['name' => 'Agenda', 'slug' => 'agenda']);
        Article::factory()->create(['user_id' => $editor->id, 'category_id' => $unaSola->id]);

        $response = $this->actingAs($editor)->get('/admin/categorias')->assertOk();

        $response->assertSee('Prensa')
            ->assertSee('prensa')
            ->assertSee('3 noticias')
            ->assertSee('Agenda')
            ->assertSee('1 noticia')
            ->assertDontSee('1 noticias')
            ->assertSee('Comunicados')
            ->assertSee('Sin noticias')
            ->assertSee(\route('admin.categories.edit', $prensa), false)
            ->assertSee(\route('admin.categories.destroy', $sinUso), false);
    }

    /**
     * S3: el alta genera el slug desde el nombre cuando no se escribe uno.
     */
    public function testStoreGeneratesTheSlugFromTheName(): void
    {
        $editor = $this->editor();

        $response = $this->actingAs($editor)->post('/admin/categorias', [
            'name'        => 'Comunicados Oficiales',
            'slug'        => '',
            'description' => 'Avisos institucionales del SAT Ica.',
        ]);

        $response->assertRedirect(\route('admin.categories.index'))
            ->assertSessionHas('status', 'Categoría «Comunicados Oficiales» creada correctamente.');

        $this->assertDatabaseHas('categories', [
            'name'        => 'Comunicados Oficiales',
            'slug'        => 'comunicados-oficiales',
            'description' => 'Avisos institucionales del SAT Ica.',
        ]);
    }

    /**
     * S3: el slug es único; el rechazo llega con el mensaje en español y sin
     * crear la fila.
     */
    public function testStoreRejectsADuplicateSlug(): void
    {
        $editor = $this->editor();

        Category::factory()->create(['name' => 'Prensa', 'slug' => 'prensa']);

        $response = $this->actingAs($editor)
            ->from('/admin/categorias')
            ->post('/admin/categorias', [
                'name' => 'Otra prensa',
                'slug' => 'prensa',
            ]);

        $response->assertRedirect('/admin/categorias')
            ->assertSessionHasErrors('slug');

        $this->assertSame(
            'Ya existe una categoría con ese slug.',
            \session('errors')->first('slug'),
        );

        $this->assertDatabaseCount('categories', 1);
        $this->assertDatabaseMissing('categories', ['name' => 'Otra prensa']);
    }

    /**
     * S3: un slug generado desde el nombre también respeta la unicidad.
     */
    public function testStoreRejectsAGeneratedSlugThatAlreadyExists(): void
    {
        $editor = $this->editor();

        Category::factory()->create(['name' => 'Prensa', 'slug' => 'prensa']);

        $response = $this->actingAs($editor)
            ->from('/admin/categorias')
            ->post('/admin/categorias', ['name' => 'Prensa']);

        $response->assertRedirect('/admin/categorias')
            ->assertSessionHasErrors('slug');

        $this->assertSame(
            'Ya existe una categoría con ese slug.',
            \session('errors')->first('slug'),
        );

        $this->assertDatabaseCount('categories', 1);
    }

    /**
     * S3: nombre corto y contenido no permitido se rechazan con mensaje en
     * español antes de tocar la base.
     */
    public function testStoreRejectsAnInvalidName(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)
            ->from('/admin/categorias')
            ->post('/admin/categorias', ['name' => 'ab'])
            ->assertRedirect('/admin/categorias')
            ->assertSessionHasErrors('name');

        $this->assertSame(
            'El nombre de la categoría debe tener al menos 3 caracteres.',
            \session('errors')->first('name'),
        );

        $this->actingAs($editor)
            ->from('/admin/categorias')
            ->post('/admin/categorias', ['name' => '<script>alert(1)</script>'])
            ->assertRedirect('/admin/categorias')
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('categories', 0);
    }

    /**
     * S3: la pantalla de edición muestra los valores guardados.
     */
    public function testEditScreenShowsTheStoredValues(): void
    {
        $editor   = $this->editor();
        $category = Category::factory()->create([
            'name'        => 'Prensa',
            'slug'        => 'prensa',
            'description' => 'Cobertura diaria.',
        ]);

        $response = $this->actingAs($editor)
            ->get('/admin/categorias/' . $category->id . '/edit')
            ->assertOk();

        $response->assertSee('value="Prensa"', false)
            ->assertSee('value="prensa"', false)
            ->assertSee('Cobertura diaria.')
            ->assertSee(\route('admin.categories.update', $category), false);

        // S5/PRESERVE: sin noticias asignadas el slug se sigue pudiendo editar.
        $this->assertDoesNotMatchRegularExpression(
            '/id="field-slug"[^>]*disabled/',
            (string) $response->getContent(),
        );
    }

    /**
     * S3: la edición ignorándose a sí misma en la unicidad del slug.
     */
    public function testUpdateKeepsItsOwnSlugOutOfTheUniqueCheck(): void
    {
        $editor   = $this->editor();
        $category = Category::factory()->create([
            'name'        => 'Prensa',
            'slug'        => 'prensa',
            'description' => null,
        ]);

        $response = $this->actingAs($editor)
            ->put(\route('admin.categories.update', $category), [
                'name'        => 'Prensa regional',
                'slug'        => 'prensa',
                'description' => 'Cobertura de la región Ica.',
            ]);

        $response->assertRedirect(\route('admin.categories.index'))
            ->assertSessionHas('status', 'Categoría «Prensa regional» actualizada correctamente.')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'id'          => $category->id,
            'name'        => 'Prensa regional',
            'slug'        => 'prensa',
            'description' => 'Cobertura de la región Ica.',
        ]);
    }

    /**
     * S3: el slug se puede editar y se guarda.
     */
    public function testUpdateStoresANewSlug(): void
    {
        $editor   = $this->editor();
        $category = Category::factory()->create(['name' => 'Prensa', 'slug' => 'prensa']);

        $this->actingAs($editor)
            ->put(\route('admin.categories.update', $category), [
                'name' => 'Prensa',
                'slug' => 'prensa-regional',
            ])
            ->assertRedirect(\route('admin.categories.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'id'   => $category->id,
            'slug' => 'prensa-regional',
        ]);
    }

    /**
     * S5: el slug de una categoría con noticias no se cambia. La pantalla lo
     * muestra deshabilitado —como hace el editor de noticias con el slug de una
     * noticia publicada— y el servidor rechaza el cambio con un mensaje en
     * español en vez de aceptarlo en silencio.
     */
    public function testUpdateRefusesToChangeTheSlugOfACategoryWithArticles(): void
    {
        $editor   = $this->editor();
        $category = Category::factory()->create(['name' => 'Prensa', 'slug' => 'prensa-regional']);

        Article::factory()->create(['user_id' => $editor->id, 'category_id' => $category->id]);

        $html = (string) $this->actingAs($editor)
            ->get('/admin/categorias/' . $category->id . '/edit')
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/id="field-slug"[^>]*disabled/',
            $html,
            'el slug de una categoría con noticias debe mostrarse deshabilitado',
        );

        $response = $this->actingAs($editor)
            ->from('/admin/categorias/' . $category->id . '/edit')
            ->put(\route('admin.categories.update', $category), [
                'name' => 'Prensa',
                'slug' => 'prensa-nueva',
            ]);

        $response->assertRedirect('/admin/categorias/' . $category->id . '/edit')
            ->assertSessionHasErrors('slug');

        $this->assertSame(
            'El slug no se puede cambiar: hay noticias que usan el enlace actual.',
            \session('errors')->first('slug'),
        );

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'slug' => 'prensa-regional']);
        $this->assertDatabaseMissing('categories', ['slug' => 'prensa-nueva']);
    }

    /**
     * S5: un envío sin slug de una categoría con noticias conserva el guardado
     * en vez de derivar uno nuevo desde el nombre.
     */
    public function testUpdateKeepsTheStoredSlugWhenTheLockedFieldArrivesEmpty(): void
    {
        $editor   = $this->editor();
        $category = Category::factory()->create(['name' => 'Prensa', 'slug' => 'prensa']);

        Article::factory()->create(['user_id' => $editor->id, 'category_id' => $category->id]);

        // Si el request derivara el slug del nombre, aquí quedaría
        // `prensa-regional`; el guardado tiene que sobrevivir al envío vacío.
        $this->actingAs($editor)
            ->put(\route('admin.categories.update', $category), [
                'name' => 'Prensa regional',
                'slug' => '',
            ])
            ->assertRedirect(\route('admin.categories.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'id'   => $category->id,
            'name' => 'Prensa regional',
            'slug' => 'prensa',
        ]);
        $this->assertDatabaseMissing('categories', ['slug' => 'prensa-regional']);
    }

    /**
     * S5: las cinco rutas de la pantalla exigen `categories.manage`, no sólo el
     * rol del área: un `author` y un `publicidad` reciben 403 en todas y no
     * crean, cambian ni borran ninguna fila.
     */
    public function testEveryCategoriesRouteRefusesARoleWithoutThePermission(): void
    {
        $category = Category::factory()->create(['name' => 'Prensa', 'slug' => 'prensa']);

        foreach (['author', 'publicidad'] as $role) {
            $user = User::factory()->create();
            $user->assignRole($role);

            $this->actingAs($user)->get('/admin/categorias')->assertForbidden();

            $this->actingAs($user)
                ->post('/admin/categorias', [
                    'name' => 'Categoría nueva',
                    'slug' => 'categoria-nueva',
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->get('/admin/categorias/' . $category->id . '/edit')
                ->assertForbidden();

            $this->actingAs($user)
                ->put('/admin/categorias/' . $category->id, [
                    'name' => 'Prensa cambiada',
                    'slug' => 'prensa-cambiada',
                ])
                ->assertForbidden();

            $this->actingAs($user)
                ->delete('/admin/categorias/' . $category->id)
                ->assertForbidden();

            $this->assertDatabaseCount('categories', 1);
            $this->assertDatabaseHas('categories', ['id' => $category->id, 'slug' => 'prensa']);
            $this->assertDatabaseMissing('categories', ['slug' => 'categoria-nueva']);
            $this->assertDatabaseMissing('categories', ['slug' => 'prensa-cambiada']);
        }
    }

    /**
     * S3: borrar una categoría con noticias se rechaza con mensaje y no borra
     * nada; las noticias conservan su categoría.
     */
    public function testDestroyIsRefusedForACategoryWithArticles(): void
    {
        $editor = $this->editor();

        $unaNoticia  = Category::factory()->create(['name' => 'Prensa', 'slug' => 'prensa']);
        $dosNoticias = Category::factory()->create(['name' => 'Institucional', 'slug' => 'institucional']);

        $article   = Article::factory()->create(['user_id' => $editor->id, 'category_id' => $unaNoticia->id]);
        $otherOnes = Article::factory()->count(2)->create(['user_id' => $editor->id, 'category_id' => $dosNoticias->id]);

        $this->actingAs($editor)
            ->delete(\route('admin.categories.destroy', $unaNoticia))
            ->assertRedirect(\route('admin.categories.index'))
            ->assertSessionHas('error', 'No se puede eliminar la categoría «Prensa»: tiene 1 noticia asignada.');

        $this->actingAs($editor)
            ->delete(\route('admin.categories.destroy', $dosNoticias))
            ->assertRedirect(\route('admin.categories.index'))
            ->assertSessionHas('error', 'No se puede eliminar la categoría «Institucional»: tiene 2 noticias asignadas.');

        $this->assertDatabaseHas('categories', ['id' => $unaNoticia->id]);
        $this->assertDatabaseHas('categories', ['id' => $dosNoticias->id]);
        $this->assertDatabaseHas('articles', ['id' => $article->id, 'category_id' => $unaNoticia->id]);

        foreach ($otherOnes as $other) {
            $this->assertDatabaseHas('articles', ['id' => $other->id, 'category_id' => $dosNoticias->id]);
        }
    }

    /**
     * S3: una categoría vacía sí se borra.
     */
    public function testDestroyDeletesAnEmptyCategory(): void
    {
        $editor   = $this->editor();
        $category = Category::factory()->create(['name' => 'Sin uso', 'slug' => 'sin-uso']);

        $this->actingAs($editor)
            ->delete(\route('admin.categories.destroy', $category))
            ->assertRedirect(\route('admin.categories.index'))
            ->assertSessionHas('status', 'Categoría «Sin uso» eliminada correctamente.');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    /**
     * S3: las categorías se alcanzan desde la bandeja de Noticias, como el hero
     * desde Banners, sin entrada propia en la barra de módulos.
     */
    public function testArticlesTrayLinksToTheCategoriesScreen(): void
    {
        $editor = $this->editor();

        $html = (string) $this->actingAs($editor)->get('/admin/articles')->assertOk()->getContent();

        $this->assertStringContainsString(\route('admin.categories.index'), $html);
        $this->assertStringContainsString('Categorías', $html);

        // The module bar keeps its three entries: no "Categorías" module.
        $this->assertStringNotContainsString('aria-current="page" >Categorías', $html);
    }

    private function editor(): User
    {
        $user = User::factory()->create();
        $user->assignRole('editor');

        return $user;
    }
}
