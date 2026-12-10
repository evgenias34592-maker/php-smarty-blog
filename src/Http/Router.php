<?php

declare(strict_types=1);

namespace App\Http;

final class Router
{
    public function __construct(private readonly Request $request)
    {
    }

    /**
     * @return array{handler: class-string, method: string, params: array<string, string>}|null
     */
    public function match(): ?array
    {
        $path = $this->request->path();
        if (str_contains($path, '?')) {
            $path = strstr($path, '?', true) ?: $path;
        }

        if ($path === '/') {
            return [
                'handler' => \App\Controller\HomeController::class,
                'method' => 'index',
                'params' => [],
            ];
        }

        if (preg_match('#^/category/([a-z0-9\-]+)$#', $path, $m)) {
            return [
                'handler' => \App\Controller\CategoryController::class,
                'method' => 'show',
                'params' => ['slug' => $m[1]],
            ];
        }

        if (preg_match('#^/post/([a-z0-9\-]+)$#', $path, $m)) {
            return [
                'handler' => \App\Controller\PostController::class,
                'method' => 'show',
                'params' => ['slug' => $m[1]],
            ];
        }

        return null;
    }
}