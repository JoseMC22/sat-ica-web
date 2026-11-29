<?php

declare(strict_types=1);

namespace App\Http\Requests;

/**
 * Validation for updating a banner (S8).
 *
 * The image is optional on update: it is only reprocessed (and replaced) when
 * a new file is submitted through App\Services\SecureFileUpload.
 */
class UpdateBannerRequest extends BannerRequest {}
