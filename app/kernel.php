<?php
define('ROOT', dirname(__DIR__));
define('APP',  ROOT . '/app');
define('PAGES', ROOT . '/public/pages');
define('STORE', ROOT . '/storage');
define('SAMPLES', ROOT . '/storage/samples');

foreach ([STORE, SAMPLES] as $d) { if (!is_dir($d)) mkdir($d, 0755, true); }

function page(string $title, string $body): void {
    $csrf = $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    echo "<!doctype html><html lang='en'><head><meta charset='utf-8'>
    <meta name='viewport' content='width=device-width,initial-scale=1'>
    <title>$title — PDFThread</title>
    <script src='https://cdn.tailwindcss.com'></script>
    <script defer src='https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js'></script>
    <script src='https://code.jquery.com/jquery-3.7.1.min.js'></script>
    <style>[x-cloak]{display:none!important}</style>
    </head><body class='bg-slate-50 text-slate-900 antialiased'>$body</body></html>";
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . ($_SESSION['csrf'] ?? '') . '">';
}

function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403); exit('bad csrf');
    }
}
