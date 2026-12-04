<?php

declare(strict_types=1);

namespace Laneful;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use Laneful\Exceptions\ApiException;
use Laneful\Exceptions\HttpException;
use Laneful\Exceptions\ValidationException;
use Laneful\Models\ApiKey;
use Laneful\Models\ApiKeyRequest;
use Laneful\Models\CreateDomainRequest;
use Laneful\Models\CreateLaneRequest;
use Laneful\Models\CreateTrackRequest;
use Laneful\Models\CreateWebhookResponse;
use Laneful\Models\Domain;
use Laneful\Models\Email;
use Laneful\Models\EmailStats;
use Laneful\Models\EmailUsage;
use Laneful\Models\GooglePostmasterParams;
use Laneful\Models\Lane;
use Laneful\Models\ListBouncesParams;
use Laneful\Models\ListBouncesResponse;
use Laneful\Models\ListDomainFleetRadarParams;
use Laneful\Models\ListDomainFleetRadarResponse;
use Laneful\Models\ListDomainSpamRatioRadarParams;
use Laneful\Models\ListDomainSpamRatioRadarResponse;
use Laneful\Models\ListDomainsParams;
use Laneful\Models\ListDomainsResponse;
use Laneful\Models\ListGooglePostmasterComplianceReportsResponse;
use Laneful\Models\ListGooglePostmasterDomainStatsResponse;
use Laneful\Models\ListGooglePostmasterSpamReportsParams;
use Laneful\Models\ListGooglePostmasterSpamReportsResponse;
use Laneful\Models\ListLanesParams;
use Laneful\Models\ListLanesResponse;
use Laneful\Models\ListSndsReportsParams;
use Laneful\Models\ListSndsReportsResponse;
use Laneful\Models\ListTracksResponse;
use Laneful\Models\ListUnsubscribeGroupsParams;
use Laneful\Models\ListUnsubscribeGroupsResponse;
use Laneful\Models\ListUnsubscribesParams;
use Laneful\Models\ListUnsubscribesResponse;
use Laneful\Models\ListWorkspacesParams;
use Laneful\Models\ListWorkspacesResponse;
use Laneful\Models\MailSettings;
use Laneful\Models\PageParams;
use Laneful\Models\QueueDepth;
use Laneful\Models\SuccessResponse;
use Laneful\Models\TimeSeriesParams;
use Laneful\Models\Track;
use Laneful\Models\UnsubscribeGroup;
use Laneful\Models\UpdateDomainRequest;
use Laneful\Models\UpdateTrackRequest;
use Laneful\Models\WebhookConfig;
use Laneful\Models\WebhookConfigRequest;
use Laneful\Models\Workspace;
use Psr\Http\Message\ResponseInterface;

/**
 * Main client for communicating with the Laneful API.
 *
 * Email sending uses a send host (https://your-endpoint.send.laneful.net).
 * Organization endpoints (workspaces, lanes, tracks, domains, webhooks, API keys,
 * suppressions, usage, stats and analytics) use the organization API host (https://api.laneful.net).
 */
final class LanefulClient
{
    private const API_VERSION = 'v1';
    private const VERSION = '1.3.0';
    private const DEFAULT_TIMEOUT = 30;

    private HttpClient $httpClient;

    public function __construct(
        private string $baseUrl,
        private string $authToken,
        ?HttpClient $httpClient = null,
        private int $timeout = self::DEFAULT_TIMEOUT
    ) {
        if (empty($this->baseUrl)) {
            throw new ValidationException('Base URL cannot be empty');
        }

        if (empty($this->authToken)) {
            throw new ValidationException('Auth token cannot be empty');
        }

        $this->httpClient = $httpClient ?? $this->createDefaultHttpClient();
    }

    /**
     * Send a single email.
     *
     * @return array<string, mixed> API response data
     * @throws ApiException When the API returns an error
     * @throws HttpException When HTTP communication fails
     */
    public function sendEmail(Email $email, ?MailSettings $settings = null): array
    {
        return $this->sendEmails([$email], $settings);
    }

