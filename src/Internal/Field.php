<?php

declare(strict_types=1);

namespace WiApi\Internal;

/**
 * Lenient readers for decoded JSON: a field that is missing or has another
 * type reads as null, so a newer server never breaks decoding.
 *
 * @internal
 */
final class Field
{
    /** @param array<mixed> $data */
    public static function string(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;
        return is_string($value) ? $value : null;
    }

    /** @param array<mixed> $data */
    public static function int(array $data, string $key): ?int
    {
        $value = $data[$key] ?? null;
        return is_int($value) ? $value : null;
    }

    /** @param array<mixed> $data */
    public static function float(array $data, string $key): ?float
    {
        $value = $data[$key] ?? null;
        return is_int($value) || is_float($value) ? (float) $value : null;
    }

    /** @param array<mixed> $data */
    public static function bool(array $data, string $key): ?bool
    {
        $value = $data[$key] ?? null;
        return is_bool($value) ? $value : null;
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>|null
     */
    public static function array(array $data, string $key): ?array
    {
        $value = $data[$key] ?? null;
        return is_array($value) ? $value : null;
    }

    /**
     * @param array<mixed> $data
     * @return list<string>|null
     */
    public static function strings(array $data, string $key): ?array
    {
        $value = $data[$key] ?? null;
        if (!is_array($value)) {
            return null;
        }
        return array_values(array_filter($value, 'is_string'));
    }

    /**
     * Each item of an array field built by `$make`; items that are not objects are dropped.
     *
     * @template T
     * @param array<mixed> $data
     * @param callable(array<mixed>): T $make
     * @return list<T>|null
     */
    public static function list(array $data, string $key, callable $make): ?array
    {
        $value = $data[$key] ?? null;
        if (!is_array($value)) {
            return null;
        }
        $items = [];
        foreach ($value as $item) {
            if (is_array($item)) {
                $items[] = $make($item);
            }
        }
        return $items;
    }

    /** Drop the null values of a request body; `false`, `0` and `''` stay. */
    public static function compact(array $body): array
    {
        return array_filter($body, static fn ($value) => $value !== null);
    }
}
