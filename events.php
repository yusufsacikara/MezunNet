
<?php
session_start();
require_once __DIR__ . '/language.php';

require_once __DIR__ . '/config/database.php';
// Mentor ve admin etkinlik oluşturabilir.
$canCreateEvent = in_array(
    $_SESSION['user_role'] ?? '',
    ['mentor', 'admin'],
    true
);
 if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// HTML çıktılarında güvenli metin göstermek için.
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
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
        throw new RuntimeException('GD eklentisini etkinleştirin.');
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

    $dir = __DIR__ . '/uploads/events';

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

    $file = __DIR__ . '/' . $path;

    if (is_file($file)) {
        unlink($file);
    }
}

$createError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    try {
        if (!is_string($token) ||
            !hash_equals($_SESSION['csrf_token'], $token)) {
            throw new RuntimeException('Güvenlik doğrulaması başarısız. Sayfayı yenileyin.');
        }

        if (!$canCreateEvent || empty($_SESSION['user_id'])) {
            http_response_code(403);
            exit('Bu işlemi yapmaya yetkiniz yok.');
        }

        if (($_POST['action'] ?? '') !== 'create') {
            throw new RuntimeException('Geçersiz işlem.');
        }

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

        $newImage = null;

        if (isset($_FILES['image']) &&
            $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $newImage = eventImage($_FILES['image']);
        }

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

        header('Location: events.php?created=1');
        exit;

    } catch (Throwable $ex) {
        if (isset($newImage) && $newImage !== null) {
            removeEventImage($newImage);
        }

        error_log($ex->getMessage());

        $createError = $ex instanceof RuntimeException
            ? $ex->getMessage()
            : 'Etkinlik kaydedilemedi. Veritabanını kontrol edin.';
    }
}

// Arama alanı.
$search = trim($_GET['q'] ?? '');

try {
    if ($search !== '') {
        $stmt = $pdo->prepare(
            "SELECT e.*, u.name AS creator_name
             FROM events e
             LEFT JOIN users u ON u.id = e.created_by
             WHERE e.title LIKE :title
                OR e.description LIKE :description
                OR e.location LIKE :location
             ORDER BY e.event_date ASC"
        );

        $term = '%' . $search . '%';

        $stmt->execute([
            'title' => $term,
            'description' => $term,
            'location' => $term
        ]);
    } else {
        $stmt = $pdo->query(
            "SELECT e.*, u.name AS creator_name
             FROM events e
             LEFT JOIN users u ON u.id = e.created_by
             ORDER BY e.event_date ASC"
        );
    }

    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    exit('Etkinlikler yüklenemedi. Veritabanı ayarlarını kontrol edin.');
}

// Tarihi Türkçe ve okunaklı biçimde göster.
function formatEventDate(string $date): string
{
    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return $date;
    }

    return date('d.m.Y H:i', $timestamp);
}