    /**
     * Send multiple emails.
     *
     * A 408 timeout means some of the emails may already have been accepted: retry with the same
     * MailSettings idempotencyKey so they are not sent twice.
     *
     * @param Email[] $emails Array of emails to send
     * @return array<string, mixed> API response data
     * @throws ApiException When the API returns an error
     * @throws HttpException When HTTP communication fails
     * @throws ValidationException When input validation fails
     */
    public function sendEmails(array $emails, ?MailSettings $settings = null): array
    {
        if (empty($emails)) {
            throw new ValidationException('Emails array cannot be empty');
        }

        foreach ($emails as $email) {
            if (!$email instanceof Email) {
                throw new ValidationException('All items in emails array must be Email instances');
            }
        }

        $requestData = [
            'emails' => array_map(static fn(Email $email) => $email->toArray(), $emails),
        ];

        if ($settings !== null) {
            $requestData['mail_settings'] = $settings->toArray();
        }

        return $this->request('POST', '/email/send', $requestData);
    }

    /**
     * List unsubscribe groups for a workspace.
     *
     * Uses the organization API host (https://api.laneful.net).
     */
    public function listUnsubscribeGroups(
        int $workspaceId,
        ?ListUnsubscribeGroupsParams $params = null
    ): ListUnsubscribeGroupsResponse {
        $query = $params?->toQuery() ?? [];

        return ListUnsubscribeGroupsResponse::fromArray(
            $this->request(
                'GET',
                "/workspaces/{$workspaceId}/unsubscribe-groups",
                null,
                $query
            )
        );
    }

    /**
     * Create an unsubscribe group in a workspace.
     *
     * Uses the organization API host (https://api.laneful.net).
     */
    public function createUnsubscribeGroup(int $workspaceId, string $name): UnsubscribeGroup
    {
        $data = $this->request(
            'POST',
            "/workspaces/{$workspaceId}/unsubscribe-groups",
            ['name' => $name]
        );

        return UnsubscribeGroup::fromArray($data['unsubscribe_group'] ?? $data);
    }

    /**
     * Update an unsubscribe group.
     *
     * Uses the organization API host (https://api.laneful.net).
     */
    public function updateUnsubscribeGroup(
        int $workspaceId,
        int $unsubscribeGroupId,
        string $name
    ): UnsubscribeGroup {
        $data = $this->request(
            'PATCH',
            "/workspaces/{$workspaceId}/unsubscribe-groups/{$unsubscribeGroupId}",
            ['name' => $name]
        );

        return UnsubscribeGroup::fromArray($data['unsubscribe_group'] ?? $data);
    }

    /**
     * List sending domains for a workspace.
     *
     * Uses the organization API host (https://api.laneful.net).
     */
    public function listDomains(int $workspaceId, ?ListDomainsParams $params = null): ListDomainsResponse
    {
        $query = $params?->toQuery() ?? [];

        return ListDomainsResponse::fromArray(
            $this->request('GET', "/workspaces/{$workspaceId}/domains", null, $query)
        );
    }

    /**
     * Get a single sending domain by name.
     *
     * Uses the organization API host (https://api.laneful.net).
     */
    public function getDomain(int $workspaceId, string $domain): Domain
    {
        $encoded = rawurlencode($domain);

        return Domain::fromArray(
            $this->request('GET', "/workspaces/{$workspaceId}/domains/{$encoded}")
        );
    }

    /**
     * Create a sending domain in a workspace.
     *
     * Uses the organization API host (https://api.laneful.net).
     */
    public function createDomain(int $workspaceId, CreateDomainRequest $request): Domain
    {
        return Domain::fromArray(
            $this->request('POST', "/workspaces/{$workspaceId}/domains", $request->toArray())
        );
    }

    /**
     * Update a domain's mutable settings (currently the email track).
     *
     * Uses the organization API host (https://api.laneful.net).
     */
    public function updateDomain(
        int $workspaceId,
        string $domain,
        UpdateDomainRequest $request
    ): Domain {
        $encoded = rawurlencode($domain);

        return Domain::fromArray(
            $this->request(
                'PATCH',
                "/workspaces/{$workspaceId}/domains/{$encoded}",
                $request->toArray()
            )
        );
    }

    /**
     * Check the domain's DNS records now and return the domain with the result. Each DNS record
     * in the response carries a status (verified, missing, invalid or multiple_records).
     * Fails with a 400 when the domain is not in the workspace, a 429 when checks are rate
     * limited, and a 503 when DNS lookups are unavailable (retry later).
     *
     * Uses the organization API host (https://api.laneful.net).
     */
    public function verifyDomain(int $workspaceId, string $domain): Domain
    {
        $encoded = rawurlencode($domain);

        return Domain::fromArray(
            $this->request('POST', "/workspaces/{$workspaceId}/domains/{$encoded}/verify")
        );
    }

