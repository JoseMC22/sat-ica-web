<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Banner;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Banner lifecycle scheduler (S8).
 *
 * A published banner whose window already closed becomes `expired`, and an
 * expired banner is archived 30 days later. Both transitions go through
 * `update()` on each model instead of a mass update so the audit trail records
 * who/when the lifecycle changed (S2).
 */
class ExpireBanners extends Command
{
    /**
     * Days an expired banner is kept before it is archived.
     */
    private const ARCHIVE_AFTER_DAYS = 30;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'banners:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Expira los banners publicados fuera de ventana y archiva los expirados antiguos';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $now = Carbon::now();

        $expired = $this->transition('published', 'expired', static function (Builder $query) use ($now): void {
            $query->whereNotNull('ends_at')->where('ends_at', '<=', $now);
        });

        $archiveCutoff = $now->copy()->subDays(self::ARCHIVE_AFTER_DAYS);

        $archived = $this->transition('expired', 'archived', static function (Builder $query) use ($archiveCutoff): void {
            $query->whereNotNull('ends_at')->where('ends_at', '<=', $archiveCutoff);
        });

        $this->info("Banners expirados: {$expired}. Banners archivados: {$archived}.");

        return self::SUCCESS;
    }

    /**
     * Move every banner in `$from` that satisfies the constraint to `$to`.
     *
     * @param callable(Builder<Banner>): void $constraint
     */
    private function transition(string $from, string $to, callable $constraint): int
    {
        $count = 0;

        Banner::query()
            ->where('status', $from)
            ->where(static function (Builder $query) use ($constraint): void {
                $constraint($query);
            })
            ->chunkById(100, static function ($banners) use ($to, &$count): void {
                // Each model is updated individually so the audit trail (S2)
                // records the lifecycle change instead of losing it in a bulk
                // update that fires no model events.
                foreach ($banners as $banner) {
                    $banner->update(['status' => $to]);
                    $count++;
                }
            });

        return $count;
    }
}
