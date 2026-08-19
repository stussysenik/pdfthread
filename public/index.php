<?php
// PDFThread — micro-kernel front controller
// Thin loop: upload → extract → preview → download. One file, no framework.
session_start();
require __DIR__ . '/../app/kernel.php';

$route = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$route = rtrim($route, '/') ?: '/';

switch ($route) {
    case '/':        require PAGES . '/home.php'; break;
    case '/convert': require PAGES . '/convert.php'; break;
    case '/api/extract': require APP . '/extract.php'; break;
    case '/api/download': require APP . '/download.php'; break;
    case '/d': require PAGES . '/doc.php'; break;
    default: http_response_code(404); echo '404 — thread not found';
}