    /**
     * Delete a sending domain from a workspace.
     *
     * Uses the organization API host (https://api.laneful.net).
     */
    public function deleteDomain(int $workspaceId, string $domain): SuccessResponse
    {
        $encoded = rawurlencode($domain);

        return SuccessResponse::fromArray(
            $this->request('DELETE', "/workspaces/{$workspaceId}/domains/{$encoded}")
        );
    }

    /**
     * List domains whose spam complaint ratio reached a critical level.
     *
     * Uses the organization API host (https://api.laneful.net).
     */
    public function listDomainSpamRatioRadar(
        ?ListDomainSpamRatioRadarParams $params = null
    ): ListDomainSpamRatioRadarResponse {
        $query = $params?->toQuery() ?? [];

        return ListDomainSpamRatioRadarResponse::fromArray(
            $this->request('GET', '/analytics/radar/domain-spam-ratio', null, $query)
        );
    }

    /**
     * List daily Google Postmaster Tools spam-rate reports.
     *
     * Uses the organization API host (https://api.laneful.net).
     */
    public function listGooglePostmasterSpamReports(
        ?ListGooglePostmasterSpamReportsParams $params = null
    ): ListGooglePostmasterSpamReportsResponse {
        $query = $params?->toQuery() ?? [];

        return ListGooglePostmasterSpamReportsResponse::fromArray(
            $this->request('GET', '/analytics/google-postmaster/spam-reports', null, $query)
        );
    }

    /**
     * List daily Microsoft SNDS reports for the organization's sending IPs.
     *
     * Uses the organization API host (https://api.laneful.net).
     */
    public function listSndsReports(?ListSndsReportsParams $params = null): ListSndsReportsResponse
    {
        $query = $params?->toQuery() ?? [];

        return ListSndsReportsResponse::fromArray(
            $this->request('GET', '/analytics/microsoft-snds/reports', null, $query)
        );
    }

    /**
     * List the organization's workspaces.
     */
    public function listWorkspaces(?ListWorkspacesParams $params = null): ListWorkspacesResponse
    {
        return ListWorkspacesResponse::fromArray(
            $this->request('GET', '/workspaces', null, $params?->toQuery() ?? [])
        );
    }

    /**
     * Create a workspace.
     */
    public function createWorkspace(string $name): Workspace
    {
        return Workspace::fromArray($this->request('POST', '/workspaces', ['name' => $name]));
    }

    /**
     * Rename a workspace.
     */
    public function updateWorkspace(int $workspaceId, string $name): SuccessResponse
    {
        return SuccessResponse::fromArray(
            $this->request('PUT', '/workspaces', ['workspace_id' => $workspaceId, 'name' => $name])
        );
    }

    /**
     * Delete a workspace.
     */
    public function deleteWorkspace(int $workspaceId): SuccessResponse
    {
        return SuccessResponse::fromArray($this->request('DELETE', "/workspaces/{$workspaceId}"));
    }

    /**
     * List the organization's lanes.
     */
    public function listLanes(?ListLanesParams $params = null): ListLanesResponse
    {
        return ListLanesResponse::fromArray($this->request('GET', '/lanes', null, $params?->toQuery() ?? []));
    }

    /**
     * Create an IP or relay lane and return its ID.
     */
    public function createLane(CreateLaneRequest $request): string
    {
        $data = $this->request('POST', '/lanes', $request->toArray());

        return (string) ($data['lane_id'] ?? '');
    }

    /**
     * Get a lane.
     */
    public function getLane(string $laneId): Lane
    {
        return Lane::fromArray($this->request('GET', '/lanes/' . rawurlencode($laneId)));
    }

    /**
     * Delete a lane. Fails with a 400 while a track uses it.
     */
    public function deleteLane(string $laneId): SuccessResponse
    {
        return SuccessResponse::fromArray($this->request('DELETE', '/lanes/' . rawurlencode($laneId)));
    }

    /**
     * List the organization's tracks.
     */
    public function listTracks(?PageParams $params = null): ListTracksResponse
    {
        return ListTracksResponse::fromArray($this->request('GET', '/tracks', null, $params?->toQuery() ?? []));
    }

