<?php

declare(strict_types=1);

namespace Laneful\Tests\Unit;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Laneful\Exceptions\ApiException;
use Laneful\LanefulClient;
use Laneful\LanefulOrgClient;
use Laneful\Models\ApiKeyRequest;
use Laneful\Models\CreateLaneRequest;
use Laneful\Models\CreateTrackRequest;
use Laneful\Models\Domain;
use Laneful\Models\GooglePostmasterParams;
use Laneful\Models\ListBouncesParams;
use Laneful\Models\ListDomainFleetRadarParams;
use Laneful\Models\ListLanesParams;
use Laneful\Models\ListUnsubscribesParams;
use Laneful\Models\ListWorkspacesParams;
use Laneful\Models\MailSettings;
use Laneful\Models\PageParams;
use Laneful\Models\RelayLane;
use Laneful\Models\TimeSeriesParams;
use Laneful\Models\UpdateTrackRequest;
use Laneful\Models\WebhookConfigRequest;
use Laneful\Webhooks\DropReason;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * @covers \Laneful\ApiClient
 * @covers \Laneful\LanefulClient
 * @covers \Laneful\LanefulOrgClient
 */
final class OrgApiTest extends TestCase
{
    /** @var array<int, array{request: RequestInterface}> */
    private array $history = [];

    /**
     * @param array<string, mixed>|string $body
     */
    private function client(array|string $body, int $status = 200): LanefulOrgClient
    {
        $this->history = [];
        $mock = new MockHandler([
            new Response($status, ['Content-Type' => 'application/json'], is_string($body) ? $body : (string) json_encode($body)),
        ]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->history));

