<?php

namespace App\AuditTransformers;

use OwenIt\Auditing\Contracts\AuditTransformer;

class ArticleAuditTransformer implements AuditTransformer
{
    public function transform(array $data): array
    {
        // Hash content for integrity verification without storing full content
        if (isset($data['content'])) {
            $data['content_hash'] = hash('sha256', $data['content']);
            unset($data['content']);
        }

        // Hash excerpt if present
        if (isset($data['excerpt'])) {
            $data['excerpt_hash'] = hash('sha256', $data['excerpt']);
            unset($data['excerpt']);
        }

        // Convert tags array to comma-separated for storage efficiency
        if (isset($data['tags']) && is_array($data['tags'])) {
            $data['tags'] = implode(',', $data['tags']);
        }

        return $data;
    }
}