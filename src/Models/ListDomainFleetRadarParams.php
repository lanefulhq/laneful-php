<?php

declare(strict_types=1);

namespace Laneful\Models;

/**
 * Query parameters for the domain fleet radar. $days is the window, 1 to 7 (default 3).
 */
final class ListDomainFleetRadarParams
{
    public function __construct(
        public readonly ?int $days = null,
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

        if ($this->days !== null && $this->days > 0) {
            $query['days'] = $this->days;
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
