<?php
/** Shared startup file. Include this before any page sends HTML. */

declare(strict_types=1);

function app_config(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $configFile = dirname(__DIR__) . '/config/config.php';
    if (!is_file($configFile)) {
        throw new RuntimeException(
            'Local configuration is missing. Copy config/config.sample.php to config/config.php and enter your settings.'
        );
    }

    $loadedConfig = require $configFile;
    if (!is_array($loadedConfig)) {
        throw new RuntimeException('The local configuration file must return a PHP array.');
    }

    $config = $loadedConfig;
    return $config;
}

function app_url(string $path = ''): string
{
    $baseUrl = rtrim((string) (app_config()['app_base_url'] ?? ''), '/');
    $path = ltrim($path, '/');

    if ($path === '') {
        return $baseUrl === '' ? '/' : $baseUrl . '/';
    }

    return ($baseUrl === '' ? '' : $baseUrl) . '/' . $path;
}

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/database.php';

start_app_session();
