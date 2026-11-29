<?php

declare(strict_types=1);

namespace App\Models;

use OwenIt\Auditing\Models\Audit as BaseAudit;

/**
 * Immutable audit record.
 *
 * The audit trail is append-only (S2/L3): a stored row can never be changed or
 * removed. Only the initial insert is allowed through.
 */
class Audit extends BaseAudit
{
    /**
     * Create the audit row, but never update an existing one.
     */
    public function save(array $options = []): bool
    {
        if ($this->exists) {
            return false;
        }

        return parent::save($options);
    }

    /**
     * Audit rows can never be deleted.
     */
    public function delete(): ?bool
    {
        return false;
    }
}
