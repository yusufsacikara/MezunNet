<?php
header('Content-Type: application/json; charset=utf-8');

$file = __DIR__ . '/universities.json';

if (!file_exists($file)) {
    http_response_code(404);
    echo json_encode([
        'error' => 'Üniversite veri dosyası bulunamadı.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$data = file_get_contents($file);

$universities = json_decode($data, true);

if (!is_array($universities)) {
    http_response_code(500);
    echo json_encode([
        'error' => 'JSON dosyası okunamadı.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(
    $universities,
    JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
);