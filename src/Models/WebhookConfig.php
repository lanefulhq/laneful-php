<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * A webhook endpoint of a workspace, managed with the Organization API. $transformationType is
 * laneful, mailgun or sendgrid; an empty $eventTypes subscribes to all events.
 */
final class WebhookConfig implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param string[] $eventTypes
     */
    public function __construct(
        public readonly int $webhookId = 0,
        public readonly int $workspaceId = 0,
        public readonly string $webhookUrl = '',
        public readonly array $eventTypes = [],
        public readonly bool $batchMode = false,
        public readonly string $transformationType = '',
        public readonly int $createdAt = 0
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (isset($data['webhook']) && is_array($data['webhook'])) {
            $data = $data['webhook'];
        }

        return new self(
            webhookId: (int) ($data['webhook_id'] ?? 0),
            workspaceId: (int) ($data['workspace_id'] ?? 0),
            webhookUrl: (string) ($data['webhook_url'] ?? ''),
            eventTypes: array_map('strval', is_array($data['event_types'] ?? null) ? $data['event_types'] : []),
            batchMode: (bool) ($data['batch_mode'] ?? false),
            transformationType: (string) ($data['transformation_type'] ?? ''),
            createdAt: (int) ($data['created_at'] ?? 0)
        );
    }
}
