<?php
$job  = preg_replace('/[^a-f0-9]/', '', $_GET['job'] ?? '');
$type = preg_replace('/[^a-z]/', '', $_GET['type'] ?? 'bank');
$fmt  = in_array($_GET['fmt'] ?? '', ['csv', 'xlsx']) ? $_GET['fmt'] : 'csv';
$meta = STORE . "/$job.json";

if (!$job || !file_exists($meta)) { http_response_code(404); exit('not found'); }
$data = json_decode(file_get_contents($meta), true);

if ($type === 'bank') {
    $rows = $data['rows'] ?? [];
    header("Content-Type: text/csv");
    header("Content-Disposition: attachment; filename=\"statement.$fmt\"");
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Date', 'Description', 'Amount', 'Balance']);
    foreach ($rows as $r) fputcsv($out, [$r['date'] ?? '', $r['desc'] ?? '', $r['amount'] ?? '', $r['balance'] ?? '']);
    fclose($out); exit;
}
http_response_code(400); echo 'unknown type';
