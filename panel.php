<?php
// Öğrenci ve mentor panellerinin ortak görünümü. Beklenen: $panelTitle, $cards
$lang = $currentLang ?? 'tr';
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="<?= $h($lang) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $h($panelTitle) ?> | MezunNet</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.panel{max-width:980px;margin:0 auto;padding:48px 20px;min-height:70vh}
.panel h1{font-size:clamp(26px,4vw,36px)}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:18px;margin-top:28px}
.card{display:block;padding:26px;border:1px solid #dbe3ef;border-radius:16px;transition:.2s}
.card:hover,.card:focus-visible{border-color:#315fbd;transform:translateY(-3px);box-shadow:0 12px 30px #142b4a18}
.card strong{display:block;font-size:18px;margin-bottom:6px}
.card span{opacity:.75;font-size:14px}
</style>
</head>
<body>
<header class="navbar">
<a href="../index.php" class="logo">Mezun<span>Net</span></a>
<nav><a href="../logout.php"><?= $lang === 'en' ? 'Log Out' : 'Çıkış Yap' ?></a></nav>
</header>
<main class="panel">
<p class="eyebrow"><?= $h($panelTitle) ?></p>
<h1><?= $lang === 'en' ? 'Welcome' : 'Hoş geldin' ?>, <?= $h($_SESSION['user_name'] ?? '') ?></h1>
<div class="cards">
<?php foreach ($cards as [$url, $title, $text]): ?>
<a class="card" href="<?= $h($url) ?>"><strong><?= $h($title) ?></strong><span><?= $h($text) ?></span></a>
<?php endforeach; ?>
</div>
</main>
<script src="../assets/js/script.js"></script>
<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
