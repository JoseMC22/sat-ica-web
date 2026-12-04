<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Featured photograph of a news item.
 *
 * «en los cards del apartado de noticias en la pagina publica deben verse
 * imagenes de la noticia en si»: until now Article had no image column and the
 * public card and the article header fell back to a decorative figure. Null
 * means "no uploaded photo", so every existing row keeps the decorative
 * figure and the portal never renders an <img> pointing at nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', static function (Blueprint $table): void {
            $table->string('image_path')->nullable()->after('content');
        });
    }

    public function down(): void
    {
        Schema::table('articles', static function (Blueprint $table): void {
            $table->dropColumn('image_path');
        });
    }
};
