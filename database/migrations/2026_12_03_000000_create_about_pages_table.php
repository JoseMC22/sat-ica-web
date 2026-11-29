<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Institutional pages of the "Quiénes Somos" module (S10): misión, visión,
     * valores, historia and the disclosure block published on /transparencia.
     *
     * `key` is a stable machine identifier (not a URL slug): the public template
     * decides where each page is rendered and the seeders create the canonical
     * set once, so the key is unique and editor-editable only within the pattern
     * validated by App\Http\Requests\AboutPageRequest.
     *
     * `content` is the only rich field: it is purified on write through
     * App\Rules\SafeInput(allowHtml: true) and rendered unescaped by the public
     * view, so no other column carries markup.
     */
    public function up(): void
    {
        Schema::create('about_pages', static function (Blueprint $table): void {
            $table->id();

            // Machine key: mision, vision, valores, historia, transparencia.
            $table->string('key', 50)->unique();

            $table->string('title', 200);

            // Rich body (HTMLPurifier allowlist, S3). Optional: a page may be
            // published as a heading with only its excerpt.
            $table->longText('content')->nullable();
            $table->string('excerpt', 500)->nullable();

            // Public visibility gate: unpublished pages never reach the site.
            $table->boolean('published')->default(false);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('about_pages');
    }
};
