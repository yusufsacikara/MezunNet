<?php
session_start();
require_once __DIR__ . '/language.php';
require_once __DIR__ . '/config/database.php';

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$upcomingEvents = [];
$mentorCount = 0;
$eventCount = 0;

try {
    $stmt = $pdo->prepare(
        "SELECT id, title, description, location, event_date, image
         FROM events
         WHERE event_date >= NOW()
         ORDER BY event_date ASC
         LIMIT 3"
    );
    $stmt->execute();
    $upcomingEvents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $eventCount = (int)$pdo->query(
        "SELECT COUNT(*) FROM events"
    )->fetchColumn();

    $mentorCount = (int)$pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'mentor'"
    )->fetchColumn();
} catch (PDOException $exception) {
    error_log($exception->getMessage());
}

$isLoggedIn = !empty($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';
$userRole = $_SESSION['user_role'] ?? '';

$dashboardUrl = 'login.php';

if ($isLoggedIn) {
    if ($userRole === 'admin') {
        $dashboardUrl = 'admin/dashboard.php';
    } elseif ($userRole === 'mentor') {
        $dashboardUrl = 'mentor/dashboard.php';
    } else {
        $dashboardUrl = 'student/dashboard.php';
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mezunlar Ağı ve Mentorluk Portalı</title>

    <meta name="description"
          content="Mezunlarla bağlantı kurun, deneyimlerinizi paylaşın, kariyer mentorları bulun ve mezun etkinliklerini keşfedin.">

    <meta name="theme-color" content="#173b83">
    <link rel="stylesheet" href="assets/css/chat.css?v=2">

    <style>
        :root {
            --primary: #2457d6;
            --dark: #173b83;
            --text: #18243a;
            --muted: #68758a;
            --background: #f5f7fc;
            --white: #fff;
            --border: #e4e9f2;
            --radius: 18px;
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: var(--background);
            color: var(--text);
            line-height: 1.6;
        }

        a {
            color: inherit;
        }

        .container {
            width: min(1120px, calc(100% - 36px));
            margin: auto;
        }

        .navbar {
            background: var(--white);
            border-bottom: 1px solid var(--border);
        }

        .nav-inner {
            min-height: 76px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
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
            flex-wrap: wrap;
            gap: 18px;
        }

        .nav-links a {
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
        }

        .nav-links a:hover,
        .nav-links a:focus-visible {
            color: var(--primary);
        }

        .button {
            display: inline-block;
            padding: 12px 19px;
            background: var(--primary);
            color: white;
            border: 0;
            border-radius: 10px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .button:hover {
            background: var(--dark);
        }

        .button-outline {
            background: transparent;
            border: 1px solid #c9d5ef;
            color: var(--dark);
        }

        .button-outline:hover {
            color: white;
        }

        .hero {
            padding: 76px 0 64px;
            background:
                radial-gradient(ellipse at 85% 20%, #dbe7ff 0, transparent 35%),
                linear-gradient(135deg, #fff 0%, #f0f4ff 100%);
        }

        .hero-grid {
            display: grid;
            grid-template-columns: 1.3fr 0.7fr;
            align-items: center;
            gap: 45px;
        }

        .eyebrow {
            color: var(--primary);
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.7px;
            text-transform: uppercase;
        }

        h1 {
            max-width: 720px;
            margin: 12px 0 18px;
            font-size: clamp(36px, 5.5vw, 60px);
            line-height: 1.1;
            letter-spacing: -1.5px;
        }

        .hero p {
            max-width: 620px;
            color: var(--muted);
            font-size: 17px;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 26px;
        }

        .hero-panel {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 28px;
            box-shadow: 0 20px 55px rgba(30, 60, 120, 0.1);
        }

        .hero-panel h2 {
            margin-top: 0;
            font-size: 21px;
        }

        .panel-item {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            padding: 15px 0;
            border-bottom: 1px solid var(--border);
        }

        .panel-item:last-child {
            border-bottom: 0;
            padding-bottom: 0;
        }

        .panel-icon {
            width: 42px;
            height: 42px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            background: #edf2ff;
            border-radius: 12px;
            font-size: 20px;
        }

        .panel-item strong {
            display: block;
        }

        .panel-item span {
            color: var(--muted);
            font-size: 13px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-top: -22px;
            position: relative;
        }

        .stat {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 22px;
            text-align: center;
        }

        .stat strong {
            display: block;
            color: var(--dark);
            font-size: 30px;
        }

        .stat span {
            color: var(--muted);
            font-size: 13px;
        }

        .section {
            padding: 65px 0;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 18px;
            margin-bottom: 25px;
        }

        .section-heading h2 {
            margin: 5px 0;
            font-size: clamp(25px, 4vw, 34px);
        }

        .section-heading p {
            margin: 0;
            color: var(--muted);
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .feature-card {
            padding: 25px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
        }

        .feature-icon {
            width: 50px;
            height: 50px;
            display: grid;
            place-items: center;
            background: #edf2ff;
            border-radius: 14px;
            font-size: 24px;
        }

        .feature-card h3 {
            margin-bottom: 8px;
        }

        .feature-card p {
            color: var(--muted);
            font-size: 14px;
        }

        .feature-card a {
            color: var(--primary);
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
        }

        .event-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .event-card {
            overflow: hidden;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
        }

        .event-image,
        .event-placeholder {
            width: 100%;
            height: 175px;
            object-fit: cover;
            display: grid;
            place-items: center;
            background: #e8efff;
        }

        .event-placeholder {
            font-size: 42px;
        }

        .event-content {
            padding: 20px;
        }

        .event-date {
            color: var(--primary);
            font-size: 12px;
            font-weight: 800;
        }

        .event-content h3 {
            margin: 8px 0;
            font-size: 19px;
            overflow-wrap: anywhere;
        }

        .event-content p {
            color: var(--muted);
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .empty-message {
            padding: 28px;
            background: white;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--muted);
        }

        .cta {
            margin-bottom: 65px;
            padding: 40px;
            border-radius: 22px;
            background: var(--dark);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 25px;
            flex-wrap: wrap;
            margin-top: 45px;
        }

        .cta h2 {
            margin: 0 0 8px;
            font-size: 28px;
        }

        .cta p {
            margin: 0;
            color: #dbe5ff;
        }

        .cta .button {
            background: white;
            color: var(--dark);
        }

        footer {
            padding: 26px 0;
            background: white;
            border-top: 1px solid var(--border);
            color: var(--muted);
            font-size: 13px;
        }

        .footer-inner {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
        }

        .footer-inner a {
            text-decoration: none;
        }

        @media (max-width: 850px) {
            .hero-grid {
                grid-template-columns: 1fr;
            }

            .hero {
                padding-top: 50px;
            }

            .feature-grid,
            .event-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 580px) {
            .nav-inner {
                padding: 14px 0;
            }

            .nav-links {
                gap: 12px;
            }

            .hero {
                padding: 38px 0 48px;
            }

            .hero-grid {
                gap: 25px;
            }

            .stats {
                grid-template-columns: 1fr;
                margin-top: 18px;
                gap: 10px;
            }

            .stat {
                padding: 14px;
            }

            .feature-grid,
            .event-grid {
                grid-template-columns: 1fr;
            }

            .section {
                padding: 45px 0;
            }

            .section-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .cta {
                padding: 27px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }
        }
        /* Ana sayfa koyu tema */
body.dark-mode {
    --background: #111827;
    --white: #1f2937;
    --text: #e5e7eb;
    --muted: #cbd5e1;
    --border: #374151;
    --dark: #111827;
}

body.dark-mode .navbar,
body.dark-mode footer {
    background: #1f2937;
    border-color: #374151;
    color: #cbd5e1;
}

body.dark-mode .hero {
    background: linear-gradient(135deg, #111827, #1f2937);
    color: #f9fafb;
}

body.dark-mode .hero-panel,
body.dark-mode .stat,
body.dark-mode .feature-card,
body.dark-mode .event-card,
body.dark-mode .empty-message {
    background: #1f2937;
    color: #e5e7eb;
    border-color: #374151;
}

body.dark-mode .hero h1,
body.dark-mode .hero-panel h2,
body.dark-mode .section-heading h2,
body.dark-mode .feature-card h3,
body.dark-mode .event-content h3 {
    color: #f9fafb;
}

body.dark-mode .panel-icon,
body.dark-mode .feature-icon,
body.dark-mode .event-placeholder {
    background: #374151;
}

body.dark-mode .cta {
    background: #0f172a;
}
/* Ana sayfa koyu tema yazı düzeltmeleri */
body.dark-mode .nav-links a,
body.dark-mode .logo,
body.dark-mode .logo span,
body.dark-mode .hero h1,
body.dark-mode .hero h1 span,
body.dark-mode .hero-panel h2,
body.dark-mode .panel-item strong,
body.dark-mode .stat strong,
body.dark-mode .section-heading h2,
body.dark-mode .feature-card h3,
body.dark-mode .event-content h3,
body.dark-mode .cta h2 {
    color: #f9fafb !important;
}

body.dark-mode .hero p,
body.dark-mode .panel-item span,
body.dark-mode .stat span,
body.dark-mode .section-heading p,
body.dark-mode .feature-card p,
body.dark-mode .event-content p,
body.dark-mode footer,
body.dark-mode .footer-inner {
    color: #cbd5e1 !important;
}

body.dark-mode .feature-card a {
    color: #93c5fd !important;
}

body.dark-mode .button-outline {
    color: #e5e7eb;
    border-color: #64748b;
}

body.dark-mode .hero .button-outline {
    background: #374151;
}
/* Ana sayfa tema butonu */
.theme-toggle {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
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

body.dark-mode .theme-toggle {
    background: #374151;
    color: #f9fafb;
    border-color: #4b5563;
    margin: top: 0;
}

body.dark-mode .theme-toggle:hover {
    background: #4b5563;
}
/* Dil seçenekleri - koyu tema */
body.dark-mode .nav-inner a,
body.dark-mode .nav-inner button:not(.theme-toggle),
body.dark-mode .nav-inner select {
    color: #f9fafb !important;
}

body.dark-mode .nav-inner a:not(.button) {
    background-color: transparent;
}

body.dark-mode .nav-inner button:not(.theme-toggle) {
    background: #374151 !important;
    border-color: #64748b !important;
    border-radius: 8px;
}
    </style>
</head>

<body>
<header class="navbar">
    <div class="container nav-inner">
        <a  class="logo" href="index.php">Mezun<span>Net</span></a>

        <nav class="nav-links" aria-label="Ana menü">
            <a href="index">Ana Sayfa</a>
            <a href="events">Etkinlikler</a>

            <?php if ($isLoggedIn): ?>
                <a href="mentors">Mentorlar</a>
                <a href="profile">Profilim</a>
                <a href="logout">Çıkış Yap</a>
            <?php else: ?>
                <a href="login">Giriş Yap</a>
                <a class="button" href="register">Ücretsiz Kayıt Ol</a>
            <?php endif; ?>
            <?= languageSwitcher() ?>
        </nav>
    </div>
</header>

<main>
    <section class="hero">
        <div class="container hero-grid">
            <div>
                <div class="eyebrow">Bağlantı kur · Deneyim paylaş · Geliş</div>

                <?php if ($isLoggedIn): ?>
                    <h1>Hoş geldin, <?= e($userName) ?>!</h1>
                    <p>
                        Mezunlar topluluğuna katıl, etkinlikleri keşfet
                        ve kariyer yolculuğunda yeni bağlantılar kur.
                    </p>
                <?php else: ?>
                    <h1>Mezunlarla geleceğini birlikte şekillendir.</h1>
                    <p>
                        Mezunlarla bağlantı kur, deneyimli mentorlarla tanış,
                        kariyer etkinliklerini takip et ve bilgi paylaşımının
                        gücünden yararlan.
                    </p>
                <?php endif; ?>

                <div class="hero-actions">
                    <?php if ($isLoggedIn): ?>
                        <a class="button" href="<?= e($dashboardUrl) ?>">
                            Kullanıcı Panelim
                        </a>
                        <a class="button button-outline" href="events.php">
                            Etkinlikleri Keşfet
                        </a>
                    <?php else: ?>
                        <a class="button" href="register.php">Hemen Katıl</a>
                        <a class="button button-outline" href="events.php">
                            Etkinlikleri Gör
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <aside class="hero-panel" aria-label="Portal özellikleri">
                <h2>Mezunlar ağında seni neler bekliyor?</h2>

                <div class="panel-item">
                    <div class="panel-icon" aria-hidden="true">🤝</div>
                    <div>
                        <strong>Mentorluk</strong>
                        <span>Deneyimli mezunlardan rehberlik al.</span>
                    </div>
                </div>

                <div class="panel-item">
                    <div class="panel-icon" aria-hidden="true">🎓</div>
                    <div>
                        <strong>Mezun topluluğu</strong>
                        <span>Ortak deneyimler ve yeni bağlantılar keşfet.</span>
                    </div>
                </div>

                <div class="panel-item">
                    <div class="panel-icon" aria-hidden="true">📅</div>
                    <div>
                        <strong>Etkinlikler</strong>
                        <span>Kariyer buluşmalarını ve organizasyonları takip et.</span>
                    </div>
                </div>
            </aside>
        </div>
    </section>

    <section class="container stats" aria-label="Portal istatistikleri">
        <div class="stat">
            <strong><?= number_format($mentorCount, 0, ',', '.') ?></strong>
            <span>Mentor</span>
        </div>

        <div class="stat">
            <strong><?= number_format($eventCount, 0, ',', '.') ?></strong>
            <span>Etkinlik</span>
        </div>

        <div class="stat">
            <strong>7/24</strong>
            <span>Çevrimiçi erişim</span>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-heading">
                <div>
                    <div class="eyebrow">Portalın sundukları</div>
                    <h2>Kariyer yolculuğunu güçlendir</h2>
                    <p>İhtiyacın olan bağlantılara tek yerden ulaş.</p>
                </div>
            </div>

            <div class="feature-grid">
                <article class="feature-card">
                    <div class="feature-icon" aria-hidden="true">🧭</div>
                    <h3>Mentorunu bul</h3>
                    <p>
                        Farklı alanlarda deneyim sahibi mezunları keşfet
                        ve mentorluk talebinde bulun.
                    </p>
                    <a href="<?= $isLoggedIn ? 'mentors.php' : 'login.php' ?>">
                        Mentorları keşfet →
                    </a>
                </article>

                <article class="feature-card">
                    <div class="feature-icon" aria-hidden="true">📆</div>
                    <h3>Etkinliklere katıl</h3>
                    <p>
                        Yaklaşan buluşmaları, kariyer etkinliklerini
                        ve topluluk organizasyonlarını takip et.
                    </p>
                    <a href="events.php">Etkinlikleri görüntüle →</a>
                </article>

                <article class="feature-card">
                    <div class="feature-icon" aria-hidden="true">👤</div>
                    <h3>Profilini oluştur</h3>
                    <p>
                        Eğitimini, becerilerini ve profesyonel deneyimini
                        profilinde paylaş.
                    </p>
                    <a href="<?= $isLoggedIn ? 'profile' : 'register.php' ?>">
                        <?= $isLoggedIn ? 'Profilime git' : 'Üye ol' ?> →
                    </a>
                </article>
            </div>
        </div>
    </section>

    <section class="section" style="background: #edf2fc;">
        <div class="container">
            <div class="section-heading">
                <div>
                    <div class="eyebrow">Takvimini planla</div>
                    <h2>Yaklaşan etkinlikler</h2>
                    <p>Topluluğumuzdaki güncel etkinlikleri keşfet.</p>
                </div>

                <a class="button button-outline" href="events">
                    Tüm etkinlikler
                </a>
            </div>

            <?php if (!empty($upcomingEvents)): ?>
                <div class="event-grid">
                    <?php foreach ($upcomingEvents as $event): ?>
                        <article class="event-card">
                            <?php
                            $imagePath = trim((string)($event['image'] ?? ''));
                            $safeImage = '';

                            if (preg_match(
                                '~\Auploads/events/[a-f0-9]{32}\.jpg\z~',
                                $imagePath
                            )) {
                                $safeImage = $imagePath;
                            }
                            ?>

                            <?php if ($safeImage !== ''): ?>
                                <img
                                    class="event-image"
                                    src="<?= e($safeImage) ?>"
                                    alt="<?= e($event['title']) ?> etkinlik görseli"
                                    loading="lazy"
                                >
                            <?php else: ?>
                                <div class="event-placeholder" aria-hidden="true">
                                    📅
                                </div>
                            <?php endif; ?>

                            <div class="event-content">
                                <div class="event-date">
                                    <?= e(date(
                                        'd.m.Y H:i',
                                        strtotime($event['event_date'])
                                    )) ?>
                                </div>

                                <h3><?= e($event['title']) ?></h3>

                                <p>
                                    <?= e(mb_strimwidth(
                                        (string)$event['description'],
                                        0,
                                        140,
                                        '…',
                                        'UTF-8'
                                    )) ?>
                                </p>

                                <?php if (!empty($event['location'])): ?>
                                    <p>
                                        <strong>Konum:</strong>
                                        <?= e($event['location']) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-message">
                    Şu anda listelenecek yaklaşan etkinlik bulunmuyor.
                    Yeni etkinlikler eklendiğinde burada görünecek.
                    Tüm etkinlikleri <a href="events">bu sayfadan</a>
                    görüntüleyebilirsin.
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="container">
        <div class="cta">
            <div>
                <h2>Mezunlar ağının parçası ol.</h2>
                <p>Yeni bağlantılar kur, deneyimini paylaş ve birlikte geliş.</p>
            </div>

            <a class="button"
               href="<?= $isLoggedIn ? e($dashboardUrl) : 'register' ?>">
                <?= $isLoggedIn ? 'Panelime Git' : 'Hemen Üye Ol' ?>
            </a>
        </div>
    </section>
</main>

<footer>
    <div class="container footer-inner">
        <span>
            © <?= date('Y') ?> Mezunlar Ağı ve Mentorluk Portalı
        </span>

        <span>
            <a href="index">Ana Sayfa</a>
            ·
            <a href="events">Etkinlikler</a>
            ·
            <a href="login">Giriş Yap</a>
        </span>
    </div>
</footer>
<?php include __DIR__ . '/includes/chat_widget.php'; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="assets/js/script.js?v=4"></script>
<script src="assets/js/chat.js?v=3"></script>

</body>
</html>
