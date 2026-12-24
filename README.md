# CommuniQate SDK for PHP

Send email and WhatsApp messages, reply on Instagram or Messenger, manage workspace resources and verify incoming webhooks. For Blade Mailables, Laravel Notifications and a facade, install the [Laravel integration](https://github.com/communiqate/communiqate-laravel).

## Installation

Run this command in your application directory to install the SDK from Packagist.

```sh
composer require communiqate/communiqate-php
```

The SDK supports PHP 8.3 through 8.6 and requires the cURL, JSON and mbstring extensions. Its default HTTP transport uses cURL and has no third-party Composer runtime dependencies.

Create a workspace key under **Settings → API & webhooks**. Sending requires `messages:write`. To look up a sending channel, use `channels:read` and take the channel’s `id` from `$api->channels()->list()`. CommuniQate resource IDs, including workspace, channel and meta-field IDs, are UUIDv7 strings. A connected account or mailbox can have a different ID. The recipient identifier follows the selected channel's addressing rules.

## Send your first message

```php
use CommuniQate\Workspaces\Client;

require __DIR__.'/vendor/autoload.php';

$api = new Client(
    apiKey: (string) getenv('COMMUNIQATE_API_KEY'),
    workspace: (string) getenv('COMMUNIQATE_WORKSPACE'),
);

$ordersChannelId = '019ad5a2-7740-7080-9dd8-47a000000003'; // Replace with your email channel ID.
$draft = $api->email([
    'subject' => 'Order 1042 is packed',
    'html' => '<p>Order <strong>1042</strong> is ready to ship.</p>',
    'text' => 'Order 1042 is ready to ship.',
])->to('buyer@example.com')->channel($ordersChannelId);

$accepted = $draft->send(idempotencyKey: 'order-1042-packed-email');
$messageId = $accepted['message_id'];
```

HTTP 201 means CommuniQate accepted the message. The result includes the message, conversation, contact and channel IDs. Follow delivery through `messages.status_updated` or call `$api->messages()->get($conversationId, $messageId)`.

### Record a conversion event

Configure an event such as `order_placed` under **Insights → Events**. Recording events through the API needs the API & webhooks module, like every write, and a key with the `events:write` scope, created under **Settings → API & webhooks**. Supply the event key, a stable ID for this occurrence and the contact. A published, active automation can start on the event and use its properties.

```php
$result = $api->events()->record([
    'key' => 'order_placed',
    'phone' => $order->phone,
    'email' => $order->email,
    'first_name' => $order->firstName,
    'external_id' => 'order-'.$order->id,
    'occurred_at' => $order->createdAt->format(DATE_ATOM),
    'properties' => ['amount' => 39.95, 'currency' => 'EUR'],
], idempotencyKey: 'order-'.$order->id.'-placed');
$eventId = $result['data']['id'];
```

Identify the contact with a CommuniQate `contact_id`, or with a `phone` or `email`. CommuniQate uses the contact with that phone number, then the one with that email address. Otherwise it adds a contact with the optional `first_name` and `last_name`. Pass a two-letter `country` for a phone number without its country code. The SDK raises `InvalidArgumentException` without `key`, `external_id` or one of these identifiers.

A new occurrence returns HTTP 201. Use the same external ID and payload on retries. The API then returns HTTP 200 with the original event ID, or HTTP 409 for conflicting data. An unknown event key or contact returns HTTP 422. In Laravel, call `CommuniQate\Laravel\Facades\CommuniQate::events()->record(...)` to use the configured workspace.

### Build for a workspace and channel

Use `forWorkspace($workspaceId)` with that workspace's configured API key, or supply its key explicitly. The returned client keeps the selected workspace and credentials for subsequent calls. This also works with `new Client()` when your application supplies both values per send.

```php
use CommuniQate\Workspaces\ChannelType;

$workspace = $api->forWorkspace($workspaceId, apiKey: $workspaceKey);
$reply = $workspace->text('Yes, that size is in stock.')
    ->to($instagramScopedUserId)
    ->channel($instagramChannelId, ChannelType::Instagram);

$payload = $reply->build(); // Inspect the API payload locally.
$accepted = $reply->send(idempotencyKey: $replyId);
```

`channel($id)` selects the sending workspace channel. Pass a `ChannelType` as the optional second argument to check that type's content rules locally. Each fluent method returns a new draft, so you can reuse the same content for another recipient. Only `send()` calls the API. Pass the same idempotency key when retrying an intended send.

| Channel | Example |
| --- | --- |
| WhatsApp | `$workspace->whatsAppTemplate('order_shipped', $components)->to($phone)->channel($whatsAppChannelId)->send()` |
| Instagram | `$workspace->image(link: $imageUrl)->to($instagramScopedUserId)->channel($instagramChannelId)->send()` |
| Messenger | `$workspace->text('Ready for pickup.')->to($pageScopedUserId)->channel($messengerChannelId)->send()` |
| Email | `$workspace->email(['subject' => 'Receipt', 'text' => 'Payment received.'])->to($address)->channel($emailChannelId)->send()` |

Start a media message with `image()`, `video()`, `audio()` or `document()`. Supply a public HTTPS `link:` or an uploaded `fileId:`. A document can also take a `filename:`. For WhatsApp you can also use `location()`, `whatsAppSticker()`, `whatsAppInteractive($payload)`, or `whatsAppTemplate('login', otpCode: $code)`. The `email()` method accepts the API email fields, including templates, copies, uploaded attachment IDs and sensitive mode.

Use `replyTo($messageId)` to reference a message and `scheduleFor($when)` for a future ISO 8601 timestamp or a `DateTimeInterface`. On Instagram and Messenger, `asHumanAgent()` marks a reply sent by a human agent. Channel service windows and restrictions still apply.

### Email content, templates and attachments

Rendered HTML needs a single-line subject of up to 255 characters. The API cleans the HTML, accepts up to 500,000 UTF-8 bytes and derives plain text if you omit `text`. Use absolute HTTPS URLs for images. To use a workspace template, supply `email_template_id` and the template's `data` values in place of the rendered body.

For a login link, password reset or one-time code, set `sensitive` to the boolean `true`. Send to one explicit email address with a subject and body, or use a transactional template:

```php
$api->sendEmail($emailChannel, $userEmail, [
    'sensitive' => true,
    'email_template_id' => $loginTemplateId,
    'data' => ['loginLink' => $oneTimeUrl],
], idempotencyKey: $loginAttemptId);
```

Sensitive mail starts a new transactional thread without open or click tracking. The inbox, API and webhooks display a placeholder. The encrypted delivery copy expires after at most 15 minutes and is removed earlier on provider acceptance or final failure. Your application controls the token's expiry and single use. Copies, attachments, scheduling, reply references and marketing templates are incompatible with sensitive mail.

Ordinary email supports up to ten cc addresses, ten bcc addresses and ten attachments totaling at most 25 MB. Upload each file with `$file = $api->files()->upload($pdfPath, idempotencyKey: $uploadKey)`, then pass `'attachments' => [$file['id']]` in the email payload.

### WhatsApp, Instagram and Messenger

```php
use CommuniQate\Workspaces\ChannelType;

// A free-form WhatsApp reply within the service window.
$api->sendWhatsAppText($whatsAppChannel, $phone, 'Which size would you like?', $replyId);

// An approved WhatsApp template can start a conversation outside the 24-hour window.
$api->sendWhatsAppTemplate($whatsAppChannel, $phone, [
    'message_template' => 'order_shipped',
    'components' => [[
        'type' => 'body',
        'parameters' => [['type' => 'text', 'text' => '1042']],
    ]],
], idempotencyKey: 'order-1042-shipped-whatsapp');

$api->sendOnChannel(ChannelType::Instagram, $instagramChannel, $instagramScopedId,
    ['type' => 'text', 'text' => 'Yes, that size is in stock.'], $instagramReplyId);
```

Use `ChannelType::Messenger` and a page-scoped user ID for Messenger. Both social channels reply to known contacts who wrote first. Their ordinary reply window is 24 hours. Instagram accepts up to 1,000 UTF-8 bytes of text and Messenger up to 2,000. Both also accept image, video, audio and document messages.

## Select a website widget

With `widgets:read`, list the workspace's website widgets and offer visitors only those that are available. Each item contains `id`, `workspace_id`, `name`, `type`, `available` and `edit_url`. Use `edit_url` in your admin interface to let signed-in workspace members edit the widget in CommuniQate. The types are `chat`, `whatsapp_callout`, `form` and `booking_page`.

```php
$choices = [];
foreach ($api->websiteWidgets()->iterate(['per_page' => 100]) as $widget) {
    if ($widget['available']) {
        $choices[$widget['id']] = $widget['name'];
    }
}
```

Use `$api->listWebsiteWidgets(['page' => 1])` for one page or `$api->iterateWebsiteWidgets()` for all pages. Listing widgets leaves the publication settings unchanged.

## Label a conversation

Labels belong to the workspace. List them with a key that has `conversations:read`; creating one and putting it on a conversation needs `conversations:write`. A label needs a `name` of at most 20 characters, unique within the workspace, and a hexadecimal `color`.

```php
$label = $api->conversationLabels()->create(
    ['name' => 'Quote sent', 'color' => '#0d9488'],
    idempotencyKey: 'label-quote-sent',
);

$conversation = $api->conversations()->get($conversationId, ['include' => 'labels']);
$labelIds = array_column($conversation['labels'], 'id');

$api->conversations()->update($conversationId, [
    'label_ids' => array_values(array_unique([...$labelIds, $label['id']])),
]);
```

`label_ids` replaces every label on the conversation, so send the complete list. Pass `'filter' => ['archived' => '0']` to `list()` or `iterate()` to leave out labels archived in the app. Every conversation also has an `inbox_url` that opens it in the CommuniQate inbox, for a signed-in team member who may see the conversation.

## Assign a conversation

List the members of the workspace with a key that has `conversations:read`. Each member has an `id`, a `name` and an `email`, so you can match them to the users in your own application. Assigning needs `conversations:write`.

```php
$members = $api->members()->list(['filter' => ['search' => 'sanne@example.com']]);

$api->conversations()->update($conversationId, [
    'operator_ids' => array_column($members['data'], 'id'),
]);
```

`operator_ids` replaces everyone assigned to the conversation, and an empty list unassigns them all. You can only assign members who are allowed to see the conversation.

## Put a contact in a list

Reading contact lists needs `contacts:read`; adding or removing a contact needs `contacts:write`.

```php
$lists = array_column(iterator_to_array($api->contactLists()->iterate(['per_page' => 100]), false), 'id', 'name');

$api->contacts()->addToList($contactId, $lists['Newsletter']);

$contact = $api->contacts()->get($contactId, ['include' => 'lists']);
$names = array_column($contact['lists'], 'name');
```

Each list also has a `description` and a `contacts_count`. Pass `'filter' => ['archived' => '0']` to leave out lists archived in the app, and `'filter' => ['in_list' => $listId]` to `contacts()->iterate()` for the contacts of a list.

## Read forms and their submissions

Reading forms needs the Forms module on the workspace and a key with `forms:read`. A single form lists the questions and calculated variables of its latest version. Each answer in a submission names its question by `reference_id`, which stays the same when the form changes.

```php
$form = $api->forms()->get($formId);
$questions = array_column($form['questions'], 'title', 'reference_id');

foreach ($api->forms()->iterateSubmissions($formId, [
    'filter' => ['submitted_after' => '2026-12-01T00:00:00Z'],
    'include' => 'contact',
    'per_page' => 100,
]) as $submission) {
    $answers = array_column($submission['answers'], 'text', 'reference_id');
    // $submission['contact'] is null when the respondent is not known.
}
```

Submissions arrive latest finished first, in cursor pages. Pass `'filter' => ['status' => 'started']` for submissions that were begun but not finished, or `contact_id` in the filter for one contact. An answer's `value` holds the stored answer, such as an option ID or a list of upload IDs, and its `text` the readable version. Option IDs change with every form version, so read a chosen option from `text`. Embedding the contact with `include=contact` also requires `contacts:read`. Use `$api->forms()->getSubmission($formId, $submissionId)` for one submission, finished or not.

`$api->forms()->list()` returns pages of forms by name, each with its public link and number of finished submissions. Filter with `search`, `active` or `archived`. For views, starts, finished submissions and per-question drop-off over whole days in the workspace's timezone, call `$api->forms()->statistics($formId, ['filter' => ['from' => '2026-12-01', 'until' => '2026-12-31']])`. Without dates the period is the last 30 days. A period covers at most 366 days.

### Send a personal form link

Whoever opens a personal link fills in the form as that contact, without a code by email, and the answers are stored with the contact. Creating a link needs `forms:write` and, like every write, the API & webhooks module.

```php
$link = $api->forms()->createLink($formId, ['contact_id' => $contactId], idempotencyKey: 'order-1042-feedback-link');
$url = $link['url'];
$expiresAt = $link['expires_at']; // Null when the link does not expire.
```

Each call creates a new link. The form's settings determine how long a personal link works.

## API resources

See the [CommuniQate API reference](https://api.communiqate.nl/docs/workspaces-api/v1) for endpoint details.

| Client accessor | Methods | Scope family |
| --- | --- | --- |
| `channels()` | `list`, `iterate`, `get` | `channels:read` |
| `websiteWidgets()` | `list`, `iterate` | `widgets:read` |
| `contacts()` | `list`, `iterate`, `get`, `create`, `update`, `setMetaField`, `addToList`, `removeFromList` | `contacts:read/write` |
| `contactLists()` | `list`, `iterate` | `contacts:read` |
| `events()` | `record` | `events:write` |
| `conversations()` | `list`, `iterate`, `get`, `start`, `update` | `conversations:read/write` |
| `conversationLabels()` | `list`, `iterate`, `get`, `create` | `conversations:read/write` |
| `members()` | `list`, `iterate` | `conversations:read` |
| `messages()` | `list`, `iterate`, `get`, `send`, `typingIndicator`, legacy `sendInConversation` | `messages:read/write` |
| `files()` | `upload` | `messages:write` |
| `forms()` | `list`, `iterate`, `get`, `statistics`, `listSubmissions`, `iterateSubmissions`, `getSubmission`, `createLink` | `forms:read/write` |
| `metaFields()` | `list`, `iterate`, `get`, `create`, `update`, `delete` | `meta_fields:read/write` |
| `emailTemplates()` | `list`, `iterate`, `get` | `templates:read` |
| `whatsAppAccounts()` | `list`, `iterate`, `get` | `channels:read` |
| `whatsAppTemplates()` | `list`, `iterate`, `get`, `create`, `update`, `submit` | `templates:read/write` |
| `webhooks()` | `list`, `iterate`, `get`, `create`, `update`, `delete` | `webhooks:read/write` |

Each resource documents the exact scope on the method. A write scope includes read access for the same family. Following a file preview or download URL requires `files:read`. Existing direct methods such as `listContacts()` and `sendMessage()` remain available.

`list()` returns one page with `data`, `meta` and `links`. Use `iterate()` for a lazy stream that preserves filters, sort and includes. Conversations, messages and form submissions use cursors. Other lists use page numbers. The API caps `per_page` at 100.

```php
foreach ($api->contacts()->iterate(['filter' => ['search' => 'Smith'], 'per_page' => 100]) as $contact) {
    // Process one contact.
}
```

### Where a contact came from

Each contact has an `origin`, set once when the contact is made and `null` when it is not known. Its `type` says how the contact came in, such as `inbound_message`, `form`, `booking_page`, `ad`, `import`, `manual` or `api`. `subject` names what made the contact, such as the form, import, channel or API key, with the name it had at that moment. `via` names the link, QR code, website widget or letter the person came through, and is `null` when they came directly. `utm_source`, `utm_medium`, `utm_campaign`, `referrer_host` and `occurred_at` describe how and when they arrived.

```php
foreach ($api->contacts()->iterate(['filter' => ['origin' => 'form,booking_page'], 'per_page' => 100]) as $contact) {
    $campaign = $contact['origin']['utm_campaign'];
}
```

Separate several origin types with commas, or pass `none` for contacts without a known origin.

### Read the response headers

Methods return the response body. To read the headers as well, give the client a function. It is called after every response, including errors and each page of an iteration:

```php
use CommuniQate\Workspaces\Http\Response;

$api = $api->onResponse(function (Response $response): void {
    $endsAt = $response->header('X-Access-Ends-At');

    if ($endsAt !== null) {
        error_log("CommuniQate API access ends at $endsAt.");
    }
});
```

`X-Access-Ends-At` announces that API access is about to end, for example because of an unpaid invoice. Its value is an ISO 8601 time in UTC. `header()` ignores case and returns `null` when the response does not have the header. `status` and `body` are available too.

`onResponse()` returns a new client and leaves the original unchanged. A client you derive from it with `forWorkspace()` keeps the function. An exception thrown in the function reaches the code that made the request, although the API may already have handled that request.

### Errors and retries

An `ApiException` exposes `status`, `errorCode`, field-level `errors` and `retryAfter`. Invalid local input raises `InvalidArgumentException`. cURL connection failures raise `NetworkException`. Channel eligibility, scopes and workspace-specific rules are enforced by the API.

A phone number belongs to one contact in a workspace. When another contact already has it, `contactId` is the ID of that contact:

```php
use CommuniQate\Workspaces\Exception\ApiException;

try {
    $contact = $api->contacts()->create($details);
} catch (ApiException $e) {
    if ($e->contactId === null) {
        throw $e;
    }

    $contact = $api->contacts()->update($e->contactId, $details);
}
```

An email address does not have to be unique, so creating a contact with an address that already exists adds a second contact.

Every POST accepts `idempotencyKey`. Persist one key per intended operation. If a request times out, retry with the same path, key and body within 24 hours. A conflict can mean the original request is still running. After `idempotency_attempt_failed`, check the outcome before issuing another write.

## Receiving webhooks

Register an HTTPS endpoint in **Settings → API & webhooks**, or create it through the SDK with `webhooks:write`. Store the returned `secret` immediately. Each subscription has its own secret.

```php
use CommuniQate\Workspaces\Webhooks\WebhookEvent;

$endpoint = $api->webhooks()->create([
    'delivery_url' => 'https://example.com/api/webhooks/communiqate',
    'events' => [
        ['event' => WebhookEvent::MessagesInbound->value, 'version' => 'v1'],
        ['event' => WebhookEvent::MessagesStatusUpdated->value, 'version' => 'v1'],
    ],
], idempotencyKey: $registrationId);
```

CommuniQate signs the original body bytes with HMAC-SHA256. Pass them unchanged with the hexadecimal `Signature` header:

```php
use CommuniQate\Workspaces\Exception\InvalidWebhookSignature;
use CommuniQate\Workspaces\Webhooks\WebhookVerifier;

$verifier = new WebhookVerifier((string) getenv('COMMUNIQATE_WEBHOOK_SECRET'));
try {
    $delivery = $verifier->verify(file_get_contents('php://input'), $_SERVER['HTTP_SIGNATURE'] ?? null);
} catch (InvalidWebhookSignature) {
    http_response_code(401);
    return;
} catch (JsonException | UnexpectedValueException) {
    http_response_code(422);
    return;
}

// Persist or enqueue the verified delivery before acknowledging it.
http_response_code(204);
```

The sixteen v1 events are `messages.inbound`, `messages.outbound`, `messages.status_updated`, `templates.created`, `templates.status_changed`, `templates.category_changed`, `templates.deleted`, `form.submission.started`, `form.submission.completed`, `contacts.created`, `contacts.deleted`, `contacts.merged`, `conversations.closed`, `conversations.reopened`, `conversations.assigned` and `conversations.labels_changed`. Inspect `$delivery->event`, `data`, `workspaceId`, `subscriptionId` and `isTest`. Respond within ten seconds. Retries reuse the same delivery ID. Deduplicate on `$delivery->id` and process status updates by their event timestamp.

An event that is newer than your version of the SDK is accepted too: `$delivery->event` is then `null` and `$delivery->eventName` holds its name. Answer with a `2xx` status for events you do not use. A rejected delivery counts as a failed attempt, and an endpoint that keeps rejecting is paused for all its events.

`form.submission.started` arrives when a respondent gives a first answer and carries the answers saved so far. `form.submission.completed` arrives when the respondent finishes. Both carry the same submission `id`, its `form`, `status`, `answers` by `reference_id`, `variables`, `source`, `occurred_at` and the `contact`, which is `null` while the respondent is not known.

```php
if ($delivery->event === WebhookEvent::FormSubmissionCompleted) {
    $answers = array_column($delivery->data['answers'], 'value', 'reference_id');
}
```

`contacts.created` arrives for every new contact, however it was made. It carries the `contact`, its `origin` as described under [Where a contact came from](#where-a-contact-came-from), or `null` when it is not known, and `occurred_at`. An import sends one event for each new contact, so expect bursts.

`contacts.deleted` arrives when a contact is deleted, so you can delete what you keep of this person too. It carries only the `contact_id` and `occurred_at`; the contact itself can no longer be read. Deleting contacts in bulk sends one event for each contact. Merging contacts sends `contacts.merged` instead, because the person is still in the workspace as the contact that was kept.

```php
if ($delivery->event === WebhookEvent::ContactsDeleted) {
    $customers->forget($delivery->data['contact_id']);
}
```

`contacts.merged` arrives once when two or more contacts become one. Everything of the ids in `merged_contact_ids` belongs to `contact_id` now, and those of `merged_conversation_ids` to `conversation_id`, which is `null` when there was no conversation. The merged ids can no longer be read, so replace them on your side.

```php
if ($delivery->event === WebhookEvent::ContactsMerged) {
    foreach ($delivery->data['merged_contact_ids'] as $mergedId) {
        $customers->replaceContactId($mergedId, $delivery->data['contact_id']);
    }
}
```

The `conversations.*` events carry the `conversation` as it is after the change, with its `channel`, `contact`, `closed` state, `labels`, assigned `operators` and `inbox_url`, and `occurred_at`. `conversations.labels_changed` also lists the labels that were `added` and `removed`. Changes made through the API send an event too, so compare before writing back to avoid a loop.

## Dependency injection

In Symfony, register the client as a service:

```yaml
# config/services.yaml
services:
    CommuniQate\Workspaces\Client:
        arguments:
            $apiKey: '%env(COMMUNIQATE_API_KEY)%'
            $workspace: '%env(COMMUNIQATE_WORKSPACE)%'
    CommuniQate\Workspaces\Contracts\MessageSender: '@CommuniQate\Workspaces\Client'
```

Application services that only send messages can depend on `MessageSender`. To override HTTP, pass a `CommuniQate\Workspaces\Http\Transport` to the `http` constructor argument. A PSR-18 client is also supported when `guzzlehttp/psr7` is installed. The default cURL transport uses a ten-second connection timeout and a 30-second total timeout.
