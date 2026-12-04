<?php

declare(strict_types=1);

namespace Laneful\Models;

/**
 * Serializes a model's public properties to the API's snake_case keys, leaving out null values.
 *
 * @internal
 */
trait ArraySerializable
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [];
        foreach (get_object_vars($this) as $name => $value) {
            if ($value === null) {
                continue;
            }
            $key = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $name));
            $data[$key] = self::serializeValue($value);
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    private static function serializeValue(mixed $value): mixed
    {
        if (is_object($value) && method_exists($value, 'toArray')) {
            return $value->toArray();
        }
        if (is_array($value)) {
            return array_map(static fn(mixed $item): mixed => self::serializeValue($item), $value);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function cursor(array $data): ?string
    {
        $cursor = $data['next_cursor'] ?? $data['pagination']['next_cursor'] ?? null;

        return is_string($cursor) && $cursor !== '' ? $cursor : null;
    }
}
