
<?php

$apiKey = require __DIR__ . '/ai_key.php';

if (!is_string($apiKey) || trim($apiKey) === '') {
    throw new RuntimeException('Groq API anahtarı bulunamadı.');
}

function askGemini(string $prompt): string
{
    global $apiKey;

    $url = 'https://api.groq.com/openai/v1/chat/completions';

    $payload = [
        'model' => 'openai/gpt-oss-20b',
        'messages' => [
            [
                'role' => 'system',
                'content' => 'Sen MezunNet adlı Mezunlar Ağı ve Mentorluk Portalının yapay zekâ asistanısın. Türkçe, samimi, anlaşılır ve kısa cevaplar ver. Mentor bulma, kariyer planlama ve siteyi kullanma konularında yardımcı ol. Bilmediğin site özelliklerini varmış gibi anlatma. Şifre veya API anahtarı isteme.'
            ],
            [
                'role' => 'user',
                'content' => $prompt
            ]
        ],
        'temperature' => 0.7,
        'max_tokens' => 1000
    ];

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ],
        CURLOPT_POSTFIELDS => json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE
        ),
        CURLOPT_TIMEOUT => 60
    ]);

    // WampServer sertifika dosyası varsa kullan
    if (is_file('C:/wamp64/cacert.pem')) {
        curl_setopt($ch, CURLOPT_CAINFO, 'C:/wamp64/cacert.pem');
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        error_log('Groq bağlantı hatası: ' . $curlError);
        throw new RuntimeException('Yapay zekâ servisine bağlanılamadı.');
    }

    $result = json_decode($response, true);

    if ($httpCode !== 200) {
        error_log('Groq API hatası: ' . $response);
        throw new RuntimeException('Groq API isteği başarısız oldu.');
    }

    $answer = $result['choices'][0]['message']['content'] ?? '';

    if ($answer === '') {
        throw new RuntimeException('Yapay zekâ boş yanıt verdi.');
    }

    return $answer;
}
