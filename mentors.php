<?php
session_start();
require_once __DIR__ . '/language.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/send_email.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Oturum doğrulanamadı. Sayfayı yenileyip tekrar deneyin.';
    } elseif (($_SESSION['user_role'] ?? '') !== 'student') {
        $error = 'Mentorluk talebini yalnızca öğrenciler gönderebilir.';
    } else {
        $mentorId = filter_var(
            $_POST['mentor_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (!$mentorId || $mentorId === (int) $_SESSION['user_id']) {
            $error = 'Geçersiz mentor seçimi.';
        } elseif ($subject === '' || mb_strlen($subject) > 150 ||
                  $message === '' || mb_strlen($message) > 3000) {
            $error = 'Konu ve mesaj zorunludur. Mesaj en fazla 3000 karakter olabilir.';
        } else {
            $check = $pdo->prepare(
                "SELECT id FROM users
                 WHERE id = ? AND role = 'mentor' AND is_active = 1"
            );
            $check->execute([$mentorId]);

            if (!$check->fetch()) {
                $error = 'Mentor bulunamadı veya hesabı aktif değil.';
            } else {
                $duplicate = $pdo->prepare(
                    "SELECT id FROM mentorship_requests
                     WHERE student_id = ? AND mentor_id = ?
                     AND status = 'pending' LIMIT 1"
                );
                $duplicate->execute([
                    $_SESSION['user_id'],
                    $mentorId
                ]);

                if ($duplicate->fetch()) {
                    $error = 'Bu mentora zaten bekleyen bir talebin var.';
                } else {
                    try {
                        $pdo->beginTransaction();

                        $insert = $pdo->prepare(
                            "INSERT INTO mentorship_requests
                             (student_id, mentor_id, subject, message)
                             VALUES (?, ?, ?, ?)"
                        );
                        $insert->execute([
                            $_SESSION['user_id'],
                            $mentorId,
                            $subject,
                            $message
                        ]);

                        $notify = $pdo->prepare(
                            "INSERT INTO notifications
                             (user_id, title, message)
                             VALUES (?, ?, ?)"
                        );
                        $notify->execute([
                            $mentorId,
                            'Yeni mentorluk talebi',
                            'Yeni bir mentorluk talebin var.'
                        ]);

                        $pdo->commit();

// Mentora e-posta bildirimi gönder
try {
    $mentorEmailStmt = $pdo->prepare(
        "SELECT name, email FROM users WHERE id = ?"
    );
    $mentorEmailStmt->execute([$mentorId]);
    $mentorInfo = $mentorEmailStmt->fetch();

    if ($mentorInfo && !empty($mentorInfo['email'])) {
        $studentNameStmt = $pdo->prepare(
            "SELECT name FROM users WHERE id = ?"
        );
        $studentNameStmt->execute([$_SESSION['user_id']]);
        $studentName = $studentNameStmt->fetchColumn();

        $subjectEmail = 'Yeni Mentorluk Talebin Var';

        $emailMessage = '
            <h2>Merhaba ' .
            htmlspecialchars($mentorInfo['name'], ENT_QUOTES, 'UTF-8') .
            '!</h2>

            <p>' .
            htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') .
            ' sana yeni bir mentorluk talebi gönderdi.</p>

            <p><strong>Konu:</strong> ' .
            htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') .
            '</p>

            <p>MezunNet hesabına giriş yaparak talebi inceleyebilirsin.</p>
        ';

        sendEmail(
            $mentorInfo['email'],
            $subjectEmail,
            $emailMessage
        );
    }
} catch (Throwable $e) {
    error_log('Mentor e-posta bildirimi: ' . $e->getMessage());
}

header('Location: requests.php?sent=1');
exit;
                    } catch (PDOException $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        error_log($e->getMessage());
                        $error = 'Talep gönderilemedi. Tekrar deneyin.';
                    }
                }
            }
        }
    }
}

$search = trim($_GET['q'] ?? '');

$sql = "SELECT u.id, u.name, p.university, p.department,
               p.graduation_year, p.job_title, p.company,
               p.bio, p.profile_image
        FROM users u
        LEFT JOIN profiles p ON p.user_id = u.id
        WHERE u.role = 'mentor' AND u.is_active = 1";

$params = [];

if ($search !== '') {
    $sql .= " AND (
        u.name LIKE ? OR p.university LIKE ?
        OR p.department LIKE ? OR p.job_title LIKE ?
        OR p.company LIKE ?
    )";

    $term = '%' . $search . '%';
    $params = [$term, $term, $term, $term, $term];
}

$sql .= " ORDER BY u.name ASC LIMIT 100";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$mentors = $stmt->fetchAll();

