<?php

// Le site public est une vitrine statique (public/index.html, générée par « php artisan vitrine:generer »).
// Seul le back office (/admin, protégé par la connexion) passe encore par Laravel.
$chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($chemin === '/admin' || str_starts_with($chemin, '/admin/')) {
    define('LARAVEL_START', microtime(true));

    if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
        require $maintenance;
    }

    require __DIR__.'/../vendor/autoload.php';

    (require_once __DIR__.'/../bootstrap/app.php')->handleRequest(Illuminate\Http\Request::capture());

    return;
}

if ($chemin !== '/' && $chemin !== '/index.php') {
    header('Location: /', true, 302);

    return;
}

header('Content-Type: text/html; charset=utf-8');
readfile(__DIR__.'/index.html');
