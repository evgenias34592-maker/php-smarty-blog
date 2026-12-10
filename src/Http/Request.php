<?php

declare(strict_types=1);

namespace App\Http;

final class Request
{
    public function path(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $queryPos = strpos($uri, '?');
        if ($queryPos !== false) {
            $uri = substr($uri, 0, $queryPos);
        }

        $path = parse_url($uri, PHP_URL_PATH);

        if ($path === false || $path === '') {
            return '/';
        }

        $trimmed = rtrim($path, '/');

        return $trimmed === '' ? '/' : $trimmed;
    }

    public function query(string $key, ?string $default = null): ?string
    {
        $value = $_GET[$key] ?? null;
        if ($value === null) {
            return $default;
        }

        return is_string($value) ? $value : $default;
    }

    public function queryInt(string $key, int $default): int
    {
        $value = $this->query($key);
        if ($value === null || !ctype_digit($value)) {
            return $default;
        }

        return (int) $value;
    }
}