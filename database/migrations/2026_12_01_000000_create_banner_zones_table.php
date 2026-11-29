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
        Schema::create('banner_zones', static function (Blueprint $table): void {
            $table->id();

            $table->string('name');
            // Stable machine key used by the public templates (header, sidebar…).
            $table->string('key')->unique();

            // Template hints: the size the zone reserves, so a banner never
            // breaks the layout (both optional, a zone may be fluid).
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banner_zones');
    }
};
