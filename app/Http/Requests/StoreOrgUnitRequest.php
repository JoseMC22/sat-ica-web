<?php

declare(strict_types=1);

namespace App\Http\Requests;

/**
 * Validation for creating an organizational unit (S9).
 *
 * The photo is optional: the public chart renders a text-only node when a
 * unit has no portrait.
 */
class StoreOrgUnitRequest extends OrgUnitRequest {}
