<?php

use App\Kernel;

// Serveur web intégré de PHP : laisser le serveur servir les fichiers réels de
// public/ (favicon, uploads…) et router le reste vers Symfony/AssetMapper.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($path !== '/' && is_file(__DIR__.$path)) {
        return false;
    }
}

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
