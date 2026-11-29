<?php

declare(strict_types=1);

namespace App\Http\Requests;

/**
 * Validation for editing an organizational unit (S9).
 *
 * A submitted photo replaces the current one; omitting it keeps the stored
 * image untouched.
 */
class UpdateOrgUnitRequest extends OrgUnitRequest {}
