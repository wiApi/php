<?php

declare(strict_types=1);

namespace WiApi\Internal;

use WiApi\Exception\WiException;

/**
 * @internal
 */
final class EventData
{
    /**
     * The `data` object of a parsed webhook event, checked against the expected event name(s).
     *
     * @param array<string, mixed> $event
     * @param string|list<string> $names
     * @return array<mixed>
     * @throws WiException when the event has another name or `data` is not an object
     */
    public static function of(array $event, string|array $names): array
    {
        $names = (array) $names;
        $data = $event['data'] ?? null;
        if (!is_string($event['event'] ?? null) || !in_array($event['event'], $names, true) || !is_array($data)) {
            throw new WiException('Not a ' . implode(' or ', $names) . ' event');
        }
        return $data;
    }
}
