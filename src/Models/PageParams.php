<?php

declare(strict_types=1);

namespace Laneful\Models;

/**
 * Cursor pagination for endpoints that take only a cursor and a limit.
 */
final class PageParams
{
    public function __construct(
        public readonly ?string $cursor = null,
        public readonly ?int $limit = null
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

        return $query;
    }
}
