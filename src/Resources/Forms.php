<?php

declare(strict_types=1);

namespace CommuniQate\Workspaces\Resources;

use CommuniQate\Workspaces\Http\ResourcePath;
use CommuniQate\Workspaces\Pagination;

final class Forms extends Resource
{
    /**
     * List forms
     * Requires forms:read and the Forms module.
     */
    public function list(array $query = []): array
    {
        return $this->connection->request('GET', 'forms', $query);
    }

    public function iterate(array $query = []): \Generator
    {
        yield from Pagination::Page->items($query, fn (array $page) => $this->list($page));
    }

    /**
     * Get a single form with the questions and variables of its latest version
     * Requires forms:read and the Forms module.
     */
    public function get(string $form, array $query = []): array
    {
        return $this->connection->request('GET', 'forms/'.ResourcePath::segment($form), $query);
    }

    /**
     * Get the statistics of a form
     * Requires forms:read and the Forms module.
     */
    public function statistics(string $form, array $query = []): array
    {
        return $this->connection->request('GET', 'forms/'.ResourcePath::segment($form).'/statistics', $query);
    }

    /**
     * List form submissions
     * Requires forms:read and the Forms module. Embedding the contact also requires contacts:read.
     */
    public function listSubmissions(string $form, array $query = []): array
    {
        return $this->connection->request('GET', 'forms/'.ResourcePath::segment($form).'/submissions', $query);
    }

    public function iterateSubmissions(string $form, array $query = []): \Generator
    {
        yield from Pagination::Cursor->items($query, fn (array $page) => $this->listSubmissions($form, $page));
    }

    /**
     * Get a single form submission
     * Requires forms:read and the Forms module. Embedding the contact also requires contacts:read.
     */
    public function getSubmission(string $form, string $submission, array $query = []): array
    {
        return $this->connection->request('GET', 'forms/'.ResourcePath::segment($form).'/submissions/'.ResourcePath::segment($submission), $query);
    }

    /**
     * Create a personal form link for a contact
     * Requires forms:write and the Forms module.
     */
    public function createLink(string $form, #[\SensitiveParameter] array $body, ?string $idempotencyKey = null, array $query = []): array
    {
        $this->requireFields($body, ['contact_id']);
        return $this->connection->request('POST', 'forms/'.ResourcePath::segment($form).'/links', $query, $body, $idempotencyKey);
    }
}
