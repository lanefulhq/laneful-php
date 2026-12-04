<?php

declare(strict_types=1);

namespace Laneful\Models;

/**
 * Query parameters for listing bounces. $email filters by address.
 */
final class ListBouncesParams
{
    public function __construct(
        public readonly ?string $cursor = null,
        public readonly ?int $limit = null,
        public readonly ?string $email = null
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

        if ($this->email !== null && $this->email !== '') {
            $query['email'] = $this->email;
        }

        return $query;
    }
}
