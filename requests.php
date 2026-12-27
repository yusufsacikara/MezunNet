
<?php
session_start();
require_once __DIR__ . '/language.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/send_email.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['user_role'] ?? '';

if (!in_array($role, ['student', 'mentor'], true)) {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

function e($value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $requestId = filter_var(
        $_POST['request_id'] ?? null,
        FILTER_VALIDATE_INT
    );
    $action = $_POST['action'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Oturum doğrulanamadı. Sayfayı yenileyin.';
    } elseif ($role !== 'mentor') {
        $error = 'Talepleri yalnızca ilgili mentor yönetebilir.';
    } elseif (!$requestId ||
        !in_array($action, ['accepted', 'rejected'], true)) {
        $error = 'Geçersiz işlem.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "SELECT id, student_id FROM mentorship_requests
                 WHERE id = ? AND mentor_id = ? AND status = 'pending'
                 FOR UPDATE"
            );
            $stmt->execute([$requestId, $_SESSION['user_id']]);
            $request = $stmt->fetch();

            if (!$request) {
                $pdo->rollBack();
                $error = 'Talep bulunamadı veya daha önce işlenmiş.';
            } else {
                $update = $pdo->prepare(
                    "UPDATE mentorship_requests
                     SET status = ?
                     WHERE id = ? AND mentor_id = ? AND status = 'pending'"
                );
                $update->execute([
                    $action,
                    $requestId,
                    $_SESSION['user_id']
                ]);

                if ($update->rowCount() !== 1) {
                    $pdo->rollBack();
                    $error = 'Talep güncellenemedi. Yenileyip tekrar deneyin.';
                } else {
                    $notify = $pdo->prepare(
                        "INSERT INTO notifications
                         (user_id, title, message)
                         VALUES (?, ?, ?)"
                    );
                    $notify->execute([
                        $request['student_id'],
                        'Mentorluk talebin güncellendi',
                        $action === 'accepted'
                            ? 'Mentorun talebini kabul etti.'
                            : 'Mentorun talebini reddetti.'
                    ]);

                    $pdo->commit();
// Öğrenciye e-posta bildirimi gönder
$studentStmt = $pdo->prepare(
    "SELECT name, email FROM users WHERE id = ?"
);
$studentStmt->execute([$request['student_id']]);
$student = $studentStmt->fetch();

if ($student && !empty($student['email'])) {
    $subject = 'Mentorluk Talebin Güncellendi';

    $statusText = $action === 'accepted'
        ? 'Mentorluk talebin mentorun tarafından kabul edildi.'
        : 'Mentorluk talebin mentorun tarafından reddedildi.';

    $message = '
        <h2>Merhaba ' . htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') . '!</h2>
        <p>' . $statusText . '</p>
        <p>MezunNet ekibini kullandığın için teşekkür ederiz.</p>
    ';

    sendEmail($student['email'], $subject, $message);
}
                    header('Location: requests.php?updated=1');
                    exit;
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $error = 'İşlem sırasında hata oluştu.';
        }
    }
}

if ($role === 'student') {
    $stmt = $pdo->prepare(
        "SELECT r.*, u.name AS mentor_name
         FROM mentorship_requests r
         JOIN users u ON u.id = r.mentor_id
         WHERE r.student_id = ?
         ORDER BY r.created_at DESC"
    );
} else {
    $stmt = $pdo->prepare(
        "SELECT r.*, u.name AS student_name
         FROM mentorship_requests r
         JOIN users u ON u.id = r.student_id
         WHERE r.mentor_id = ?
         ORDER BY r.created_at DESC"
    );
}

$stmt->execute([$_SESSION['user_id']]);
$requests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mentorluk Talepleri | MezunNet</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .page{max-width:900px;margin:45px auto;padding:0 20px}
        .request{border:1px solid #e5e9f0;border-radius:12px;padding:22px;margin:18px 0}
        .status{display:inline-block;background:#edf4ff;padding:5px 10px;border-radius:20px;font-size:13px}
        .actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:15px}
        .actions button{cursor:pointer}
        .notice{padding:12px;background:#edf4ff;border-radius:8px;margin:15px 0}
        .error{background:#fff0f0;color:#a52222}
        .muted{color:#718096}
    </style>
</head>
<body>
<header class="navbar">
    <a href="anasayfa" class="logo">Mezun<span>Net</span></a>

<nav>
    <a href="anasayfa">Ana Sayfa</a>
    <a href="etkinlikler">Etkinlikler</a>
    <a href="mentorlar">Mentorlar</a>
    <a href="profile">Profilim</a>
    <a href="logout" class="login-link">Çıkış Yap</a>
    <?= languageSwitcher() ?>
</nav>
    
</header>

<main class="page">
    <h1><?= $role === 'student' ? 'Gönderdiğim Talepler' : 'Gelen Mentorluk Talepleri' ?></h1>

    <?php if ($error !== ''): ?>
        <div class="notice error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['sent'])): ?>
        <div class="notice">Mentorluk talebin başarıyla gönderildi.</div>
    <?php elseif (isset($_GET['updated'])): ?>
        <div class="notice">Talep durumu güncellendi.</div>
    <?php endif; ?>

    <?php if (!$requests): ?>
        <div class="request">
            <p class="muted">Henüz mentorluk talebi bulunmuyor.</p>
            <?php if ($role === 'student'): ?>
                <a href="mentors.php">Mentorları keşfet →</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php foreach ($requests as $r): ?>
            <article class="request">
                <h2><?= e($r['subject']) ?></h2>
                <p>
                    <?= $role === 'student' ? 'Mentor:' : 'Öğrenci:' ?>
                    <strong><?= e($role === 'student' ? $r['mentor_name'] : $r['student_name']) ?></strong>
                </p>
                <p><?= nl2br(e($r['message'])) ?></p>
                <p class="muted">Tarih: <?= e($r['created_at']) ?></p>
                <p>
                    Durum:
                    <span class="status">
                        <?php
                        $labels = [
                            'pending' => 'Bekliyor',
                            'accepted' => 'Kabul edildi',
                            'rejected' => 'Reddedildi',
                            'completed' => 'Tamamlandı'
                        ];
                        echo e($labels[$r['status']] ?? $r['status']);
                        ?>
                    </span>
                </p>

                <?php if ($role === 'mentor' && $r['status'] === 'pending'): ?>
                    <div class="actions">
                        <?php foreach (['accepted' => 'Kabul Et', 'rejected' => 'Reddet'] as $action => $label): ?>
                            <form method="post">
                                <input type="hidden" name="csrf_token"
                                       value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="request_id"
                                       value="<?= (int) $r['id'] ?>">
                                <input type="hidden" name="action"
                                       value="<?= e($action) ?>">
                                <button class="btn" type="submit"><?= e($label) ?></button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
<script src="assets/js/script.js"></script>

<div class="dashboard-card pdf-tool-card">
    <div class="pdf-icon">📄</div>

    <h3>PDF Metin Çıkarma</h3>

    <p>
        PDF belgelerindeki metinleri saniyeler içinde çıkar.
        Ders ve kariyer belgelerini kolayca incele.
    </p>

    <a href="pdf_to_text.php" class="pdf-tool-button">
        PDF Yükle <span>→</span>
    </a>
</div>

</body>
</html>
