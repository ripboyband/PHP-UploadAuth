<?php
declare(strict_types=1);

require_once __DIR__ . '/app/config.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) ? $path : '/';

/**
 * If app is under /img, incoming paths look like:
 *   /img
 *   /img/
 *   /img/admin
 * We strip BASE_PATH so routing becomes:
 *   /
 *   /admin
 */
if (BASE_PATH !== '') {
  if ($path === BASE_PATH) {
    $path = '/';
  } elseif (strpos($path, BASE_PATH . '/') === 0) {
    $path = substr($path, strlen(BASE_PATH));
  }
}

// normalize trailing slash
$route = rtrim($path, '/');
if ($route === '') $route = '/';

switch ($route) {
  case '/':
    require __DIR__ . '/app/pages/home.php';
    break;

  case '/admin':
    require __DIR__ . '/app/pages/admin.php';
    break;

  case '/logout':
    require __DIR__ . '/app/pages/logout.php';
    break;

  case '/upload':
    require __DIR__ . '/app/api/upload.php';
    break;

  case '/delete':
    require __DIR__ . '/app/api/delete.php';
    break;

  default:
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "404 Not Found: " . $route;
    break;
}