<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Request body to create or update a webhook. An empty $eventTypes subscribes to all events;
 * $transformationType is laneful, mailgun or sendgrid. Updating replaces the whole webhook:
 * a null $batchMode or $transformationType resets it to false or laneful.
 */
final class WebhookConfigRequest implements JsonSerializable
{
    use ArraySerializable;

    public const TRANSFORMATION_LANEFUL = 'laneful';
    public const TRANSFORMATION_MAILGUN = 'mailgun';
    public const TRANSFORMATION_SENDGRID = 'sendgrid';

    /**
     * @param string[] $eventTypes
     */
    public function __construct(
        public readonly string $webhookUrl,
        public readonly array $eventTypes = [],
        public readonly ?bool $batchMode = null,
        public readonly ?string $transformationType = null
    ) {
    }
}
