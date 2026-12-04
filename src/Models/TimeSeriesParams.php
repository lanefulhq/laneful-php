<?php

declare(strict_types=1);

namespace Laneful\Models;

/**
 * Range for email usage and stats. Dates are UTC days (YYYY-MM-DD); $granularity is "day" or
 * "month"; empty $workspaceIds means the whole organization.
 */
final class TimeSeriesParams
{
    /**
     * @param int[] $workspaceIds
     */
    public function __construct(
        public readonly array $workspaceIds = [],
        public readonly ?string $startDate = null,
        public readonly ?string $endDate = null,
        public readonly ?string $granularity = null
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

        if ($this->startDate !== null && $this->startDate !== '') {
            $query['start_date'] = $this->startDate;
        }

        if ($this->endDate !== null && $this->endDate !== '') {
            $query['end_date'] = $this->endDate;
        }

        if ($this->granularity !== null && $this->granularity !== '') {
            $query['granularity'] = $this->granularity;
        }

        return $query;
    }
}
