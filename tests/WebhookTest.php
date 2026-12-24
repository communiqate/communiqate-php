<?php

declare(strict_types=1);

namespace CommuniQate\Workspaces\Tests;

use CommuniQate\Workspaces\Exception\InvalidWebhookSignature;
use CommuniQate\Workspaces\Webhooks\WebhookDelivery;
use CommuniQate\Workspaces\Webhooks\WebhookEvent;
use CommuniQate\Workspaces\Webhooks\WebhookVerifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WebhookTest extends TestCase
{
    public static function events(): iterable
    {
        foreach (WebhookEvent::cases() as $event) {
            yield $event->value => [$event->value];
        }
    }

    #[DataProvider('events')]
    public function testVerifiedOpenApiEvent(string $name): void
    {
        $body = json_encode([
            'id' => 'delivery', 'event' => $name, 'version' => 'v1', 'data' => ['label' => 'café'],
            'metadata' => ['workspace_id' => 'ws', 'subscription_id' => 'sub', 'is_test' => true],
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        $delivery = (new WebhookVerifier('endpoint-secret'))->verify($body, hash_hmac('sha256', $body, 'endpoint-secret'));
        self::assertSame(WebhookEvent::from($name), $delivery->event);
        self::assertSame(['delivery', 'v1', ['label' => 'café'], 'ws', 'sub', true], [
            $delivery->id, $delivery->version, $delivery->data, $delivery->workspaceId, $delivery->subscriptionId, $delivery->isTest,
        ]);
    }

    private static function envelope(array $changes): string
    {
        return json_encode($changes + [
            'id' => 'delivery', 'event' => 'messages.inbound', 'version' => 'v1', 'data' => ['contact_id' => 'contact'],
            'metadata' => ['workspace_id' => 'ws', 'subscription_id' => 'sub'],
        ], JSON_THROW_ON_ERROR);
    }

    public function testAcceptsAnEventThisVersionDoesNotKnow(): void
    {
        $body = self::envelope(['event' => 'contacts.something_new']);
        $delivery = (new WebhookVerifier('secret'))->verify($body, hash_hmac('sha256', $body, 'secret'));
        self::assertNull($delivery->event);
        self::assertSame('contacts.something_new', $delivery->eventName);
        self::assertSame(['delivery', ['contact_id' => 'contact'], 'ws', 'sub', false], [
            $delivery->id, $delivery->data, $delivery->workspaceId, $delivery->subscriptionId, $delivery->isTest,
        ]);
    }

    public function testNamesAKnownEventToo(): void
    {
        $body = self::envelope([]);
        self::assertSame('messages.inbound', (new WebhookVerifier('secret'))->verify($body, hash_hmac('sha256', $body, 'secret'))->eventName);
        self::assertSame('messages.inbound', (new WebhookDelivery('delivery', WebhookEvent::MessagesInbound, 'v1', [], 'ws', 'sub', false))->eventName);
    }

    public function testADeliveryAlwaysHasAName(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new WebhookDelivery('delivery', null, 'v1', [], 'ws', 'sub', false);
    }

    public static function unreadableEnvelopes(): iterable
    {
        yield 'no event' => [['event' => null]];
        yield 'an empty event' => [['event' => '']];
        yield 'an event that is no text' => [['event' => ['messages.inbound']]];
        yield 'another version' => [['version' => 'v2']];
        yield 'another version of an unknown event' => [['event' => 'contacts.something_new', 'version' => 'v2']];
        yield 'no data' => [['data' => null]];
        yield 'no workspace' => [['metadata' => ['subscription_id' => 'sub']]];
    }

    #[DataProvider('unreadableEnvelopes')]
    public function testStillRejectsAnEnvelopeItCannotRead(array $changes): void
    {
        $body = self::envelope($changes);
        $this->expectException(\UnexpectedValueException::class);
        (new WebhookVerifier('secret'))->verify($body, hash_hmac('sha256', $body, 'secret'));
    }

    public static function badSignatures(): iterable
    {
        yield 'missing' => [null];
        yield 'another endpoint' => [hash_hmac('sha256', '{}', 'other-secret')];
        yield 'different bytes' => [hash_hmac('sha256', "{ }", 'secret')];
    }

    #[DataProvider('badSignatures')]
    public function testRejectsInvalidSignatureBeforeParsing(string|null $signature): void
    {
        $this->expectException(InvalidWebhookSignature::class);
        (new WebhookVerifier('secret'))->verify('{}', $signature);
    }

    public function testRejectsSignedButIncompleteEnvelope(): void
    {
        $this->expectException(\UnexpectedValueException::class);
        (new WebhookVerifier('secret'))->verify('{}', hash_hmac('sha256', '{}', 'secret'));
    }

    public function testFailsClosedWithMissingSecret(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new WebhookVerifier('');
    }
}
