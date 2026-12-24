<?php

declare(strict_types=1);

namespace CommuniQate\Workspaces\Http;

final readonly class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        public int $status,
        public string $body,
        public string $retryAfter = '',
        public array $headers = [],
    ) {}

    /** The value of a response header, whatever its case, or null when the response does not have it. */
    public function header(string $name): ?string
    {
        return array_change_key_case($this->headers)[strtolower($name)] ?? null;
    }
}
