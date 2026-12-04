<?php

declare(strict_types=1);

namespace Laneful\Models;

/**
 * Query parameters for listing unsubscribes.
 */
final class ListUnsubscribesParams
{
    public function __construct(
        public readonly ?string $cursor = null,
        public readonly ?int $limit = null,
        public readonly ?int $unsubscribeGroupId = null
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

        if ($this->unsubscribeGroupId !== null && $this->unsubscribeGroupId > 0) {
            $query['unsubscribe_group_id'] = $this->unsubscribeGroupId;
        }

        return $query;
    }
}
