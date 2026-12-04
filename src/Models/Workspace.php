<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * A workspace of the organization.
 */
final class Workspace implements JsonSerializable
{
    use ArraySerializable;

    public function __construct(
        public readonly int $workspaceId = 0,
        public readonly string $name = ''
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            workspaceId: (int) ($data['workspace_id'] ?? 0),
            name: (string) ($data['name'] ?? '')
        );
    }
}
