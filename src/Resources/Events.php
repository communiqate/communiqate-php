<?php

declare(strict_types=1);

namespace CommuniQate\Workspaces\Resources;

use InvalidArgumentException;

final class Events extends Resource
{
    /**
     * Record a conversion event
     * Requires events:write. Identify the contact with contact_id, phone or email.
     */
    public function record(#[\SensitiveParameter] array $body, ?string $idempotencyKey = null, array $query = []): array
    {
        $this->requireFields($body, ['key', 'external_id']);
        $identifiers = array_intersect_key($body, array_flip(['contact_id', 'phone', 'email']));
        if (array_filter($identifiers, static fn ($value) => $value !== null && $value !== '') === []) {
            throw new InvalidArgumentException('Supply contact_id, phone or email to identify the contact.');
        }

        return $this->connection->request('POST', 'events', $query, $body, $idempotencyKey);
    }
}
