
<?php
session_start();
require_once __DIR__ . '/../language.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

if (($_SESSION['user_role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Bu sayfaya erişim yetkiniz yok.');
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function eventImage(array $file): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Görsel yüklenemedi.');
    }

    if ($file['size'] > 5 * 1024 * 1024 ||
        !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Görsel en fazla 5 MB olabilir.');
    }

    $tmp = $file['tmp_name'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);

    if (!in_array($mime, [
        'image/jpeg', 'image/png', 'image/webp'
    ], true)) {
        throw new RuntimeException('JPG, PNG veya WEBP kullanın.');
    }

    $info = @getimagesize($tmp);

    if (!$info || $info[0] > 6000 || $info[1] > 6000) {
        throw new RuntimeException('Görsel boyutları geçersiz.');
    }

    if (!function_exists('imagecreatefromstring')) {
        throw new RuntimeException('WampServer üzerinde GD eklentisini etkinleştirin.');
    }

    $source = @imagecreatefromstring(file_get_contents($tmp));

    if (!$source) {
        throw new RuntimeException('Görsel işlenemedi.');
    }

    $w = imagesx($source);
    $h = imagesy($source);
    $scale = min(1, 1200 / max($w, $h));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));

    $target = imagecreatetruecolor($nw, $nh);
    $white = imagecolorallocate($target, 255, 255, 255);
    imagefill($target, 0, 0, $white);

    imagecopyresampled(
        $target, $source, 0, 0, 0, 0,
        $nw, $nh, $w, $h
    );

    $dir = __DIR__ . '/../uploads/events';

    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        imagedestroy($source);
        imagedestroy($target);
        throw new RuntimeException('Görsel klasörü oluşturulamadı.');
    }

    $name = bin2hex(random_bytes(16)) . '.jpg';
    $ok = imagejpeg($target, $dir . '/' . $name, 85);

    imagedestroy($source);
    imagedestroy($target);

    if (!$ok) {
        throw new RuntimeException('Görsel kaydedilemedi.');
    }

    return 'uploads/events/' . $name;
}

function removeEventImage($path): void {
    if (!is_string($path) ||
        !preg_match('~\Auploads/events/[a-f0-9]{32}\.jpg\z~', $path)) {
        return;
    }

    $file = __DIR__ . '/../' . $path;

    if (is_file($file)) {
        unlink($file);
    }
}

$error = '';
$success = '';
$editEvent = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Güvenlik doğrulaması başarısız. Sayfayı yenileyin.';
    } else {
        $action = $_POST['action'] ?? '';

        try {
            if ($action === 'delete') {
                $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

                if (!$id) {
                    throw new RuntimeException('Geçersiz etkinlik.');
                }

                $stmt = $pdo->prepare('SELECT image FROM events WHERE id = ?');
                $stmt->execute([$id]);
                $event = $stmt->fetch();

                if (!$event) {
                    throw new RuntimeException('Etkinlik bulunamadı.');
                }

                $stmt = $pdo->prepare('DELETE FROM events WHERE id = ?');
                $stmt->execute([$id]);

                removeEventImage($event['image']);
                $success = 'Etkinlik silindi.';
            } elseif (in_array($action, ['create', 'update'], true)) {
                $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
                $title = trim($_POST['title'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $location = trim($_POST['location'] ?? '');
                $dateInput = trim($_POST['event_date'] ?? '');

                if ($title === '' || mb_strlen($title) > 200 ||
                    $description === '' || mb_strlen($description) > 10000 ||
                    mb_strlen($location) > 255) {
                    throw new RuntimeException('Başlık, açıklama ve konum bilgilerini kontrol edin.');
                }

                $date = DateTime::createFromFormat('Y-m-d\TH:i', $dateInput);
                $dateErrors = DateTime::getLastErrors();

                if (!$date ||
                    ($dateErrors !== false &&
                     ($dateErrors['warning_count'] || $dateErrors['error_count'])) ||
                    $date->format('Y-m-d\TH:i') !== $dateInput) {
                    throw new RuntimeException('Geçerli bir etkinlik tarihi seçin.');
                }

                $oldImage = null;

                if ($action === 'update') {
                    if (!$id) {
                        throw new RuntimeException('Geçersiz etkinlik.');
                    }

                    $stmt = $pdo->prepare('SELECT image FROM events WHERE id = ?');
                    $stmt->execute([$id]);
                    $old = $stmt->fetch();

                    if (!$old) {
                        throw new RuntimeException('Etkinlik bulunamadı.');
                    }

                    $oldImage = $old['image'];
                }

                $newImage = null;

                if (isset($_FILES['image']) &&
                    $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $newImage = eventImage($_FILES['image']);
                }

                if ($action === 'create') {
                    $stmt = $pdo->prepare(
                        'INSERT INTO events
                         (title, description, location, event_date, image, created_by)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );

                    $stmt->execute([
                        $title,
                        $description,
                        $location !== '' ? $location : null,
                        $date->format('Y-m-d H:i:s'),
                        $newImage,
                        $_SESSION['user_id']
                    ]);

                    $success = 'Etkinlik oluşturuldu.';
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE events
                         SET title = ?, description = ?, location = ?,
                             event_date = ?, image = ?
                         WHERE id = ?'
                    );

                    $stmt->execute([
                        $title,
                        $description,
                        $location !== '' ? $location : null,
                        $date->format('Y-m-d H:i:s'),
                        $newImage ?? $oldImage,
                        $id
                    ]);

                    if ($newImage !== null) {
                        removeEventImage($oldImage);
                    }

                    $success = 'Etkinlik güncellendi.';
                }
            } else {
                throw new RuntimeException('Geçersiz işlem.');
            }
        } catch (Throwable $ex) {
            if (isset($newImage) && $newImage !== null &&
                empty($success)) {
                removeEventImage($newImage);
            }

            error_log($ex->getMessage());

            $error = $ex instanceof RuntimeException
                ? $ex->getMessage()
                : 'İşlem tamamlanamadı. Veritabanını kontrol edin.';
        }
    }
}

