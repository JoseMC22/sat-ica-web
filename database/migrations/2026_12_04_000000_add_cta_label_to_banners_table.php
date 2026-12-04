<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Editable label of the banner call to action.
 *
 * The hero carousel shows one link per active banner; it used to be the fixed
 * "Ver más…" text, which does not fit every campaign (news of this site, an
 * external service, a form). Null means "use the default label", so existing
 * rows keep their current behaviour.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', static function (Blueprint $table): void {
            $table->string('cta_label', 40)->nullable()->after('link_url');
        });
    }

    public function down(): void
    {
        Schema::table('banners', static function (Blueprint $table): void {
            $table->dropColumn('cta_label');
        });
    }
};
