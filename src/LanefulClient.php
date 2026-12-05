<?php

declare(strict_types=1);

namespace Laneful;

use GuzzleHttp\Client as HttpClient;
use Laneful\Exceptions\ApiException;
use Laneful\Exceptions\HttpException;
use Laneful\Exceptions\ValidationException;
use Laneful\Models\Email;
use Laneful\Models\MailSettings;

/**
 * Client for sending email.
 *
 * Create it with your account's sending host (https://your-endpoint.send.laneful.net) and a
 * send_only or full_access API key. Workspaces, domains, lanes and the other organization
 * resources are on LanefulOrgClient.
 */
final class LanefulClient extends ApiClient
{
    public function __construct(
        string $baseUrl,
        string $authToken,
        ?HttpClient $httpClient = null,
        int $timeout = self::DEFAULT_TIMEOUT
    ) {
        parent::__construct($baseUrl, $authToken, $httpClient, $timeout);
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
}
