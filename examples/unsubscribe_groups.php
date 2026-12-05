<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Laneful\LanefulOrgClient;
use Laneful\Models\ListUnsubscribeGroupsParams;

$org = new LanefulOrgClient(
    authToken: getenv('LANEFUL_ORG_AUTH_TOKEN') ?: 'your-org-api-key-here',
    baseUrl: getenv('LANEFUL_ORG_BASE_URL') ?: LanefulOrgClient::DEFAULT_BASE_URL
);

$workspaceId = (int) (getenv('LANEFUL_WORKSPACE_ID') ?: 1);

try {
    $created = $org->createUnsubscribeGroup($workspaceId, 'Newsletters');
    echo "Created group {$created->unsubscribeGroupId}: {$created->name}\n";

    $updated = $org->updateUnsubscribeGroup(
        $workspaceId,
        $created->unsubscribeGroupId,
        'Weekly Newsletters'
    );
    echo "Updated name: {$updated->name}\n";

    $list = $org->listUnsubscribeGroups(
        $workspaceId,
        new ListUnsubscribeGroupsParams(limit: 50)
    );
    foreach ($list->unsubscribeGroups as $group) {
        echo "- {$group->unsubscribeGroupId} {$group->name}\n";
    }
} catch (\Laneful\Exceptions\LanefulException $e) {
    echo "Unsubscribe group API error: " . $e->getMessage() . "\n";
}