$userName = $_SESSION['user_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="assets/css/chat.css?v=2">
    <title>Etkinlikler | Mezunlar Ağı ve Mentorluk Portalı</title>

    <meta name="description"
          content="Mezunlar Ağı ve Mentorluk Portalı etkinliklerini keşfedin. Kariyer buluşmaları, mezun etkinlikleri ve mentorluk organizasyonları.">

    <meta name="robots" content="index, follow">

    <style>
        :root {
            --primary: #2457d6;
            --primary-dark: #183fa6;
            --background: #f4f7fb;
            --surface: #ffffff;
            --text: #172033;
            --muted: #68758a;
            --border: #e2e8f0;
            --radius: 18px;
            --shadow: 0 8px 28px rgba(24, 45, 85, 0.08);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text);
            background: var(--background);
            line-height: 1.6;
        }

        a {
            color: inherit;
        }

        .navbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
        }

        .nav-inner {
            max-width: 1180px;
            margin: auto;
            padding: 16px 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .brand {
            color: var(--primary);
            text-decoration: none;
            font-size: 19px;
            font-weight: 800;
        }
        .logo {
    font-size: 25px;
    font-weight: 800;
    color: var(--navy);
}

a {
    text-decoration: none;
    color: inherit;
}
.logo span, .hero h1 span {
    color: blue;
}

        .nav-links {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            margin:right;
        }

        .nav-links a {
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .nav-links a:hover,
        .nav-links a:focus-visible {
            color: var(--primary);
        }

        .container {
            width: min(1180px, calc(100% - 36px));
            margin: auto;
        }

        .hero {
            padding: 48px 0 28px;
        }

        .eyebrow {
            color: var(--primary);
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 1.5px;
            font-weight: 800;
        }

        h1 {
            margin: 8px 0;
            font-size: clamp(30px, 5vw, 44px);
            line-height: 1.15;
        }

        .intro {
            max-width: 680px;
            color: var(--muted);
            margin: 12px 0 24px;
        }

        .search-form {
            display: flex;
            gap: 10px;
            max-width: 650px;
        }

        .search-form input {
            flex: 1;
            min-width: 0;
            padding: 13px 15px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--surface);
            font-size: 15px;
        }

        .search-form input:focus {
            outline: 3px solid rgba(36, 87, 214, 0.18);
            border-color: var(--primary);
        }

        .button {
            display: inline-block;
            border: 0;
            border-radius: 10px;
            padding: 12px 18px;
            background: var(--primary);
            color: white;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .button:hover {
            background: var(--primary-dark);
        }

        .results-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin: 22px 0 18px;
        }

        .results-heading h2 {
            margin: 0;
            font-size: 23px;
        }

        .count {
            color: var(--muted);
            font-size: 14px;
        }

        .event-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 22px;
            padding-bottom: 55px;
        }

        .event-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
            min-width: 0;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .event-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 34px rgba(24, 45, 85, 0.13);
        }

        .event-image {
            width: 100%;
            height: 205px;
            object-fit: cover;
            background: #e9eef8;
            display: block;
        }

        .image-placeholder {
            height: 205px;
            display: grid;
            place-items: center;
            color: var(--primary);
            background: linear-gradient(135deg, #dce8ff, #eef3ff);
            font-size: 48px;
        }

        .event-content {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
            padding: 20px;
            flex: 1;
        }

        .event-date {
            color: var(--primary);
            font-weight: 800;
            font-size: 13px;
        }

        .event-card h3 {
            margin: 0;
            font-size: 20px;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .event-description {
            color: var(--muted);
            font-size: 14px;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .event-meta {
            width: 100%;
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid var(--border);
            color: var(--muted);
            font-size: 13px;
        }

        .event-meta p {
            margin: 5px 0;
        }

        .empty-state {
            background: var(--surface);
            padding: 36px 20px;
            border-radius: var(--radius);
            text-align: center;
            border: 1px solid var(--border);
            margin-bottom: 55px;
        }

        .empty-state h2 {
            margin-top: 0;
        }

        .footer {
            border-top: 1px solid var(--border);
            background: var(--surface);
            padding: 22px;
            text-align: center;
            color: var(--muted);
            font-size: 13px;
        }

        @media (max-width: 900px) {
            .event-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .nav-inner {
                align-items: flex-start;
            }

            .nav-links {
                gap: 12px;
            }

            .hero {
                padding-top: 32px;
            }

            .search-form {
                flex-direction: column;
            }

            .search-form .button {
                width: 100%;
            }

            .event-grid {
                grid-template-columns: 1fr;
            }

            .event-image,
            .image-placeholder {
                height: 220px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition: none !important;
            }
        }
        /* Etkinlikler sayfası - koyu tema */
body.dark-mode {
    --background: #111827;
    --surface: #1f2937;
    --text: #f9fafb;
    --muted: #cbd5e1;
    --border: #374151;
    --primary: #93c5fd;
    --primary-dark: #60a5fa;
}

body.dark-mode .navbar,
body.dark-mode .event-card,
body.dark-mode .empty-state,
body.dark-mode .footer {
    background: var(--surface);
    color: var(--text);
    border-color: var(--border);
}

body.dark-mode .brand,
body.dark-mode .logo,
body.dark-mode .nav-links a,
body.dark-mode h1,
body.dark-mode h2,
body.dark-mode h3,
body.dark-mode .event-content,
body.dark-mode .event-content p {
    color: var(--text);
}

body.dark-mode .event-meta,
body.dark-mode .muted {
    color: var(--muted);
}

body.dark-mode .theme-toggle {
    background: #374151;
    color: #f9fafb;
    border: 1px solid #4b5563;
    border-radius: 10px;
    padding: 10px 15px;
    cursor: pointer;
}
/* Tema butonu - açık tema */
.nav-inner .theme-toggle,
.nav-links .theme-toggle,
.theme-toggle {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 15px;
    border: 1px solid #dce4f2;
    border-radius: 10px;
    background: #f5f7fc;
    color: #2457d6;
    font-family: Arial, sans-serif;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.25s ease;
}

.theme-toggle:hover {
    background: #e8efff;
    border-color: #2457d6;
}

/* Tema butonu - koyu tema */
body.dark-mode .nav-inner .theme-toggle,
body.dark-mode .nav-links .theme-toggle,
body.dark-mode .theme-toggle {
    background: #374151 !important;
    color: #f9fafb !important;
    border: 1px solid #4b5563 !important;
}

body.dark-mode .theme-toggle:hover {
    background: #4b5563 !important;
}
    </style>
</head>

<body>
<header class="navbar">
    <div class="nav-inner">
    <a class="logo" href="anasayfa">Mezun<span>Net</span></a>

    <nav class="nav-links" aria-label="Ana menü">
    <a href="anasayfa">Ana Sayfa</a>
    <a href="etkinlikler" aria-current="page">Etkinlikler</a>
    <a href="mentorlar">Mentorlar</a>

    <?php if (!empty($_SESSION['user_id'])): ?>
        <a href="profile.php">Profilim</a>
        <a href="logout.php">Çıkış Yap</a>
    <?php else: ?>
        <a href="giris-yap">Giriş Yap</a>
        <a href="kayit-ol">Kayıt Ol</a>
    <?php endif; ?>

    <?= languageSwitcher() ?>
</nav>
</div>
</header>

<main class="container">
    <section class="hero">
        <div class="eyebrow">Birlikte öğren, birlikte geliş</div>
        <h1>Etkinlikleri Keşfet</h1>

        <p class="intro">
            Mezun buluşmalarını, kariyer etkinliklerini ve topluluk organizasyonlarını
            keşfet. Yeni bağlantılar kur ve mezunlar ağının bir parçası ol.
        </p>

        <form class="search-form" action="events.php" method="get" role="search">
            <label for="q" class="visually-hidden"></label>
            <input
                type="search"
                id="q"
                name="q"
                value="<?= e($search) ?>"
                placeholder="Etkinlik, açıklama veya konum ara..."
                aria-label="Etkinliklerde ara"
            >
            <button class="button" type="submit">Etkinlik Ara</button>

            <?php if ($search !== ''): ?>
                <a class="button" href="events.php">Temizle</a>
            <?php endif; ?>
        </form>
    </section>


<?php if ($canCreateEvent): ?>
    <section style="
        max-width:650px;
        margin:0 0 30px;
        padding:20px;
        background:var(--surface);
        border:1px solid var(--border);
        border-radius:14px;
    ">
        <h2 style="margin:0 0 14px; font-size:19px;">
            + Etkinlik Oluştur
        </h2>

        <?php if ($createError !== ''): ?>
            <p style="color:#c62828; font-size:13px;">
                <?= e($createError) ?>
            </p>
        <?php endif; ?>

        <?php if (isset($_GET['created'])): ?>
            <p style="color:green; font-size:13px;">
                Etkinlik başarıyla oluşturuldu!
            </p>
        <?php endif; ?>

        <form method="post" action="events.php"
              enctype="multipart/form-data"
              style="display:grid; gap:10px;">

            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="action" value="create">

            <input type="text" name="title" maxlength="200"
                   placeholder="Etkinlik başlığı" required
                   style="padding:10px; border:1px solid var(--border); border-radius:8px;">

            <textarea name="description" rows="3" maxlength="10000"
                      placeholder="Etkinlik açıklaması" required
                      style="padding:10px; border:1px solid var(--border); border-radius:8px; resize:vertical;"></textarea>

            <input type="text" name="location" maxlength="255"
                   placeholder="Etkinlik konumu"
                   style="padding:10px; border:1px solid var(--border); border-radius:8px;">

            <input type="datetime-local" name="event_date" required
                   style="padding:10px; border:1px solid var(--border); border-radius:8px;">

            <label for="image">Etkinlik görseli (JPG, PNG veya WEBP; en fazla 5 MB)</label>

            <input type="file" id="image" name="image"
                   accept="image/jpeg,image/png,image/webp">

            <button class="button" type="submit"
                    style="justify-self:start;">
                Etkinliği Oluştur
            </button>
        </form>
    </section>
<?php endif; ?>


    <section aria-labelledby="events-heading">
        <div class="results-heading">
            <h2 id="events-heading">
                <?= $search !== '' ? 'Arama Sonuçları' : 'Tüm Etkinlikler' ?>
            </h2>

            <span class="count">
                <?= count($events) ?> etkinlik
            </span>
        </div>

        <?php if (count($events) > 0): ?>
            <div class="event-grid">
                <?php foreach ($events as $event): ?>
                    <article class="event-card">
                        <?php
                        $imagePath = trim((string)($event['image'] ?? ''));
                        $safeImagePath = '';

                        // Sadece bu projedeki etkinlik görseli yolunu kabul et.
                        if (preg_match(
                            '~\Auploads/events/[a-f0-9]{32}\.jpg\z~',
                            $imagePath
                        )) {
                            $safeImagePath = $imagePath;
                        }
                        ?>

                        <?php if ($safeImagePath !== ''): ?>
                            <img
                                class="event-image"
                                src="<?= e($safeImagePath) ?>"
                                alt="<?= e($event['title']) ?> etkinlik görseli"
                                loading="lazy"
                            >
                        <?php else: ?>
                            <div class="image-placeholder" aria-hidden="true">
                                📅
                            </div>
                        <?php endif; ?>
                        <div class="event-content">
                            <div class="event-date">
                                <?= e(formatEventDate((string)$event['event_date'])) ?>
                            </div>

                            <h3><?= e($event['title']) ?></h3>

                            <div class="event-description">
                                <?= e($event['description']) ?>
                            </div>

                            <div class="event-meta">
                               <?php if (!empty($event['location'])): ?>
    <p>
        <strong>Konum:</strong>
        <?= e($event['location']) ?>
    </p>

    <iframe
        title="<?= e($event['title']) ?> etkinlik konumu"
        src="https://maps.google.com/maps?q=<?= rawurlencode($event['location']) ?>&output=embed"
        width="100%"
        height="220"
        style="border:0; border-radius:12px;"
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade">
    </iframe>
<?php endif; ?>

                                <?php if (!empty($event['creator_name'])): ?>
                                    <p>
                                        <strong>Oluşturan:</strong>
                                        <?= e($event['creator_name']) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h2>Henüz etkinlik bulunamadı</h2>

                <p>
                    <?php if ($search !== ''): ?>
                        Aramanla eşleşen etkinlik yok. Farklı bir kelime deneyebilirsin.
                    <?php else: ?>
                        Yeni etkinlikler eklendiğinde burada görüntülenecek.
                    <?php endif; ?>
                </p>

                <?php if ($search !== ''): ?>
                    <a class="button" href="events">Tüm etkinlikleri göster</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
    <div style="text-align:center; margin:30px 0 40px;">
        <a href="admin/etkinlikler"
           class="button"
           style="display:inline-block; padding:13px 28px;">
            ⚙️ Etkinlikleri Yönet
        </a>
    </div>
<?php endif; ?>
</main>

<footer class="footer">
    © <?= date('Y') ?> Mezunlar Ağı ve Mentorluk Portalı
</footer>
<script src="assets/js/script.js"></script>
<?php include __DIR__ . '/includes/chat_widget.php'; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="assets/js/chat.js?v=3"></script>
</body>
</html>
