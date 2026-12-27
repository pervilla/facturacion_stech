<?php

/**
 * Router para `php artisan serve` (desarrollo local).
 *
 * El router por defecto de Laravel sirve cualquier ruta que exista en public/,
 * incluidas carpetas como public/admin. Eso hace que /admin devuelva 404 en el
 * servidor embebido de PHP. Aquí solo se sirven archivos reales y todo lo demás
 * (incluidas rutas que coinciden con carpetas) pasa por Laravel.
 */
$publicPath = getcwd();

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? ''
);

if ($uri !== '/' && is_file($publicPath.$uri)) {
    return false;
}

require_once $publicPath.'/index.php';