    /**
     * Create a track.
     */
    public function createTrack(CreateTrackRequest $request): Track
    {
        return Track::fromArray($this->request('POST', '/tracks', $request->toArray()));
    }

    /**
     * Get a track.
     */
    public function getTrack(string $trackId): Track
    {
        return Track::fromArray($this->request('GET', '/tracks/' . rawurlencode($trackId)));
    }

    /**
     * Update a track's title, tags or lanes.
     */
    public function updateTrack(string $trackId, UpdateTrackRequest $request): Track
    {
        return Track::fromArray($this->request('PATCH', '/tracks/' . rawurlencode($trackId), $request->toArray()));
    }

    /**
     * Delete a track. Fails with a 400 while an API key or domain uses it.
     */
    public function deleteTrack(string $trackId): SuccessResponse
    {
        return SuccessResponse::fromArray($this->request('DELETE', '/tracks/' . rawurlencode($trackId)));
    }

    /**
     * List the lanes of a track.
     */
    public function listTrackLanes(string $trackId, ?PageParams $params = null): ListLanesResponse
    {
        return ListLanesResponse::fromArray(
            $this->request('GET', '/tracks/' . rawurlencode($trackId) . '/lanes', null, $params?->toQuery() ?? [])
        );
    }

    /**
     * Get how many emails the organization sent, per day or month.
     */
    public function getEmailUsage(?TimeSeriesParams $params = null): EmailUsage
    {
        return EmailUsage::fromArray($this->request('GET', '/usage/emails', null, $params?->toQuery() ?? []));
    }

    /**
     * Get email event counts (deliveries, bounces, opens, ...), per day or month.
     */
    public function getEmailStats(?TimeSeriesParams $params = null): EmailStats
    {
        return EmailStats::fromArray($this->request('GET', '/stats/emails', null, $params?->toQuery() ?? []));
    }

    /**
     * List a workspace's webhooks.
     *
     * @return WebhookConfig[]
     */
    public function listWebhooks(int $workspaceId): array
    {
        $data = $this->request('GET', "/workspaces/{$workspaceId}/webhooks");

        return array_map(
            static fn(array $item) => WebhookConfig::fromArray($item),
            is_array($data['webhooks'] ?? null) ? $data['webhooks'] : []
        );
    }

    /**
     * Create a webhook (at most 5 per workspace). The response carries its signing secret.
     */
    public function createWebhook(int $workspaceId, WebhookConfigRequest $request): CreateWebhookResponse
    {
        return CreateWebhookResponse::fromArray(
            $this->request('POST', "/workspaces/{$workspaceId}/webhooks", $request->toArray())
        );
    }

    /**
     * Get a webhook.
     */
    public function getWebhook(int $workspaceId, int $webhookId): WebhookConfig
    {
        return WebhookConfig::fromArray($this->request('GET', "/workspaces/{$workspaceId}/webhooks/{$webhookId}"));
    }

    /**
     * Replace a webhook's settings. A null batchMode or transformationType resets it to its default.
     */
    public function updateWebhook(int $workspaceId, int $webhookId, WebhookConfigRequest $request): WebhookConfig
    {
        return WebhookConfig::fromArray(
            $this->request('PATCH', "/workspaces/{$workspaceId}/webhooks/{$webhookId}", $request->toArray())
        );
    }

    /**
     * Delete a webhook.
     */
    public function deleteWebhook(int $workspaceId, int $webhookId): SuccessResponse
    {
        return SuccessResponse::fromArray(
            $this->request('DELETE', "/workspaces/{$workspaceId}/webhooks/{$webhookId}")
        );
    }

    /**
     * Get the secret used to sign a webhook's payloads, for WebhookVerifier.
     */
    public function getWebhookSecret(int $workspaceId, int $webhookId): string
    {
        $data = $this->request('GET', "/workspaces/{$workspaceId}/webhooks/{$webhookId}/secret");

        return (string) ($data['signing_secret'] ?? '');
    }

    /**
     * List a workspace's bounces and spam complaints.
     */
    public function listBounces(int $workspaceId, ?ListBouncesParams $params = null): ListBouncesResponse
    {
        return ListBouncesResponse::fromArray(
            $this->request('GET', "/workspaces/{$workspaceId}/bounces", null, $params?->toQuery() ?? [])
        );
    }

