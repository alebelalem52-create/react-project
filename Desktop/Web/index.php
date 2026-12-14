<?php
declare(strict_types=1);

$requestedPage = $_GET['page'] ?? 'home';
$routes = [
    'home' => 'home.php',
    'about' => 'about.php',
    'projects' => 'projects.php',
    'contact' => 'contact.php',
];

if (is_string($requestedPage) && isset($routes[$requestedPage])) {
    require __DIR__ . '/' . $routes[$requestedPage];
    exit;
}

require __DIR__ . '/not-found.php';
