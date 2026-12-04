<?php

declare(strict_types=1);

namespace Laneful\Models;

use stdClass;

/**
 * Request body to create a lane: an IP lane (Laneful assigns the IP) or an SMTP relay lane.
 */
final class CreateLaneRequest
{
    private function __construct(
        public readonly string $title,
        public readonly ?RelayLane $relayLane = null
    ) {
    }

    public static function ip(string $title): self
    {
        return new self($title);
    }

    /**
     * $relay must carry the relay's password.
     */
    public static function relay(string $title, RelayLane $relay): self
    {
        return new self($title, $relay);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        if ($this->relayLane === null) {
            return ['title' => $this->title, 'ip_lane' => new stdClass()];
        }

        return ['title' => $this->title, 'relay_lane' => $this->relayLane->toArray()];
    }
}
