<?php

namespace App\Support;

class PublicMediaPath
{
    private const NAMESPACES = ['articles', 'submissions', 'events', 'informasi', 'members', 'division-banners', 'content-media'];

    public static function allowed(string $path): bool
    {
        $parts = explode('/', $path);

        return count($parts) > 1
            && in_array($parts[0], self::NAMESPACES, true)
            && ! preg_match('~(?:^|/)(?:\.|/|$)|[\x00-\x1f\x7f:%\\\\]~', $path);
    }

    /** Resolve within the public root, rejecting symbolic links along the way. */
    public static function within(string $root, string $path): ?string
    {
        if (! self::allowed($path) || is_link($root) || ! ($resolvedRoot = realpath($root))) {
            return null;
        }

        $candidate = $resolvedRoot;
        foreach (explode('/', $path) as $segment) {
            $candidate .= DIRECTORY_SEPARATOR.$segment;
            if (str_ends_with($segment, '.') || str_ends_with($segment, ' ') || is_link($candidate)) {
                return null;
            }
        }

        $resolved = realpath($candidate);
        if ($resolved !== false && ! str_starts_with($resolved, $resolvedRoot.DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $resolved === false ? $candidate : $resolved;
    }
}
