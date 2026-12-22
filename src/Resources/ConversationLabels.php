<?php

declare(strict_types=1);

namespace CommuniQate\Workspaces\Resources;

use CommuniQate\Workspaces\Http\ResourcePath;
use CommuniQate\Workspaces\Pagination;

final class ConversationLabels extends Resource
{
    /**
     * List conversation labels
     * Requires conversations:read.
     */
    public function list(array $query = []): array
    {
        return $this->connection->request('GET', 'conversation-labels', $query);
    }

    public function iterate(array $query = []): \Generator
    {
        yield from Pagination::Page->items($query, fn (array $page) => $this->list($page));
    }

    /**
     * Get a single conversation label
     * Requires conversations:read.
     */
    public function get(string $conversationLabel, array $query = []): array
    {
        return $this->connection->request('GET', 'conversation-labels/'.ResourcePath::segment($conversationLabel), $query);
    }

    /**
     * Create a conversation label
     * Requires conversations:write.
     */
    public function create(#[\SensitiveParameter] array $body, ?string $idempotencyKey = null, array $query = []): array
    {
        $this->requireFields($body, ['name', 'color']);
        return $this->connection->request('POST', 'conversation-labels', $query, $body, $idempotencyKey);
    }
}
