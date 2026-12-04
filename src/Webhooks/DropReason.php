<?php

declare(strict_types=1);

namespace Laneful\Webhooks;

/**
 * Reasons Laneful gives in the "reason" field of drop events. Other strings may be added later,
 * so handle unknown values.
 */
final class DropReason
{
    public const SUPPRESSED = 'suppressed';
    public const INVALID_X_LANEFUL_API_HEADER = 'invalid X-Laneful-API header';
    public const SMTP_LOOP = 'SMTP loop';
    public const UNKNOWN = 'unknown';

    private function __construct()
    {
    }
}
