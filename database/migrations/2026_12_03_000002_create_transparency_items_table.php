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
     * Transparency portal items (S10, ley de acceso a la información): the
     * documents the institution publishes proactively, alongside the generic
     * institutional disclosure block, which is an about_pages row with the
     * `transparencia` key and therefore editable from the same admin module.
     *
     * `description` is rich (purified through App\Rules\SafeInput) and
     * `document_path` points to the optional downloadable file, stored by
     * App\Services\SecureFileUpload::uploadDocument() without WebP re-encoding.
     */
    public function up(): void
    {
        Schema::create('transparency_items', static function (Blueprint $table): void {
            $table->id();

            $table->string('title', 200);
            $table->string('slug', 200)->unique();

            $table->longText('description')->nullable();

            // Storage key of the optional downloadable document.
            $table->string('document_path')->nullable();

            $table->boolean('published')->default(false);
            $table->date('published_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('published');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transparency_items');
    }
};