    /**
     * Remove addresses from a workspace's bounce list so they can be sent to again.
     *
     * @param string[] $emails
     */
    public function deleteBounces(int $workspaceId, array $emails): SuccessResponse
    {
        return SuccessResponse::fromArray(
            $this->request('DELETE', "/workspaces/{$workspaceId}/bounces", ['emails' => array_values($emails)])
        );
    }

    /**
     * List a workspace's unsubscribed addresses.
     */
    public function listUnsubscribes(int $workspaceId, ?ListUnsubscribesParams $params = null): ListUnsubscribesResponse
    {
        return ListUnsubscribesResponse::fromArray(
            $this->request('GET', "/workspaces/{$workspaceId}/unsubscribes", null, $params?->toQuery() ?? [])
        );
    }

    /**
     * Resubscribe addresses in a workspace.
     *
     * @param string[] $emails
     */
    public function deleteUnsubscribes(int $workspaceId, array $emails): SuccessResponse
    {
        return SuccessResponse::fromArray(
            $this->request('DELETE', "/workspaces/{$workspaceId}/unsubscribes", ['emails' => array_values($emails)])
        );
    }

    /**
     * List a workspace's API keys. Their secrets are not returned.
     *
     * @return ApiKey[]
     */
    public function listApiKeys(int $workspaceId): array
    {
        $data = $this->request('GET', "/workspaces/{$workspaceId}/api_keys");

        return array_map(
            static fn(array $item) => ApiKey::fromArray($item),
            is_array($data['api_keys'] ?? null) ? $data['api_keys'] : []
        );
    }

    /**
     * Create an API key. The returned key's $key is the secret, which is only returned here.
     */
    public function createApiKey(int $workspaceId, ApiKeyRequest $request): ApiKey
    {
        return ApiKey::fromArray($this->request('POST', "/workspaces/{$workspaceId}/api_keys", $request->toArray()));
    }

    /**
     * Get an API key.
     */
    public function getApiKey(int $workspaceId, string $apiKeyId): ApiKey
    {
        return ApiKey::fromArray(
            $this->request('GET', "/workspaces/{$workspaceId}/api_keys/" . rawurlencode($apiKeyId))
        );
    }

    /**
     * Update an API key's name, track or allowed IPs.
     */
    public function updateApiKey(int $workspaceId, string $apiKeyId, ApiKeyRequest $request): ApiKey
    {
        return ApiKey::fromArray(
            $this->request(
                'PATCH',
                "/workspaces/{$workspaceId}/api_keys/" . rawurlencode($apiKeyId),
                $request->toArray()
            )
        );
    }

    /**
     * Delete an API key.
     */
    public function deleteApiKey(int $workspaceId, string $apiKeyId): SuccessResponse
    {
        return SuccessResponse::fromArray(
            $this->request('DELETE', "/workspaces/{$workspaceId}/api_keys/" . rawurlencode($apiKeyId))
        );
    }

    /**
     * List the deliverability health of every sending domain, worst first.
     */
    public function listDomainFleetRadar(?ListDomainFleetRadarParams $params = null): ListDomainFleetRadarResponse
    {
        return ListDomainFleetRadarResponse::fromArray(
            $this->request('GET', '/analytics/radar/domain-fleet', null, $params?->toQuery() ?? [])
        );
    }

    /**
     * Get the mail queued for delivery per track and mailbox provider (enterprise only).
     */
    public function getQueueDepth(?string $trackId = null): QueueDepth
    {
        return QueueDepth::fromArray(
            $this->request('GET', '/analytics/queue-depth', null, ['track_id' => $trackId])
        );
    }

    /**
     * List daily Google Postmaster Tools stats per domain.
     */
    public function listGooglePostmasterDomainStats(
        ?GooglePostmasterParams $params = null
    ): ListGooglePostmasterDomainStatsResponse {
        return ListGooglePostmasterDomainStatsResponse::fromArray(
            $this->request('GET', '/analytics/google-postmaster/domain-stats', null, $params?->toQuery() ?? [])
        );
    }

