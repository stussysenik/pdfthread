<?php
// Thin extraction bridge → Python microservice. JSON in, JSON out.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

$job = bin2hex(random_bytes(8));
$in  = STORE . "/$job.pdf";
$type = preg_replace('/[^a-z]/', '', $_POST['type'] ?? 'bank');

if (!isset($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
    json_out(['error' => 'no file'], 400);
}
if ($_FILES['file']['size'] > 10 * 1024 * 1024) {
    json_out(['error' => 'file too large (10mb max)'], 400);
}
move_uploaded_file($_FILES['file']['tmp_name'], $in);

$service = getenv('EXTRACT_URL') ?: 'http://localhost:8000';
$ch = curl_init("$service/extract");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 60,
    CURLOPT_HTTPHEADER => ['Accept: application/json'],
    CURLOPT_POSTFIELDS => [
        'file' => new CURLFile($in, 'application/pdf', "$job.pdf"),
        'type' => $type,
    ],
]);
$res = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($code !== 200) {
    json_out(['error' => 'extraction failed', 'detail' => json_decode($res, true) ?: $res], 502);
}
$data = json_decode($res, true);
$data['job'] = $job;
file_put_contents(STORE . "/$job.json", json_encode($data));
@unlink($in);
json_out($data);

function json_out(array $d, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($d); exit;
}
