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
     * Privacy (S8): `impressions` and `clicks` are plain aggregates. There is
     * no per-viewer or per-click row, no IP, no user agent and no cookie, so a
     * single counter value is the only stored trace of any visit.
     */
    public function up(): void
    {
        Schema::create('banners', static function (Blueprint $table): void {
            $table->id();

            $table->foreignId('banner_zone_id')->nullable()->constrained('banner_zones')->nullOnDelete();

            $table->string('title');
            $table->string('alt_text')->nullable();
            $table->string('link_url', 2048)->nullable();

            $table->boolean('is_clickable')->default(false);
            $table->string('image_path');

            // Rotation weight: 1 (rare) .. 100 (dominant), proportional to share.
            $table->unsignedTinyInteger('weight')->default(1);

            // Scheduling window (S8): null means "no bound".
            $table->timestamp('starts_at')->nullable()->index();
            $table->timestamp('ends_at')->nullable()->index();

            $table->string('status')->default('draft')->index();

            // Anonymized aggregates only.
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
