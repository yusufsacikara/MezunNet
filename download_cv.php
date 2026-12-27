
<?php
session_start();

require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit('Giriş yapmanız gerekiyor.');
}

$currentUserId = (int) $_SESSION['user_id'];
$userRole = $_SESSION['user_role'] ?? '';

$targetUserId = filter_input(
    INPUT_GET,
    'user_id',
    FILTER_VALIDATE_INT
);

if (!$targetUserId || $targetUserId < 1) {
    http_response_code(400);
    exit('Geçersiz kullanıcı.');
}

// CV sahibi ve admin doğrudan erişebilir.
$authorized = (
    $currentUserId === $targetUserId ||
    $userRole === 'admin'
);

// Mentor, yalnızca kabul edilmiş talebi olan öğrencinin CV'sini indirebilir.
if (!$authorized && $userRole === 'mentor') {
    $accessCheck = $pdo->prepare(
        "SELECT id
         FROM mentorship_requests
         WHERE student_id = ?
           AND mentor_id = ?
           AND status = 'accepted'
         LIMIT 1"
    );

    $accessCheck->execute([
        $targetUserId,
        $currentUserId
    ]);

    $authorized = (bool) $accessCheck->fetchColumn();
}

if (!$authorized) {
    http_response_code(403);
    exit('Bu CV dosyasını indirme yetkiniz yok.');
}

// CV yolunu veritabanından al.
$stmt = $pdo->prepare(
    'SELECT cv_path FROM profiles WHERE user_id = ? LIMIT 1'
);
$stmt->execute([$targetUserId]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile || empty($profile['cv_path'])) {
    http_response_code(404);
    exit('CV dosyası bulunamadı.');
}

$prefix = 'uploads/cv/';

if (strpos($profile['cv_path'], $prefix) !== 0) {
    http_response_code(400);
    exit('Geçersiz dosya yolu.');
}

$filename = substr($profile['cv_path'], strlen($prefix));

if (
    $filename === '' ||
    basename($filename) !== $filename ||
    strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'pdf'
) {
    http_response_code(400);
    exit('Geçersiz dosya adı.');
}

$filePath = __DIR__ . '/' . $prefix . $filename;
$realFilePath = realpath($filePath);
$realCvDirectory = realpath(__DIR__ . '/uploads/cv');

if (
    $realFilePath === false ||
    $realCvDirectory === false ||
    !is_file($realFilePath) ||
    strpos(
        $realFilePath,
        $realCvDirectory . DIRECTORY_SEPARATOR
    ) !== 0
) {
    http_response_code(404);
    exit('CV dosyası bulunamadı.');
}

header('Content-Type: application/pdf');
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: attachment; filename="CV.pdf"');
header('Content-Length: ' . filesize($realFilePath));

readfile($realFilePath);
exit;
