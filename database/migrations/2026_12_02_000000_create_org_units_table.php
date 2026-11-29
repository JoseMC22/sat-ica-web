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
     * Organizational chart (S9). The hierarchy is stored twice on purpose:
     *
     *  * `parent_id` is the single source of truth for the tree and the only
     *    relationship the UI edits (drag & drop).
     *  * `path` / `depth` are a materialized path (`1.4.7`, built from parent
     *    ids) that makes ancestor and subtree queries a single indexed prefix
     *    match, and that lets the service hide a whole branch when one of its
     *    ancestors is unpublished.
     *
     * The path is rebuildable from `parent_id` at any time, so it carries no
     * independent truth: OrgChartService keeps it in sync on every move.
     *
     * Every nullable relation uses `nullOnDelete` (no cascading deletes on
     * content): removing a parent reparents its children instead of destroying
     * a whole branch.
     */
    public function up(): void
    {
        Schema::create('org_units', static function (Blueprint $table): void {
            $table->id();

            // Self reference: root units have no parent.
            $table->foreignId('parent_id')->nullable()->constrained('org_units')->nullOnDelete();

            $table->string('name');

            // Institutional identifiers (unidad orgánica / cargo) are optional.
            $table->string('qualified_id', 100)->nullable();
            $table->string('head_title', 150)->nullable();
            $table->string('head_name', 150)->nullable();

            $table->string('photo_path')->nullable();
            $table->string('email', 254)->nullable();
            $table->string('phone', 30)->nullable();

            // Sibling order inside the same parent, and the materialized path.
            $table->unsignedInteger('order')->default(0);
            $table->unsignedInteger('depth')->default(0);
            $table->string('path', 255)->nullable();

            // Public visibility gate: an unpublished unit is hidden publicly
            // and so is its whole subtree (enforced by OrgChartService).
            $table->boolean('published')->default(false);

            $table->timestamps();
            $table->softDeletes();

            // A plain composite index (not unique): reordering swaps values
            // inside a transaction, so a unique constraint would collide
            // halfway through the reindex.
            $table->index(['parent_id', 'order']);
            $table->index('path');
            $table->index('depth');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('org_units');
    }
};
