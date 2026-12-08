<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Editable content of the home hero ("banner principal", S1).
 *
 * The hero carries the site's only <h1> and its two calls to action, so the
 * copy is institutional content, not a template literal: a single row holds the
 * background photograph of slide 1 and the texts around it. `background_image_path`
 * is nullable on purpose — without an upload the view keeps rendering the
 * frontis photograph, which is what a fresh install has (S3).
 *
 * A new table only: no existing column is read, rewritten or dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_sections', static function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->string('lead', 500);
            $table->string('primary_cta_label', 60);
            $table->string('primary_cta_url', 2048);
            $table->string('secondary_cta_label', 60);
            $table->string('secondary_cta_url', 2048);
            $table->string('background_image_path', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_sections');
    }
};
