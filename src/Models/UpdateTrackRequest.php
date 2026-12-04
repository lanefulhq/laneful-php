<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Changes to a track; null fields are left unchanged. $tags replaces all tags ([] removes them).
 */
final class UpdateTrackRequest implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param string[]|null $addLaneIds
     * @param string[]|null $removeLaneIds
     * @param string[]|null $tags
     */
    public function __construct(
        public readonly ?string $title = null,
        public readonly ?array $addLaneIds = null,
        public readonly ?array $removeLaneIds = null,
        public readonly ?array $tags = null
    ) {
    }
}
