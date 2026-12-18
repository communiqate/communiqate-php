<?php

declare(strict_types=1);

namespace CommuniQate\Workspaces\Resources;

use CommuniQate\Workspaces\Pagination;

final class WebsiteWidgets extends Resource
{
    /**
     * List website widgets
     * Requires widgets:read.
     */
    public function list(array $query = []): array
    {
        return $this->connection->request('GET', 'website-widgets', $query);
    }

    public function iterate(array $query = []): \Generator
    {
        yield from Pagination::Page->items($query, fn (array $page) => $this->list($page));
    }
}
