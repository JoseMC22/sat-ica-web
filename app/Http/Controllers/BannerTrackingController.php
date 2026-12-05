<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Banner;
use Illuminate\Http\RedirectResponse;

/**
 * Public, anonymized banner tracking (S8/S3).
 *
 * Privacy contract, enforced by construction:
 *
 * * the only persisted effect is one atomic `increment()` on the banner's
 *   aggregate `clicks` counter (S1: impressions are not measured at all), so
 *   there is no per-visitor row, no IP, no user agent and no cookie;
 * * nothing is written to any log channel here (the security channel is
 *   reserved for upload rejections);
 * * the click endpoint only follows a destination that is stored as http(s),
 *   which is already enforced on write, and re-checked here before redirecting.
 */
class BannerTrackingController extends Controller
{
    /**
     * Count a click and send the visitor to the campaign destination.
     */
    public function click(Banner $banner): RedirectResponse
    {
        $destination = $banner->link_url;

        // A banner without a clickable, well-formed destination never counts a
        // click and never redirects off-site.
        if (! $banner->hasDestination() || ! \is_string($destination)
            || \preg_match('#^https?://[^\s<>"]+$#i', $destination) !== 1) {
            return \redirect()->route('home');
        }

        Banner::query()->whereKey($banner->getKey())->increment('clicks');

        return \redirect()->away($destination);
    }
}
