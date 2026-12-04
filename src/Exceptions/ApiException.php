<?php

declare(strict_types=1);

namespace Laneful\Exceptions;

/**
 * Exception thrown when the API returns an error response.
 */
class ApiException extends LanefulException
{
    private int $statusCode;
    private ?string $errorMessage;

    public function __construct(
        string $message,
        int $httpStatusCode = 0,
        ?string $apiError = null,
        ?\Exception $previous = null
    ) {
        $this->statusCode = $httpStatusCode;
        $this->errorMessage = $apiError;
        $fullMessage = $message;
        if ($apiError !== null) {
            $fullMessage .= ": {$apiError}";
        }

        parent::__construct($fullMessage, $httpStatusCode, $previous);
    }

    /**
     * HTTP status code of the response (e.g. 400, 429, 503).
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Error message from the API's response body, if it had one.
     */
    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }
}
