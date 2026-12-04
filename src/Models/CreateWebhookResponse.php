<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * A new webhook and its signing secret, which only createWebhook and getWebhookSecret return.
 */
final class CreateWebhookResponse implements JsonSerializable
{
    use ArraySerializable;

    public function __construct(
        public readonly WebhookConfig $webhook,
        public readonly string $signingSecret = ''
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            webhook: WebhookConfig::fromArray(is_array($data['webhook'] ?? null) ? $data['webhook'] : []),
            signingSecret: (string) ($data['signing_secret'] ?? '')
        );
    }
}
