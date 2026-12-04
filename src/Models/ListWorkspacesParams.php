<?php

declare(strict_types=1);

namespace Laneful\Models;

/**
 * Query parameters for listing workspaces. $name filters by workspace name.
 */
final class ListWorkspacesParams
{
    public function __construct(
        public readonly ?string $cursor = null,
        public readonly ?int $limit = null,
        public readonly ?string $name = null
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        $query = [];

        if ($this->cursor !== null && $this->cursor !== '') {
            $query['cursor'] = $this->cursor;
        }

        if ($this->limit !== null && $this->limit > 0) {
            $query['limit'] = $this->limit;
        }

        if ($this->name !== null && $this->name !== '') {
            $query['filter[name]'] = $this->name;
        }

        return $query;
    }
}
