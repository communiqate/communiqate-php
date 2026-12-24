<?php

declare(strict_types=1);

namespace CommuniQate\Workspaces\Webhooks;

use InvalidArgumentException;

/** The v1 event envelope. The complete event-specific data is available in $data. */
final readonly class WebhookDelivery
{
    /** The name of the event as it was sent, also when this version of the SDK does not know it. */
    public string $eventName;

    /** @param WebhookEvent|null $event null for an event this version of the SDK does not know */
    public function __construct(
        public string $id,
        public ?WebhookEvent $event,
        public string $version,
        public array $data,
        public string $workspaceId,
        public string $subscriptionId,
        public bool $isTest,
        ?string $eventName = null,
    ) {
        $this->eventName = $eventName ?? $event?->value
            ?? throw new InvalidArgumentException('Pass the event or its name.');
    }
}
