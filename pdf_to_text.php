
<?php
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/vendor/autoload.php';

use Smalot\PdfParser\Parser;

$result = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Güvenlik doğrulaması başarısız.';
    } elseif (
        !isset($_FILES['pdf_file']) ||
        $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK
    ) {
        $error = 'Lütfen geçerli bir PDF dosyası seçin.';
    } elseif ($_FILES['pdf_file']['size'] > 8 * 1024 * 1024) {
        $error = 'PDF dosyası en fazla 8 MB olabilir.';
    } else {
        $tmpFile = $_FILES['pdf_file']['tmp_name'];

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($tmpFile);

        if ($mimeType !== 'application/pdf') {
            $error = 'Yalnızca PDF dosyası yükleyebilirsiniz.';
        } else {
            try {
                $parser = new Parser();
                $pdf = $parser->parseFile($tmpFile);

                $result = trim($pdf->getText());

                if ($result === '') {
                    $error = 'PDF içinde okunabilir metin bulunamadı. Dosya taranmış görüntü olabilir.';
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $error = 'PDF okunurken bir hata oluştu.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PDF Metin Çıkarma | MezunNet</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .pdf-container {
            max-width: 850px;
            margin: 50px auto;
            padding: 25px;
            background: white;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(0,0,0,.08);
        }

        .pdf-container input,
        .pdf-container textarea {
            width: 100%;
            margin: 12px 0;
            padding: 12px;
        }

        .pdf-container textarea {
            min-height: 300px;
            resize: vertical;
        }

        .pdf-container button {
            padding: 12px 20px;
            cursor: pointer;
        }

        .pdf-error {
            color: #a52222;
            background: #fff0f0;
            padding: 12px;
            border-radius: 8px;
        }

        .pdf-success {
            color: #176b38;
            background: #eaf8ef;
            padding: 12px;
            border-radius: 8px;
        }
    </style>
</head>

<body>

<main class="pdf-container">

    <h1>PDF'den Metin Çıkarma</h1>

    <p>
        PDF dosyanı yükleyerek içindeki yazıları
        otomatik olarak metne dönüştürebilirsin.
    </p>

    <?php if ($error !== ''): ?>
        <p class="pdf-error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="pdf_file">PDF dosyanı seç:</label>

        <input
            type="file"
            id="pdf_file"
            name="pdf_file"
            accept=".pdf,application/pdf"
            required
        >

        <button type="submit">Metni Çıkar</button>

    </form>

    <?php if ($result !== ''): ?>

        <div class="pdf-success">
            PDF metni başarıyla çıkarıldı!
        </div>

        <h2>Çıkarılan Metin</h2>

        <textarea id="extractedText" readonly><?= htmlspecialchars(
            $result,
            ENT_QUOTES,
            'UTF-8'
        ) ?></textarea>

        <button type="button" onclick="copyPdfText()">
            Metni Kopyala
        </button>

    <?php endif; ?>

    <p>
        <a href="index.php">Ana Sayfaya Dön</a>
    </p>

</main>

<script>
function copyPdfText() {
    const text = document.getElementById('extractedText');

    navigator.clipboard.writeText(text.value)
        .then(() => alert('Metin kopyalandı!'))
        .catch(() => alert('Kopyalama başarısız oldu.'));
}
</script>

</body>
</html>
