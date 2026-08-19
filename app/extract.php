<?php
// Thin extraction bridge.
// If EXTRACT_URL is reachable → use the Python microservice (pro tier).
// Otherwise → pure-PHP fallback so the loop runs on one free service.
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

$service = rtrim(getenv('EXTRACT_URL') ?: '', '/');
$rows = null;

if ($service && extract_via_service($service, $in, $type, $meta)) {
    // $rows + $meta set by reference
} else {
    $rows = extract_via_php($in, $type, $meta);
}

@unlink($in);
if ($rows === null) {
    json_out(['error' => 'extraction failed — could not read this PDF'], 422);
}

$data = ['rows' => $rows, 'meta' => $meta, 'job' => $job];
file_put_contents(STORE . "/$job.json", json_encode($data));
json_out($data);

// --- bridge to Python microservice -------------------------------------------
function extract_via_service(string $base, string $file, string $type, &$meta): bool {
    $ch = curl_init("$base/extract");
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_POSTFIELDS => [
            'file' => new CURLFile($file, 'application/pdf', basename($file)),
            'type' => $type,
        ],
    ]);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code !== 200) return false;
    $d = json_decode($res, true) ?: [];
    $meta = $d['meta'] ?? [];
    return isset($d['rows']);
}

// --- pure-PHP fallback (no external service needed) ---------------------------
function extract_via_php(string $file, string $type, &$meta): ?array {
    $text = pdf_to_text($file);
    if ($text === null) return null;
    $meta = ['pages' => 1, 'engine' => 'php-fallback', 'mode' => $type];
    return match ($type) {
        'invoice' => parse_invoice($text, $meta),
        default    => parse_bank($text, $meta),   // bank + contract share row parsing
    };
}

function pdf_to_text(string $file): ?string {
    // 1) pdftotext (poppler) — best free path if installed.
    $out = shell_exec('pdftotext ' . escapeshellarg($file) . ' - 2>/dev/null');
    if ($out && strlen(trim($out)) > 20) return $out;

    // 2) Parse the PDF cross-reference table and decompress flate streams.
    $raw = file_get_contents($file);
    if (!$raw || !str_starts_with($raw, '%PDF')) return null;
    $text = '';
    if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $m)) {
        foreach ($m[1] as $s) {
            $d = @gzuncompress($s) ?: @gzinflate($s);
            if ($d) $text .= $d;
        }
    }
    // Pull text from BT…ET blocks with Tj/TJ operators.
    if (preg_match_all('/\((?:[^()\\\\]|\\\\.)*\)\s*Tj|\[(.*?)\]\s*TJ/', $text, $tm)) {
        $out = '';
        foreach ($tm[0] as $t) {
            $t = preg_replace('/^\[|\]\s*TJ$/', '', $t);
            $t = preg_replace('/\((.*)\)\s*Tj/', '$1', $t);
            $out .= stripslashes($t) . ' ';
        }
        return $out;
    }
    return $text ?: null;
}

function parse_bank(string $text, array &$meta): array {
    // PDF text is positioned, not newline-delimited — anchor on dates, then
    // pull the description chunk and the nearest amounts from a window around each.
    $rows = [];
    $clean = preg_replace('/[ \t]+/', ' ', $text);
    // Split into candidate blocks at each MM/DD/YYYY (or YYYY-MM-DD) date.
    $blocks = preg_split('/(?=\d{2}[\/\-]\d{2}[\/\-]\d{2,4}|\d{4}[\/\-]\d{2}[\/\-]\d{2})/', $clean);
    foreach ($blocks as $block) {
        $date = [];
        if (!preg_match('/(\d{2}[\/\-]\d{2}[\/\-]\d{2,4}|\d{4}[\/\-]\d{2}[\/\-]\d{2})/', $block, $date)) continue;
        $amt = [];
        preg_match_all('/-?[\d,]+\.\d{2}/', $block, $amt);
        if (!$amt[0]) continue;
        // Strip all amounts + the date to leave the description.
        $desc = $block;
        foreach ($amt[0] as $a) $desc = str_replace($a, '', $desc);
        $desc = trim(str_replace($date[1], '', $desc));
        $desc = trim(preg_replace('/[^A-Za-z0-9 &.\-]/', ' ', $desc));
        $desc = preg_replace('/\s+/', ' ', $desc);
        if ($desc === '' || strlen($desc) < 3) continue;
        $vals = array_map(fn($a) => (float) str_replace(',', '', $a), $amt[0]);
        // Banks disagree on column order. Emit both numbers by position:
        //   amount  = first numeric value on the line (nearest the description)
        //   balance = last  numeric value on the line (the running total)
        // This is correct for the majority of US/UK statements; the CSV header
        // makes the mapping explicit so the user can relabel if their bank differs.
        $rows[] = [
            'date'    => $date[1],
            'desc'    => mb_substr($desc, 0, 120),
            'amount'  => $vals[0],
            'balance' => count($vals) > 1 ? end($vals) : 0,
        ];
    }
    $meta['pages'] = count($rows);
    return $rows;
}

function parse_invoice(string $text, array &$meta): array {
    $total = $tax = $date = $vendor = '';
    if (preg_match('/(?:total|amount\s*due|balance\s*due)[^\d\-]*(-?[\d,]+\.\d{2})/i', $text, $m))
        $total = (float) str_replace(',', '', $m[1]);
    if (preg_match('/(?:tax|vat|gst)[^\d\-]*(-?[\d,]+\.\d{2})/i', $text, $m))
        $tax = (float) str_replace(',', '', $m[1]);
    if (preg_match('/\d{2}[\/\-]\d{2}[\/\-]\d{2,4}|\d{4}[\/\-]\d{2}[\/\-]\d{2}/', $text, $m))
        $date = $m[0];
    $lines = array_values(array_filter(array_map('trim', explode("\n", $text))));
    $vendor = $lines[0] ?? '';
    $meta['pages'] = 1;
    return [[
        'date'    => $date,
        'desc'    => "Invoice from $vendor",
        'amount'  => $total,
        'balance' => $tax,
    ]];
}

function json_out(array $d, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($d); exit;
}