    /**
     * List Google's verdicts on the Gmail bulk-sender requirements per domain.
     */
    public function listGooglePostmasterComplianceReports(
        ?GooglePostmasterParams $params = null
    ): ListGooglePostmasterComplianceReportsResponse {
        return ListGooglePostmasterComplianceReportsResponse::fromArray(
            $this->request('GET', '/analytics/google-postmaster/compliance-reports', null, $params?->toQuery() ?? [])
        );
    }

    /**
     * Create the default HTTP client with appropriate configuration.
     */
    private function createDefaultHttpClient(): HttpClient
    {
        return new HttpClient([
            RequestOptions::TIMEOUT => $this->timeout,
            RequestOptions::VERIFY => true, // Always verify SSL certificates
            RequestOptions::HTTP_ERRORS => false, // Handle HTTP errors manually
        ]);
    }

    /**
     * Get default headers for API requests.
     *
     * @return array<string, string>
     */
    private function getDefaultHeaders(bool $withJson = true): array
    {
        $headers = [
            'Authorization' => "Bearer {$this->authToken}",
            'Accept' => 'application/json',
            'User-Agent' => 'laneful-php/' . self::VERSION,
        ];

        if ($withJson) {
            $headers['Content-Type'] = 'application/json';
        }

        return $headers;
    }

    /**
     * Build the full API URL.
     */
    private function buildUrl(string $endpoint): string
    {
        $baseUrl = rtrim($this->baseUrl, '/');
        $endpoint = ltrim($endpoint, '/');

        return "{$baseUrl}/" . self::API_VERSION . "/{$endpoint}";
    }

    /**
     * @param array<string, mixed>|null $json
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     * @throws ApiException
     * @throws HttpException
     */
    private function request(
        string $method,
        string $path,
        ?array $json = null,
        array $query = []
    ): array {
        $url = $this->buildUrl($path);
        $queryString = $this->buildQueryString($query);
        if ($queryString !== '') {
            $url .= '?' . $queryString;
        }

        $options = [
            RequestOptions::HEADERS => $this->getDefaultHeaders($json !== null),
            RequestOptions::TIMEOUT => $this->timeout,
        ];

        if ($json !== null) {
            $options[RequestOptions::JSON] = $json;
        }

        try {
            $response = $this->httpClient->request($method, $url, $options);

            return $this->handleResponse($response, $url);
        } catch (GuzzleException $e) {
            throw new HttpException(
                "HTTP request failed: {$e->getMessage()}",
                $e->getCode(),
                $e instanceof \Exception ? $e : null
            );
        }
    }

    /**
     * @param array<string, mixed> $params
     */
    private function buildQueryString(array $params): string
    {
        $parts = [];

        foreach ($params as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if (is_array($value)) {
                foreach ($value as $item) {
                    if ($item === null || $item === '') {
                        continue;
                    }
                    $parts[] = rawurlencode((string) $key) . '=' . rawurlencode((string) $item);
                }
                continue;
            }

            $parts[] = rawurlencode((string) $key) . '=' . rawurlencode((string) $value);
        }

        return implode('&', $parts);
    }

    /**
     * Handle the HTTP response and convert to array.
     *
     * @return array<string, mixed>
     * @throws ApiException When the API returns an error
     * @throws HttpException When response parsing fails
     */
    private function handleResponse(ResponseInterface $response, string $url): array
    {
        $statusCode = $response->getStatusCode();
        $body = $response->getBody()->getContents();

        // Handle 404 specifically as it likely means wrong URL
        if ($statusCode === 404) {
            throw new HttpException(
                "API endpoint not found (404). Check your base URL. Requested: {$url}",
                $statusCode
            );
        }

        if ($body === '' && $statusCode >= 200 && $statusCode < 300) {
            return [];
        }

        // Try to decode JSON response
        $data = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            // Log the actual response body for debugging
            $truncatedBody = strlen($body) > 500 ? substr($body, 0, 500) . '...' : $body;
            throw new HttpException(
                "Failed to decode JSON response: " . json_last_error_msg() .
                ". Response body: " . $truncatedBody . ". URL: {$url}",
                $statusCode
            );
        }

        // Handle successful responses
        if ($statusCode >= 200 && $statusCode < 300) {
            return $data;
        }

        // Handle API errors
        $errorMessage = $data['error'] ?? 'Unknown API error';
        throw new ApiException(
            "API request failed to {$url}",
            $statusCode,
            $errorMessage
        );
    }
}
