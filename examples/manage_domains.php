<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Laneful\LanefulOrgClient;
use Laneful\Models\CreateDomainRequest;
use Laneful\Models\ListDomainsParams;
use Laneful\Models\UpdateDomainRequest;

$org = new LanefulOrgClient(
    authToken: getenv('LANEFUL_ORG_AUTH_TOKEN') ?: 'your-org-api-key-here',
    baseUrl: getenv('LANEFUL_ORG_BASE_URL') ?: LanefulOrgClient::DEFAULT_BASE_URL
);

$workspaceId = (int) (getenv('LANEFUL_WORKSPACE_ID') ?: 1);

try {
    $list = $org->listDomains($workspaceId, new ListDomainsParams(limit: 50));
    echo "Domains: " . count($list->domains) . "\n";

    $domain = $org->createDomain($workspaceId, new CreateDomainRequest(
        domain: 'mydomain.com',
        tracking: 'tracking',
        returnPath: 'return-path'
    ));
    echo "Created {$domain->domain}, verified=" . ($domain->verified ? 'yes' : 'no') . "\n";

    $domain = $org->verifyDomain($workspaceId, 'mydomain.com');
    echo "Verification: dmarc=" . ($domain->dmarcVerified ? 'yes' : 'no') . "\n";

    $trackId = 'e59f0a35-05bc-4516-b585-c06f69c3e67e';
    $domain = $org->updateDomain($workspaceId, 'mydomain.com', new UpdateDomainRequest($trackId));
    echo "Email track: {$domain->emailTrackId}\n";
} catch (\Laneful\Exceptions\LanefulException $e) {
    echo "Domain API error: " . $e->getMessage() . "\n";
}
