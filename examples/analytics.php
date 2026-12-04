<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Laneful\LanefulOrgClient;
use Laneful\Models\ListDomainSpamRatioRadarParams;
use Laneful\Models\ListGooglePostmasterSpamReportsParams;
use Laneful\Models\ListSndsReportsParams;

$org = new LanefulOrgClient(
    authToken: getenv('LANEFUL_ORG_AUTH_TOKEN') ?: 'your-org-api-key-here',
    baseUrl: getenv('LANEFUL_ORG_BASE_URL') ?: LanefulOrgClient::DEFAULT_BASE_URL
);

try {
    $radar = $org->listDomainSpamRatioRadar(new ListDomainSpamRatioRadarParams(
        startDate: (new DateTimeImmutable('-7 days'))->format('Y-m-d'),
        endDate: (new DateTimeImmutable())->format('Y-m-d')
    ));
    foreach ($radar->radar as $entry) {
        echo "{$entry->date} {$entry->domain} @{$entry->esp}: {$entry->spamRatio}%\n";
    }

    $postmaster = $org->listGooglePostmasterSpamReports(
        new ListGooglePostmasterSpamReportsParams(domain: 'example.com')
    );
    foreach ($postmaster->spamReports as $report) {
        echo "{$report->date} {$report->domain}: {$report->spamRatio}%\n";
    }

    $snds = $org->listSndsReports(new ListSndsReportsParams());
    foreach ($snds->sndsReports as $report) {
        echo "{$report->date} {$report->ip}: filter={$report->filterResult} complaint={$report->complaintRate}%\n";
    }
} catch (\Laneful\Exceptions\LanefulException $e) {
    echo "Analytics API error: " . $e->getMessage() . "\n";
}
