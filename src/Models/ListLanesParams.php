<?php

declare(strict_types=1);

namespace Laneful\Models;

/**
 * Query parameters for listing lanes. $type is "ip" or "relay".
 */
final class ListLanesParams
{
    public function __construct(
        public readonly ?string $type = null,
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

        if ($this->type !== null && $this->type !== '') {
            $query['type'] = $this->type;
        }

        if ($this->cursor !== null && $this->cursor !== '') {
            $query['cursor'] = $this->cursor;
        }

        if ($this->limit !== null && $this->limit > 0) {
            $query['limit'] = $this->limit;
        }

        return $query;
    }
}
