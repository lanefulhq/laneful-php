<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Paginated list of workspaces.
 */
final class ListWorkspacesResponse implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param Workspace[] $workspaces
     */
    public function __construct(
        public readonly array $workspaces = [],
        public readonly ?string $nextCursor = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            workspaces: array_map(
                static fn(array $item) => Workspace::fromArray($item),
                is_array($data['workspaces'] ?? null) ? $data['workspaces'] : []
            ),
            nextCursor: self::cursor($data)
        );
    }
}
