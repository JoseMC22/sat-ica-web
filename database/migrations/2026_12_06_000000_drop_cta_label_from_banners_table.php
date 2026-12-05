<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A banner is only an image (S1): the hero carousel supplies the single fixed
 * «Ver más…» link, so a per-banner call-to-action label no longer exists.
 *
 * Existing databases may hold labels chosen by the press staff; they are
 * dropped with the column because nothing renders them any more.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('banners', 'cta_label')) {
            return;
        }

        Schema::table('banners', static function (Blueprint $table): void {
            $table->dropColumn('cta_label');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('banners', 'cta_label')) {
            return;
        }

        Schema::table('banners', static function (Blueprint $table): void {
            $table->string('cta_label', 40)->nullable()->after('link_url');
        });
    }
};
