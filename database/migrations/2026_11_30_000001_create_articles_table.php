<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('articles', static function (Blueprint $table): void {
            $table->id();

            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Categories are a separate module: keep the column nullable and
            // without a database level foreign key so content can be created
            // (and audited) even when the category module is not populated yet.
            // Integrity is enforced by the request validation instead.
            $table->unsignedBigInteger('category_id')->nullable()->index();

            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->text('content');

            // S7 publishing workflow (draft / published / archived) + scheduling.
            $table->string('status')->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
