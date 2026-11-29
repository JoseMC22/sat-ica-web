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
     * Normativa legal (S10): the institutional legal corpus published on
     * /normativa, grouped by document type.
     *
     * The file is a document, not an editorial image: it is validated and
     * stored by App\Services\SecureFileUpload::uploadDocument() (extension +
     * MIME + magic-byte checks) and is *not* re-encoded to WebP, because a PDF
     * cannot be re-encoded and a scanned resolution must keep its original
     * bytes. `file_path` is nullable so a document may be announced before its
     * scanned copy is attached.
     */
    public function up(): void
    {
        Schema::create('legal_documents', static function (Blueprint $table): void {
            $table->id();

            $table->string('title', 200);
            $table->string('slug', 200)->unique();

            // norma | resolucion | directiva | ley (whitelist in the model).
            $table->string('document_type', 20);

            $table->string('summary', 1000)->nullable();

            // Storage key of the uploaded document (pdf/jpg/jpeg/png/webp).
            $table->string('file_path')->nullable();

            $table->boolean('published')->default(false);
            $table->date('published_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // The public listing always filters by publication and groups by type.
            $table->index(['published', 'document_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('legal_documents');
    }
};
