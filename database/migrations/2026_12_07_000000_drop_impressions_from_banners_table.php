<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Only clicks matter (S1): the impression counter is gone end to end, so the
 * column that fed it and the panel CTR derived from it are dropped.
 *
 * The `clicks` counter stays untouched: it is the only performance figure the
 * panel shows, and no visitor is identifiable from it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('banners', 'impressions')) {
            return;
        }

        Schema::table('banners', static function (Blueprint $table): void {
            $table->dropColumn('impressions');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('banners', 'impressions')) {
            return;
        }

        Schema::table('banners', static function (Blueprint $table): void {
            $table->unsignedBigInteger('impressions')->default(0)->after('status');
        });
    }
};
