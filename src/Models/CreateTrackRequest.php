<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Request body to create a track from existing lanes.
 */
final class CreateTrackRequest implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param string[] $laneIds
     * @param string[] $tags
     */
    public function __construct(
        public readonly string $title,
        public readonly array $laneIds = [],
        public readonly array $tags = [],
        public readonly string $type = 'email'
    ) {
    }
}
