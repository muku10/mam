<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Long CMS forms are sent as one JSON field, because PHP silently drops form
 * fields beyond max_input_vars (1000 by default). The browser packs them as
 * [["content[items][0][title]", "Class 1"], …] (resources/js/admin/app.js).
 */
final class PackedForm
{
    private const MAX_FIELDS = 20000;

    /** @return array<mixed>|null the "content" input, or null when the packed value is not usable */
    public static function unpack(mixed $packed): ?array
    {
        $pairs = is_string($packed) ? json_decode($packed, true, 4) : null;

        if (! is_array($pairs) || count($pairs) > self::MAX_FIELDS) {
            return null;
        }

        $content = [];

        foreach ($pairs as $pair) {
            if (! is_array($pair) || ! is_string($pair[0] ?? null) || ! is_string($pair[1] ?? null)
                || preg_match('/^content((?:\[[A-Za-z0-9_]{1,64}\]){1,8})$/', $pair[0], $match) !== 1) {
                return null;
            }

            // As Laravel does for ordinary fields: trimmed, and null when empty.
            $value = trim($pair[1]);

            if (! self::put($content, explode('][', trim($match[1], '[]')), $value === '' ? null : $value)) {
                return null;
            }
        }

        return $content;
    }

    /**
     * Rows keep the order they have in the form.
     *
     * @param  array<mixed>  $node
     * @param  list<string>  $segments
     */
    private static function put(array &$node, array $segments, ?string $value): bool
    {
        $segment = array_shift($segments);

        if ($segments === []) {
            $node[$segment] = $value;

            return true;
        }

        if (! array_key_exists((string) $segment, $node)) {
            $node[$segment] = [];
        }

        return is_array($node[$segment]) && self::put($node[$segment], $segments, $value);
    }
}
