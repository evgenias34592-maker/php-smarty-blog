<?php

declare(strict_types=1);

namespace App;

use App\Database\Connection;
use Dotenv\Dotenv;
use Smarty;

final class Bootstrap
{
    private static ?array $appConfig = null;

    public static function init(string $basePath): void
    {
        if (is_file($basePath . '/.env')) {
            Dotenv::createImmutable($basePath)->safeLoad();
        }

        self::$appConfig = require $basePath . '/config/app.php';
        date_default_timezone_set(self::$appConfig['timezone']);
    }

    public static function appConfig(): array
    {
        return self::$appConfig ?? require dirname(__DIR__) . '/config/app.php';
    }

    public static function basePath(): string
    {
        return dirname(__DIR__);
    }

    public static function pdo(): \PDO
    {
        return Connection::get();
    }

    public static function smarty(): Smarty
    {
        static $smarty = null;
        if ($smarty !== null) {
            return $smarty;
        }

        $basePath = self::basePath();
        $smarty = new Smarty();
        $smarty->setTemplateDir($basePath . '/templates');
        $smarty->setCompileDir($basePath . '/storage/cache/smarty_compile');
        $smarty->setCacheDir($basePath . '/storage/cache/smarty_cache');
        $smarty->caching = Smarty::CACHING_OFF;
        $smarty->escape_html = true;

        return $smarty;
    }
}