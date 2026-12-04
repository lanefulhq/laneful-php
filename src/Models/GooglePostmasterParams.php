<?php

declare(strict_types=1);

namespace Laneful\Models;

/**
 * Query parameters for Google Postmaster domain stats and compliance reports. Dates are UTC days
 * (YYYY-MM-DD). $latestOnly (compliance reports only) keeps each domain's most recent report.
 */
final class GooglePostmasterParams
{
    /**
     * @param int[] $workspaceIds
     */
    public function __construct(
        public readonly array $workspaceIds = [],
        public readonly ?string $domain = null,
        public readonly ?string $startDate = null,
        public readonly ?string $endDate = null,
        public readonly ?string $cursor = null,
        public readonly ?int $limit = null,
        public readonly ?bool $latestOnly = null
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        $query = [];

        if ($this->workspaceIds !== []) {
            $query['workspace_ids'] = $this->workspaceIds;
        }

        if ($this->domain !== null && $this->domain !== '') {
            $query['domain'] = $this->domain;
        }

        if ($this->startDate !== null && $this->startDate !== '') {
            $query['start_date'] = $this->startDate;
        }

        if ($this->endDate !== null && $this->endDate !== '') {
            $query['end_date'] = $this->endDate;
        }

        if ($this->cursor !== null && $this->cursor !== '') {
            $query['cursor'] = $this->cursor;
        }

        if ($this->limit !== null && $this->limit > 0) {
            $query['limit'] = $this->limit;
        }

        if ($this->latestOnly !== null) {
            $query['latest_only'] = $this->latestOnly ? 'true' : 'false';
        }

        return $query;
    }
}
