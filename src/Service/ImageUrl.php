<?php

declare(strict_types=1);

namespace App\Service;

use App\Bootstrap;

final class ImageUrl
{
    public static function isAllowed(?string $url): bool
    {
        if ($url === null || $url === '') {
            return false;
        }

        if (str_starts_with($url, '/uploads/')) {
            return (bool) preg_match('#^/uploads/[a-zA-Z0-9._-]+\\.(jpe?g|png|webp)$#', $url);
        }

        $parsed = parse_url($url);
        if (!is_array($parsed) || ($parsed['scheme'] ?? '') !== 'https') {
            return false;
        }

        $host = $parsed['host'] ?? '';
        $allowed = Bootstrap::appConfig()['allowed_image_hosts'] ?? [];

        return in_array($host, $allowed, true);
    }

    public static function forTemplate(?string $url): ?string
    {
        return self::isAllowed($url) ? $url : null;
    }
}