function e($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mentorları Keşfet | MezunNet</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/chat.css?v=2">
    <style>
        .page{max-width:1100px;margin:45px auto;padding:0 22px}
        .search{display:flex;gap:10px;margin:24px 0}
        .search input{flex:1;min-width:0;padding:13px;border:1px solid #ddd;border-radius:8px}
        .mentor-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px}
        .mentor{border:1px solid #e5e9f0;border-radius:14px;padding:22px;overflow-wrap:anywhere}
        .mentor img{width:76px;height:76px;object-fit:cover;border-radius:50%;margin-bottom:12px}
        .mentor h2{font-size:21px;color:#142b4a}
        .muted{color:#718096}
        .mentor form{margin-top:18px}
        .mentor input,.mentor textarea{width:100%;padding:10px;margin:6px 0 12px;border:1px solid #d9e0eb;border-radius:8px}
        .mentor textarea{resize:vertical}
        .notice{padding:12px;background:#edf4ff;border-radius:8px;margin:16px 0}
        .error{background:#fff0f0;color:#a52222}
        @media(max-width:800px){.mentor-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:540px){.mentor-grid{grid-template-columns:1fr}.search{flex-wrap:wrap}}
         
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
    <span class="eyebrow">KARİYERİNİ GELİŞTİR</span>
    <h1>Mentorları keşfet</h1>
    <p class="muted">Deneyimli mezunları bul ve mentorluk talebini gönder.</p>

    <?php if ($error !== ''): ?>
        <div class="notice error"><?= e($error) ?></div>
    <?php endif; ?>

    <form class="search" method="get">
        <input type="search" id="mentorSearch" name="q"
       placeholder="İsim, bölüm, şirket veya uzmanlık ara..."
               value="<?= e($search) ?>">
        <button class="btn" type="submit">Ara</button>
    </form>

    <?php if (!$mentors): ?>
        <div class="notice">
            Henüz eşleşen mentor bulunamadı. Daha sonra tekrar deneyebilirsin.
        </div>
    <?php else: ?>
        <div class="mentor-grid">
            <?php foreach ($mentors as $mentor): ?>
                <article class="mentor" data-search="<?= e(
    $mentor['name'] . ' ' .
    $mentor['university'] . ' ' .
    $mentor['department'] . ' ' .
    $mentor['job_title'] . ' ' .
    $mentor['company']
) ?>">
                    <?php
                    $image = $mentor['profile_image'] ?? '';
                    $validImage = $image !== ''
                        && strpos($image, 'uploads/profiles/') === 0
                        && !str_contains($image, '..');
                    ?>
                    <?php if ($validImage): ?>
                        <img src="<?= e($image) ?>" alt="Profil fotoğrafı">
                    <?php else: ?>
                        <div class="feature-icon" aria-hidden="true">◎</div>
                    <?php endif; ?>

                    <h2><?= e($mentor['name']) ?></h2>

                    <p><strong><?= e($mentor['job_title'] ?: 'Mezun Mentor') ?></strong></p>
                    <p class="muted"><?= e($mentor['company']) ?></p>
                    <p class="muted"><?= e($mentor['university']) ?></p>
                    <p class="muted"><?= e($mentor['department']) ?></p>

                    <?php if (!empty($mentor['bio'])): ?>
                        <p><?= nl2br(e($mentor['bio'])) ?></p>
                    <?php endif; ?>

                    <?php if (($_SESSION['user_role'] ?? '') === 'student'): ?>
                        <form method="post">
                            <input type="hidden" name="csrf_token"
                                   value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="mentor_id"
                                   value="<?= (int) $mentor['id'] ?>">

                            <label>Konu</label>
                            <input name="subject" maxlength="150"
                                   placeholder="Örn. Kariyer tavsiyesi" required>

                            <label>Mesajın</label>
                            <textarea name="message" rows="3" maxlength="3000"
                                      placeholder="Mentordan hangi konuda destek istiyorsun?"
                                      required></textarea>

                            <button class="btn" type="submit">Mentorluk İste</button>
                        </form>
                        
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div style="text-align:center; margin:30px 0 40px;">
    <a href="requests"
       style="display:inline-block; padding:13px 28px;
       background:#2563eb; color:white; border-radius:10px;
       text-decoration:none; font-weight:600;
       box-shadow:0 4px 12px rgba(0,0,0,0.12);">
        📩 Taleplerim
    </a>
</div>
</main>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('mentorSearch');
    const mentorCards = document.querySelectorAll('.mentor');

    if (!searchInput) return;

    searchInput.addEventListener('input', function () {
        const searchText = this.value
            .toLocaleLowerCase('tr-TR')
            .trim();

        mentorCards.forEach(function (card) {
            const content = card.dataset.search
                .toLocaleLowerCase('tr-TR');

            card.style.display = content.includes(searchText)
                ? ''
                : 'none';
        });
    });
});
</script>
<script src="assets/js/script.js"></script>
<?php include __DIR__ . '/includes/chat_widget.php'; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="assets/js/chat.js?v=3"></script>
</body>
</html>