if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($id) {
        $stmt = $pdo->prepare('SELECT * FROM events WHERE id = ?');
        $stmt->execute([$id]);
        $editEvent = $stmt->fetch() ?: null;
    }
}

$stmt = $pdo->query('SELECT * FROM events ORDER BY event_date DESC');
$events = $stmt->fetchAll();

$title = $editEvent['title'] ?? '';
$description = $editEvent['description'] ?? '';
$location = $editEvent['location'] ?? '';
$dateValue = !empty($editEvent['event_date'])
    ? date('Y-m-d\TH:i', strtotime($editEvent['event_date']))
    : '';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Etkinlik Yönetimi | MezunNet</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.page{max-width:1000px;margin:35px auto;padding:0 18px}
.panel,.event{border:1px solid #e2e8f0;border-radius:12px;padding:22px;margin:18px 0}
label{display:block;font-weight:600;margin-top:14px}
input,textarea{box-sizing:border-box;width:100%;padding:11px;margin-top:6px;border:1px solid #cbd5e1;border-radius:7px}
textarea{resize:vertical}
.event img{width:100%;max-width:300px;max-height:180px;object-fit:cover;border-radius:8px}
.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
.notice{padding:12px;background:#edf4ff;border-radius:8px}
.error{background:#fff0f0;color:#a52222}
</style>
</head>
<body>
<main class="page">
    <p><a href="../index">← Siteye dön</a></p>
    <h1>Etkinlik Yönetimi</h1>
    <p>Etkinlik oluştur, mevcut etkinlikleri düzenle veya sil.</p>

    <?php if ($error): ?>
        <p class="notice error"><?= e($error) ?></p>
    <?php endif; ?>
    <?php if ($success): ?>
        <p class="notice"><?= e($success) ?></p>
    <?php endif; ?>

    <section class="panel">
        <h2><?= $editEvent ? 'Etkinliği düzenle' : 'Yeni etkinlik oluştur' ?></h2>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="<?= $editEvent ? 'update' : 'create' ?>">
            <?php if ($editEvent): ?>
                <input type="hidden" name="id" value="<?= (int) $editEvent['id'] ?>">
            <?php endif; ?>

            <label for="title">Etkinlik başlığı</label>
            <input id="title" name="title" maxlength="200" required value="<?= e($title) ?>">

            <label for="description">Açıklama</label>
            <textarea id="description" name="description" rows="5" maxlength="10000" required><?= e($description) ?></textarea>

            <label for="location">Konum / adres</label>
            <input id="location" name="location" maxlength="255" value="<?= e($location) ?>">

            <label for="event_date">Tarih ve saat</label>
            <input id="event_date" name="event_date" type="datetime-local" required value="<?= e($dateValue) ?>">

            <label for="image">Etkinlik görseli (JPG, PNG veya WEBP; en fazla 5 MB)</label>
            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">

            <?php if (!empty($editEvent['image'])): ?>
                <p>Mevcut görsel:</p>
                <img src="../<?= e($editEvent['image']) ?>" alt="Mevcut etkinlik görseli" style="max-width:180px">
            <?php endif; ?>

            <div class="actions">
                <button class="btn" type="submit"><?= $editEvent ? 'Değişiklikleri kaydet' : 'Etkinlik oluştur' ?></button>
                <?php if ($editEvent): ?>
                    <a href="events">Vazgeç</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <h2>Mevcut etkinlikler (<?= count($events) ?>)</h2>

    <?php if (!$events): ?>
        <p>Henüz etkinlik oluşturulmadı.</p>
    <?php endif; ?>

    <?php foreach ($events as $event): ?>
        <article class="event">
            <?php if (!empty($event['image'])): ?>
                <img src="../<?= e($event['image']) ?>" alt="Etkinlik görseli">
            <?php endif; ?>
            <h3><?= e($event['title']) ?></h3>
            <p><?= nl2br(e($event['description'])) ?></p>
            <p><strong>Tarih:</strong> <?= e($event['event_date']) ?></p>
            <p><strong>Konum:</strong> <?= e($event['location'] ?: 'Belirtilmedi') ?></p>
            <div class="actions">
                <a class="btn" href="events.php?edit=<?= (int) $event['id'] ?>">Düzenle</a>
                <form method="post" onsubmit="return confirm('Bu etkinliği silmek istediğine emin misin?')">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
                    <button class="btn" type="submit">Sil</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</main>
<script src="../assets/js/script.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
