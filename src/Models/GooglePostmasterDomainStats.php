<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Daily Google Postmaster Tools stats for a domain. Rates are percentages (0.05 = 0.05%).
 */
final class GooglePostmasterDomainStats implements JsonSerializable
{
    use ArraySerializable;

    public function __construct(
        public readonly int $workspaceId = 0,
        public readonly string $domain = '',
        public readonly string $date = '',
        public readonly float $spamRate = 0.0,
        public readonly float $deliveryErrorRate = 0.0,
        public readonly float $rejectLowIpReputationRate = 0.0,
        public readonly float $rejectLowDomainReputationRate = 0.0,
        public readonly float $rejectIpInRblsRate = 0.0,
        public readonly float $rejectSpammyContentRate = 0.0,
        public readonly float $rejectBadPtrRecordRate = 0.0,
        public readonly float $rejectBadAttachmentRate = 0.0,
        public readonly float $rejectStampPolicyRate = 0.0,
        public readonly float $rejectOtherRate = 0.0,
        public readonly float $tempFailAnomalousTrafficRate = 0.0,
        public readonly float $tempFailOtherRate = 0.0,
        public readonly float $spfSuccessRate = 0.0,
        public readonly float $dkimSuccessRate = 0.0,
        public readonly float $dmarcSuccessRate = 0.0,
        public readonly float $tlsOutboundRate = 0.0
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            workspaceId: (int) ($data['workspace_id'] ?? 0),
            domain: (string) ($data['domain'] ?? ''),
            date: (string) ($data['date'] ?? ''),
            spamRate: (float) ($data['spam_rate'] ?? 0),
            deliveryErrorRate: (float) ($data['delivery_error_rate'] ?? 0),
            rejectLowIpReputationRate: (float) ($data['reject_low_ip_reputation_rate'] ?? 0),
            rejectLowDomainReputationRate: (float) ($data['reject_low_domain_reputation_rate'] ?? 0),
            rejectIpInRblsRate: (float) ($data['reject_ip_in_rbls_rate'] ?? 0),
            rejectSpammyContentRate: (float) ($data['reject_spammy_content_rate'] ?? 0),
            rejectBadPtrRecordRate: (float) ($data['reject_bad_ptr_record_rate'] ?? 0),
            rejectBadAttachmentRate: (float) ($data['reject_bad_attachment_rate'] ?? 0),
            rejectStampPolicyRate: (float) ($data['reject_stamp_policy_rate'] ?? 0),
            rejectOtherRate: (float) ($data['reject_other_rate'] ?? 0),
            tempFailAnomalousTrafficRate: (float) ($data['temp_fail_anomalous_traffic_rate'] ?? 0),
            tempFailOtherRate: (float) ($data['temp_fail_other_rate'] ?? 0),
            spfSuccessRate: (float) ($data['spf_success_rate'] ?? 0),
            dkimSuccessRate: (float) ($data['dkim_success_rate'] ?? 0),
            dmarcSuccessRate: (float) ($data['dmarc_success_rate'] ?? 0),
            tlsOutboundRate: (float) ($data['tls_outbound_rate'] ?? 0)
        );
    }
}
