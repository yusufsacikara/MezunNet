
<?php
session_start();

require_once __DIR__ . '/../language.php';
require_once __DIR__ . '/../config/database.php';

// Sadece yöneticiler bu sayfaya girebilir.
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$userName = htmlspecialchars(
    $_SESSION['user_name'] ?? 'Yönetici',
    ENT_QUOTES,
    'UTF-8'
);

try {
    // Kullanıcı sayıları
    $userQuery = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) AS students,
            SUM(CASE WHEN role = 'mentor' THEN 1 ELSE 0 END) AS mentors,
            SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) AS admins
        FROM users
    ");

    $users = $userQuery->fetch();

    // Etkinlik sayısı
    $eventCount = $pdo->query("
        SELECT COUNT(*) FROM events
    ")->fetchColumn();

    // Mentorluk taleplerinin toplam sayısı
    $requestCount = $pdo->query("
        SELECT COUNT(*) FROM mentorship_requests
    ")->fetchColumn();

    // Taleplerin durumlarına göre sayıları
    $statusQuery = $pdo->query("
        SELECT status, COUNT(*) AS total
        FROM mentorship_requests
        GROUP BY status
    ");

    $statusRows = $statusQuery->fetchAll();

    $statusLabels = [];
    $statusValues = [];

    $statusNames = [
        'pending' => 'Bekliyor',
        'accepted' => 'Kabul edildi',
        'rejected' => 'Reddedildi'
    ];

    foreach ($statusRows as $row) {
        $status = $row['status'];

        $statusLabels[] = $statusNames[$status] ?? $status;
        $statusValues[] = (int) $row['total'];
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    exit('İstatistikler yüklenirken bir hata oluştu.');
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Yönetim Paneli | MezunNet</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .admin-container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        .admin-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .admin-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
            border: 1px solid #e5e7eb;
        }

        .admin-card h3 {
            color: #555;
            font-size: 16px;
            margin-bottom: 12px;
        }

        .admin-card .number {
            font-size: 32px;
            font-weight: bold;
            color: #2563eb;
        }

        .chart-container {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
            margin-top: 30px;
            max-width: 650px;
        }

        .admin-links {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .admin-links a {
            display: inline-block;
            padding: 12px 18px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }

        .admin-links a:hover {
            background: #1d4ed8;
        }

        @media (max-width: 600px) {
            .admin-container {
                padding: 12px;
            }

            .admin-card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<main class="admin-container">

    <h1>Yönetim Paneli</h1>

    <p>
        Hoş geldin, <strong><?= $userName ?></strong>!
    </p>

    <p>MezunNet sisteminin genel istatistikleri.</p>

    <section class="admin-cards">

        <div class="admin-card">
            <h3>Toplam Kullanıcı</h3>
            <div class="number">
                <?= (int) $users['total'] ?>
            </div>
        </div>

        <div class="admin-card">
            <h3>Öğrenciler</h3>
            <div class="number">
                <?= (int) $users['students'] ?>
            </div>
        </div>

        <div class="admin-card">
            <h3>Mentorlar</h3>
            <div class="number">
                <?= (int) $users['mentors'] ?>
            </div>
        </div>

        <div class="admin-card">
            <h3>Etkinlikler</h3>
            <div class="number">
                <?= (int) $eventCount ?>
            </div>
        </div>

        <div class="admin-card">
            <h3>Mentorluk Talepleri</h3>
            <div class="number">
                <?= (int) $requestCount ?>
            </div>
        </div>

    </section>

    <section class="chart-container">

        <h2>Mentorluk Talep Raporu</h2>

        <canvas id="requestChart"></canvas>

    </section>

    <nav class="admin-links">

    <a href="etkinlikler">Etkinlikleri Yönet</a>

    <a href="../anasayfa">Ana Sayfa</a>

    <a href="../logout.php">Çıkış Yap</a>

</nav>

</main>

<script>
const labels = <?= json_encode(
    $statusLabels,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

const values = <?= json_encode($statusValues) ?>;

const chartElement = document.getElementById('requestChart');

new Chart(chartElement, {
    type: 'doughnut',

    data: {
        labels: labels,

        datasets: [{
            label: 'Mentorluk Talepleri',
            data: values,
            borderWidth: 2
        }]
    },

    options: {
        responsive: true,

        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>
<script src="../assets/js/script.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