        return new LanefulOrgClient('token', new HttpClient(['handler' => $stack, 'http_errors' => false]));
    }

    private function request(): RequestInterface
    {
        return $this->history[0]['request'];
    }

    /**
     * @return array<string, mixed>
     */
    private function body(): array
    {
        $raw = (string) $this->request()->getBody();

        return $raw === '' ? [] : (array) json_decode($raw, true);
    }

    private function assertCall(string $method, string $pathAndQuery): void
    {
        $uri = $this->request()->getUri();
        $query = $uri->getQuery();
        $this->assertSame($method, $this->request()->getMethod());
        $this->assertSame($pathAndQuery, $uri->getPath() . ($query !== '' ? '?' . urldecode($query) : ''));
    }

    public function testWorkspaces(): void
    {
        $client = $this->client(['workspaces' => [['workspace_id' => 3, 'name' => 'Main']], 'next_cursor' => 'n1']);
        $list = $client->listWorkspaces(new ListWorkspacesParams(cursor: 'c', limit: 10, name: 'Main'));
        $this->assertCall('GET', '/v1/workspaces?cursor=c&limit=10&filter[name]=Main');
        $this->assertSame(3, $list->workspaces[0]->workspaceId);
        $this->assertSame('n1', $list->nextCursor);

        $client = $this->client(['workspace_id' => 4, 'name' => 'New']);
        $this->assertSame(4, $client->createWorkspace('New')->workspaceId);
        $this->assertSame(['name' => 'New'], $this->body());

        $client = $this->client(['message' => 'ok']);
        $this->assertSame('ok', $client->updateWorkspace(4, 'Renamed')->message);
        $this->assertCall('PUT', '/v1/workspaces');
        $this->assertSame(['workspace_id' => 4, 'name' => 'Renamed'], $this->body());

        $client = $this->client(['message' => 'ok']);
        $client->deleteWorkspace(4);
        $this->assertCall('DELETE', '/v1/workspaces/4');
    }

    public function testLanesAndTracks(): void
    {
        $client = $this->client(['lane_id' => 'l1']);
        $this->assertSame('l1', $client->createLane(CreateLaneRequest::ip('IP')));
        $this->assertSame('{"title":"IP","ip_lane":{}}', (string) $this->request()->getBody());

        $client = $this->client(['lane_id' => 'l2']);
        $client->createLane(CreateLaneRequest::relay('Relay', new RelayLane('smtp.example.com', 'u', 587, true, 'p')));
        $this->assertSame(
            ['title' => 'Relay', 'relay_lane' => ['hostname' => 'smtp.example.com', 'username' => 'u', 'port' => 587, 'use_tls' => true, 'password' => 'p']],
            $this->body()
        );

        $client = $this->client(['lanes' => [['lane_id' => 'l1', 'title' => 'IP', 'ip_lane' => ['ip' => '192.0.2.1']]]]);
        $lanes = $client->listLanes(new ListLanesParams(type: 'ip'));
        $this->assertCall('GET', '/v1/lanes?type=ip');
        $this->assertSame('192.0.2.1', $lanes->lanes[0]->ipLane?->ip);
        $this->assertNull($lanes->lanes[0]->relayLane);

        $client = $this->client(['lane_id' => 'l1', 'relay_lane' => ['hostname' => 'h', 'port' => 25]]);
        $this->assertSame(25, $client->getLane('l1')->relayLane?->port);

        $client = $this->client(['track' => ['track_id' => 't1', 'title' => 'T', 'tags' => ['a'], 'hourly_limit' => 500]]);
        $track = $client->createTrack(new CreateTrackRequest('T', ['l1'], ['a']));
        $this->assertSame(['title' => 'T', 'lane_ids' => ['l1'], 'tags' => ['a'], 'type' => 'email'], $this->body());
        $this->assertSame(500, $track->hourlyLimit);

        $client = $this->client(['track' => ['track_id' => 't1']]);
        $client->updateTrack('t1', new UpdateTrackRequest(addLaneIds: ['l2'], tags: []));
        $this->assertCall('PATCH', '/v1/tracks/t1');
        $this->assertSame(['add_lane_ids' => ['l2'], 'tags' => []], $this->body());

        $client = $this->client(['lanes' => [], 'next_cursor' => '']);
        $this->assertNull($client->listTrackLanes('t1', new PageParams(limit: 5))->nextCursor);
        $this->assertCall('GET', '/v1/tracks/t1/lanes?limit=5');
    }

    public function testUsageAndStats(): void
    {
        $client = $this->client([
            'start_date' => '2026-11-01', 'end_date' => '2026-11-30', 'granularity' => 'month',
            'total' => ['sent' => 42], 'usage' => [['start_date' => '2026-11-01', 'end_date' => '2026-11-30', 'sent' => 42]],
        ]);
        $usage = $client->getEmailUsage(new TimeSeriesParams([1, 2], '2026-11-01', '2026-11-30', 'month'));
        $this->assertCall('GET', '/v1/usage/emails?workspace_ids=1&workspace_ids=2&start_date=2026-11-01&end_date=2026-11-30&granularity=month');
        $this->assertSame(42, $usage->totalSent);
        $this->assertSame(42, $usage->usage[0]->sent);

        $client = $this->client([
            'start_date' => '2026-11-01', 'end_date' => '2026-11-02', 'granularity' => 'day',
            'total' => ['sent' => 5, 'delivered' => 4, 'opens' => 2], 'stats' => [['start_date' => '2026-11-01', 'end_date' => '2026-11-01', 'clicks' => 1]],
        ]);
        $stats = $client->getEmailStats();
        $this->assertCall('GET', '/v1/stats/emails');
        $this->assertSame(4, $stats->total->delivered);
        $this->assertNull($stats->total->startDate);
        $this->assertSame(1, $stats->stats[0]->clicks);
    }

    public function testWebhooks(): void
    {
        $hook = ['webhook_id' => 9, 'workspace_id' => 1, 'webhook_url' => 'https://example.com/h', 'event_types' => ['bounce'], 'batch_mode' => true, 'transformation_type' => 'sendgrid'];

        $client = $this->client(['webhook' => $hook, 'signing_secret' => 's3cret']);
        $created = $client->createWebhook(1, new WebhookConfigRequest('https://example.com/h', ['bounce'], true, WebhookConfigRequest::TRANSFORMATION_SENDGRID));
        $this->assertCall('POST', '/v1/workspaces/1/webhooks');
        $this->assertSame(['webhook_url' => 'https://example.com/h', 'event_types' => ['bounce'], 'batch_mode' => true, 'transformation_type' => 'sendgrid'], $this->body());
        $this->assertSame('s3cret', $created->signingSecret);
        $this->assertSame(9, $created->webhook->webhookId);

        $client = $this->client(['webhooks' => [$hook]]);
        $this->assertTrue($client->listWebhooks(1)[0]->batchMode);

        $client = $this->client(['webhook' => $hook]);
        $client->updateWebhook(1, 9, new WebhookConfigRequest('https://example.com/h'));
        $this->assertCall('PATCH', '/v1/workspaces/1/webhooks/9');
        $this->assertSame(['webhook_url' => 'https://example.com/h', 'event_types' => []], $this->body());

        $client = $this->client(['signing_secret' => 'abc']);
        $this->assertSame('abc', $client->getWebhookSecret(1, 9));
        $this->assertCall('GET', '/v1/workspaces/1/webhooks/9/secret');
    }

    public function testSuppressions(): void
    {
        $client = $this->client(['bounces' => [['email' => 'a@example.com', 'code' => '550', 'is_hard' => true, 'deliverability_issue' => false]], 'next_cursor' => 'x']);
        $bounces = $client->listBounces(1, new ListBouncesParams(email: 'a@example.com'));
        $this->assertCall('GET', '/v1/workspaces/1/bounces?email=a@example.com');
        $this->assertTrue($bounces->bounces[0]->isHard);
        $this->assertSame('x', $bounces->nextCursor);

        $client = $this->client(['message' => 'ok']);
        $client->deleteBounces(1, ['a@example.com']);
        $this->assertCall('DELETE', '/v1/workspaces/1/bounces');
        $this->assertSame(['emails' => ['a@example.com']], $this->body());

        $client = $this->client(['unsubscribes' => [['email' => 'b@example.com', 'unsubscribe_groups' => [['unsubscribe_group_id' => 7, 'name' => 'News']]]]]);
        $unsubs = $client->listUnsubscribes(1, new ListUnsubscribesParams(unsubscribeGroupId: 7));
        $this->assertCall('GET', '/v1/workspaces/1/unsubscribes?unsubscribe_group_id=7');
        $this->assertSame(7, $unsubs->unsubscribes[0]->unsubscribeGroups[0]->unsubscribeGroupId);

        $client = $this->client(['message' => 'ok']);
        $client->deleteUnsubscribes(1, ['b@example.com']);
        $this->assertCall('DELETE', '/v1/workspaces/1/unsubscribes');
    }

    public function testApiKeys(): void
    {
        $client = $this->client(['api_key' => ['api_key_id' => 'k1', 'workspace_id' => 1, 'name' => 'Main', 'track_id' => 't1', 'allowed_ips' => ['203.0.113.10'], 'key' => 'secret']], 201);
        $key = $client->createApiKey(1, new ApiKeyRequest('Main', 't1', ['203.0.113.10']));
        $this->assertCall('POST', '/v1/workspaces/1/api_keys');
        $this->assertSame(['name' => 'Main', 'track_id' => 't1', 'allowed_ips' => ['203.0.113.10']], $this->body());
        $this->assertSame('secret', $key->key);

        $client = $this->client(['api_keys' => [['api_key_id' => 'k1']]]);
        $keys = $client->listApiKeys(1);
        $this->assertNull($keys[0]->key);

        $client = $this->client(['api_key' => ['api_key_id' => 'k1']]);
        $client->updateApiKey(1, 'k1', new ApiKeyRequest(allowedIps: []));
        $this->assertCall('PATCH', '/v1/workspaces/1/api_keys/k1');
        $this->assertSame(['allowed_ips' => []], $this->body());

        $client = $this->client(['message' => 'ok']);
        $client->deleteApiKey(1, 'k1');
        $this->assertCall('DELETE', '/v1/workspaces/1/api_keys/k1');
    }

    public function testAnalytics(): void
    {
        $client = $this->client(['domains' => [[
            'domain' => 'example.com', 'workspace_id' => null, 'volume' => 1000, 'health' => 'watch',
            'daily_bands' => ['healthy', 'watch'], 'low_volume' => false, 'first_in_band_at' => null,
            'reasons' => [['source' => 'event_spam', 'band' => 'watch', 'day' => '2026-12-01', 'value' => '0.2%', 'detail' => 'd']],
        ]]]);
        $fleet = $client->listDomainFleetRadar(new ListDomainFleetRadarParams(days: 7));
        $this->assertCall('GET', '/v1/analytics/radar/domain-fleet?days=7');
        $this->assertNull($fleet->domains[0]->workspaceId);
        $this->assertSame('event_spam', $fleet->domains[0]->reasons[0]->source);
        $this->assertNull($fleet->domains[0]->reasons[0]->metric);

        $client = $this->client(['enabled' => true, 'complete' => false, 'tracks' => ['t1' => ['total' => 12, 'isp' => ['gmail' => 10, 'outlook' => 2]]]]);
        $depth = $client->getQueueDepth('t1');
        $this->assertCall('GET', '/v1/analytics/queue-depth?track_id=t1');
        $this->assertSame(10, $depth->tracks['t1']->isp['gmail']);
        $this->assertFalse($depth->complete);

        $client = $this->client(['domain_stats' => [['domain' => 'example.com', 'spam_rate' => 0.05, 'dmarc_success_rate' => 99.5]]]);
        $stats = $client->listGooglePostmasterDomainStats(new GooglePostmasterParams(workspaceIds: [1], domain: 'example.com'));
        $this->assertCall('GET', '/v1/analytics/google-postmaster/domain-stats?workspace_ids=1&domain=example.com');
        $this->assertSame(99.5, $stats->domainStats[0]->dmarcSuccessRate);

        $client = $this->client(['compliance_reports' => [['domain' => 'example.com', 'requirement' => 'DMARC_POLICY', 'status' => 'COMPLIANT']]]);
        $reports = $client->listGooglePostmasterComplianceReports(new GooglePostmasterParams(latestOnly: true));
        $this->assertCall('GET', '/v1/analytics/google-postmaster/compliance-reports?latest_only=true');
        $this->assertSame('COMPLIANT', $reports->complianceReports[0]->status);
    }

    public function testDomainDnsRecords(): void
    {
        $client = $this->client(['domain' => 'example.com', 'dns_records' => [
            ['purpose' => 'dmarc', 'type' => 'TXT', 'name' => '_dmarc.example.com.', 'value' => 'v=DMARC1', 'required' => true, 'verified' => false, 'status' => 'missing', 'reports_to_laneful' => false],
        ]]);
        $domain = $client->verifyDomain(1, 'example.com');
        $this->assertSame('missing', $domain->dnsRecords[0]->status);
        $this->assertFalse($domain->dnsRecords[0]->reportsToLaneful);
        $this->assertSame('_dmarc.example.com.', Domain::fromArray($domain->toArray())->dnsRecords[0]->name);
    }

    public function testErrors(): void
    {
        $client = $this->client(['error' => 'DNS lookups unavailable'], 503);
        try {
            $client->verifyDomain(1, 'example.com');
            $this->fail('expected ApiException');
        } catch (ApiException $e) {
            $this->assertSame(503, $e->getStatusCode());
            $this->assertSame('DNS lookups unavailable', $e->getErrorMessage());
        }
    }

    /**
     * @return array<string, array{int, array<string, mixed>, string}>
     */
    public static function errorBodies(): array
    {
        return [
            'validation message' => [400, ['message' => 'request body has an error'], 'request body has an error'],
            'lane error code and message' => [
                400,
                ['error' => 'relay_auth_failed', 'message' => 'SMTP authentication failed'],
                'relay_auth_failed: SMTP authentication failed',
            ],
            'not found' => [404, ['code' => 404, 'error' => 'Workspace not found'], 'Workspace not found'],
        ];
    }

    /**
     * @dataProvider errorBodies
     * @param array<string, mixed> $body
     */
    public function testErrorBodies(int $status, array $body, string $expected): void
    {
        $client = $this->client($body, $status);
        try {
            $client->deleteWorkspace(9);
            $this->fail('expected ApiException');
        } catch (ApiException $e) {
            $this->assertSame($status, $e->getStatusCode());
            $this->assertSame($expected, $e->getErrorMessage());
        }
    }

    public function testOrgClientDefaultsToOrgHost(): void
    {
        $client = $this->client(['workspaces' => []]);
        $client->listWorkspaces();
        $this->assertSame('https://api.laneful.net/v1/workspaces', (string) $this->request()->getUri());
        $this->assertSame('https://api.laneful.net', LanefulOrgClient::DEFAULT_BASE_URL);
    }

    public function testClientsKeepTheirOwnMethods(): void
    {
        $this->assertFalse(method_exists(LanefulClient::class, 'listDomains'));
        $this->assertFalse(method_exists(LanefulOrgClient::class, 'sendEmail'));
    }

    public function testSkipSuppressionsAndDropReason(): void
    {
        $settings = new MailSettings(skipSuppressions: true);
        $this->assertSame(['skip_suppressions' => true], $settings->toArray());
        $this->assertTrue(MailSettings::fromArray(['skip_suppressions' => true])->skipSuppressions);
        $this->assertSame('suppressed', DropReason::SUPPRESSED);
    }
}
