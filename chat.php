<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

function chatResponse(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    chatResponse(405, ['error' => 'Geçersiz istek yöntemi.']);
}

$content = file_get_contents('php://input');
$data = json_decode($content, true);

$message = trim($data['message'] ?? '');

if ($message === '') {
    chatResponse(400, ['error' => 'Lütfen bir mesaj yaz.']);
}

if (mb_strlen($message, 'UTF-8') > 1000) {
    chatResponse(400, ['error' => 'Mesajın en fazla 1000 karakter olabilir.']);
}

// Dakikada en fazla 10 mesaj.
$now = time();

$_SESSION['chat_requests'] = array_values(array_filter(
    $_SESSION['chat_requests'] ?? [],
    fn($time) => $now - $time < 60
));

if (count($_SESSION['chat_requests']) >= 10) {
    chatResponse(429, ['error' => 'Çok sık mesaj gönderiyorsun. Biraz bekle.']);
}

$_SESSION['chat_requests'][] = $now;

try {
    require_once __DIR__ . '/config/ai.php';

    $prompt = "Sen MezunNet adlı Mezunlar Ağı ve Mentorluk Portalının yapay zekâ asistanısın.

Görevlerin:
- Kullanıcılara mentor bulma konusunda rehberlik etmek.
- Kariyer planlama konusunda öneriler sunmak.
- MezunNet sitesinin kullanımı hakkında yardımcı olmak.
- Türkçe, samimi, anlaşılır ve kısa cevaplar vermek.

Kurallar:
- Bilmediğin site özelliklerini varmış gibi anlatma.
- Şifre veya API anahtarı isteme.
- Gereksiz kişisel bilgi isteme.

Kullanıcının mesajı:
" . $message;

    $answer = askGemini($prompt);

    chatResponse(200, ['answer' => $answer]);

} catch (Throwable $exception) {
    error_log('CHATBOT GERCEK HATA: ' . $exception->getMessage());
    error_log('CHATBOT HATA DOSYASI: ' . $exception->getFile());
    error_log('CHATBOT HATA SATIRI: ' . $exception->getLine());

    chatResponse(500, [
        'error' => 'Şu anda yanıt oluşturamıyorum. Lütfen biraz sonra tekrar dene.'
    ]);
}