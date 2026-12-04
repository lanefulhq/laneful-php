<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * A bounce or spam complaint recorded for an address. $code is the SMTP code or "spam-complaint";
 * only hard bounces suppress sends; $deliverabilityIssue is true when the sending side caused it.
 */
final class Bounce implements JsonSerializable
{
    use ArraySerializable;

    public function __construct(
        public readonly string $email = '',
        public readonly string $code = '',
        public readonly string $extendedCode = '',
        public readonly string $text = '',
        public readonly bool $isHard = false,
        public readonly bool $deliverabilityIssue = false,
        public readonly int $createdAt = 0,
        public readonly ?int $profileId = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            email: (string) ($data['email'] ?? ''),
            code: (string) ($data['code'] ?? ''),
            extendedCode: (string) ($data['extended_code'] ?? ''),
            text: (string) ($data['text'] ?? ''),
            isHard: (bool) ($data['is_hard'] ?? false),
            deliverabilityIssue: (bool) ($data['deliverability_issue'] ?? false),
            createdAt: (int) ($data['created_at'] ?? 0),
            profileId: isset($data['profile_id']) ? (int) $data['profile_id'] : null
        );
    }
}
