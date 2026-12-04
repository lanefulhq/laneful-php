<?php

declare(strict_types=1);

namespace Laneful;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use Laneful\Exceptions\ApiException;
use Laneful\Exceptions\HttpException;
use Laneful\Exceptions\ValidationException;
use Psr\Http\Message\ResponseInterface;

/**
 * Shared HTTP handling for LanefulClient and LanefulOrgClient.
 */
abstract class ApiClient
{
    protected const API_VERSION = 'v1';
    public const VERSION = '2.0.0';
    protected const DEFAULT_TIMEOUT = 30;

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
    protected function request(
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

        // A 404 without an API error body likely means a wrong base URL
        if ($statusCode === 404) {
            $notFound = json_decode($body, true);
            if (self::apiErrorMessage(is_array($notFound) ? $notFound : null) === null) {
                throw new HttpException(
                    "API endpoint not found (404). Check your base URL. Requested: {$url}",
                    $statusCode
                );
            }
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
        $errorMessage = self::apiErrorMessage(is_array($data) ? $data : null) ?? 'Unknown API error';
        throw new ApiException(
            "API request failed to {$url}",
            $statusCode,
            $errorMessage
        );
    }

    /**
     * Read the message of an error body. Most errors are {"error": "..."}; request-validation
     * errors and unknown routes on the organization API are {"message": "..."}; a failed lane
     * creation has both, an error code and a message.
     *
     * @param array<mixed>|null $data
     */
    private static function apiErrorMessage(?array $data): ?string
    {
        if ($data === null) {
            return null;
        }
        $error = is_string($data['error'] ?? null) && $data['error'] !== '' ? $data['error'] : null;
        $message = is_string($data['message'] ?? null) && $data['message'] !== '' ? $data['message'] : null;
        if ($error !== null && $message !== null && $error !== $message) {
            return "{$error}: {$message}";
        }

        return $error ?? $message;
    }
}
