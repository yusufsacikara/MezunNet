<?php
session_start();
require_once __DIR__ . '/language.php';
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userId = (int) $_SESSION['user_id'];
$error = '';
$success = '';

function e($value): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function saveProfileImage(array $file): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Fotoğraf yüklenemedi.');
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Fotoğraf en fazla 5 MB olabilir.');
    }

    $tmp = $file['tmp_name'];

    if (!is_uploaded_file($tmp)) {
        throw new RuntimeException('Geçersiz dosya.');
    }

    $info = @getimagesize($tmp);
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);

    $allowed = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    if (!$info || !in_array($mime, $allowed, true)) {
        throw new RuntimeException('JPG, PNG veya WEBP fotoğraf yükleyin.');
    }

    if ($info[0] > 6000 || $info[1] > 6000) {
        throw new RuntimeException('Fotoğrafın boyutları çok büyük.');
    }

    if (!function_exists('imagecreatefromstring') ||
        !function_exists('imagejpeg')) {
        throw new RuntimeException('WampServer üzerinde GD eklentisini etkinleştirin.');
    }

    $source = @imagecreatefromstring(file_get_contents($tmp));

    if (!$source) {
        throw new RuntimeException('Fotoğraf işlenemedi.');
    }

    $width = imagesx($source);
    $height = imagesy($source);
    $scale = min(1, 600 / max($width, $height));

    $newWidth = max(1, (int) round($width * $scale));
    $newHeight = max(1, (int) round($height * $scale));

    $target = imagecreatetruecolor($newWidth, $newHeight);

    $white = imagecolorallocate($target, 255, 255, 255);
    imagefill($target, 0, 0, $white);

    imagecopyresampled(
        $target, $source,
        0, 0, 0, 0,
        $newWidth, $newHeight,
        $width, $height
    );

    $directory = __DIR__ . '/uploads/profiles';

    if (!is_dir($directory) &&
        !mkdir($directory, 0755, true) &&
        !is_dir($directory)) {
        imagedestroy($source);
        imagedestroy($target);
        throw new RuntimeException('Fotoğraf klasörü oluşturulamadı.');
    }

    $filename = bin2hex(random_bytes(16)) . '.jpg';
    $destination = $directory . '/' . $filename;

    $saved = imagejpeg($target, $destination, 85);

    imagedestroy($source);
    imagedestroy($target);

    if (!$saved) {
        throw new RuntimeException('Fotoğraf kaydedilemedi.');
    }

    return 'uploads/profiles/' . $filename;
}

function saveCv(array $file): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('CV yüklenemedi.');
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('CV dosyası en fazla 5 MB olabilir.');
    }

    $tmp = $file['tmp_name'];

    if (!is_uploaded_file($tmp)) {
        throw new RuntimeException('Geçersiz dosya.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $handle = fopen($tmp, 'rb');
    $signature = $handle ? fread($handle, 5) : '';
    if ($handle) {
        fclose($handle);
    }

    if ($mime !== 'application/pdf' || $signature !== '%PDF-') {
        throw new RuntimeException('Yalnızca geçerli PDF CV dosyası yükleyin.');
    }

    $directory = __DIR__ . '/uploads/cv';

    if (!is_dir($directory) &&
        !mkdir($directory, 0755, true) &&
        !is_dir($directory)) {
        throw new RuntimeException('CV klasörü oluşturulamadı.');
    }

    $filename = bin2hex(random_bytes(16)) . '.pdf';

    if (!move_uploaded_file($tmp, $directory . '/' . $filename)) {
        throw new RuntimeException('CV kaydedilemedi.');
    }

    return 'uploads/cv/' . $filename;
}

function deleteManagedFile($path, string $folder): void {
    if (!is_string($path) || $path === '') {
        return;
    }

    $prefix = 'uploads/' . $folder . '/';

    if (strpos($path, $prefix) !== 0) {
        return;
    }

    $filename = substr($path, strlen($prefix));

    if ($filename === '' || basename($filename) !== $filename) {
        return;
    }

    $fullPath = __DIR__ . '/' . $prefix . $filename;

    if (is_file($fullPath)) {
        unlink($fullPath);
    }
}

$stmt = $pdo->prepare(
    "SELECT u.name, u.email, u.role, p.university, p.department,
            p.graduation_year, p.job_title, p.company, p.bio,
            p.career_goal, p.city, p.profile_image, p.cv_path
     FROM users u
     LEFT JOIN profiles p ON p.user_id = u.id
     WHERE u.id = ? LIMIT 1"
);
$stmt->execute([$userId]);
$profile = $stmt->fetch();

if (!$profile) {
    http_response_code(404);
    exit('Kullanıcı bulunamadı.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Güvenlik doğrulaması başarısız. Sayfayı yenileyin.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $university = trim($_POST['university'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $year = trim($_POST['graduation_year'] ?? '');
        $jobTitle = trim($_POST['job_title'] ?? '');
        $company = trim($_POST['company'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $careerGoal = trim($_POST['career_goal'] ?? '');

        if ($name === '' || mb_strlen($name) > 100) {
            $error = 'Ad soyad zorunludur ve en fazla 100 karakter olabilir.';
        } elseif (mb_strlen($university) > 150 ||
          mb_strlen($department) > 150 ||
          mb_strlen($jobTitle) > 150 ||
          mb_strlen($company) > 150 ||
          mb_strlen($city) > 100 ||
          mb_strlen($bio) > 5000 ||
          mb_strlen($careerGoal) > 2000) {
            $error = 'Alanlardan biri izin verilen uzunluğu aşıyor.';
        } elseif ($year !== '' &&
            (!ctype_digit($year) ||
             (int) $year < 1901 ||
             (int) $year > (int) date('Y') + 10)) {
            $error = 'Geçerli bir mezuniyet yılı girin.';
        } else {
            $oldImage = $profile['profile_image'];
            $oldCv = $profile['cv_path'];
            $newImage = null;
            $newCv = null;

            try {
                if (isset($_FILES['profile_image']) &&
                    $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $newImage = saveProfileImage($_FILES['profile_image']);
                }

                if (isset($_FILES['cv']) &&
                    $_FILES['cv']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $newCv = saveCv($_FILES['cv']);
                }

                $pdo->beginTransaction();

                $updateUser = $pdo->prepare(
                    'UPDATE users SET name = ? WHERE id = ?'
                );
                $updateUser->execute([$name, $userId]);

                $updateProfile = $pdo->prepare(
                    "INSERT INTO profiles
 (user_id, university, department, graduation_year,
  job_title, company, bio, career_goal, city, profile_image, cv_path)
 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
 ON DUPLICATE KEY UPDATE
  university = VALUES(university),
  department = VALUES(department),
  graduation_year = VALUES(graduation_year),
  job_title = VALUES(job_title),
  company = VALUES(company),
  bio = VALUES(bio),
  career_goal = VALUES(career_goal),
  city = VALUES(city),
  profile_image = VALUES(profile_image),
  cv_path = VALUES(cv_path)"
                );

                $updateProfile->execute([
                    $userId,
                    $university !== '' ? $university : null,
                    $department !== '' ? $department : null,
                    $year !== '' ? (int) $year : null,
                    $jobTitle !== '' ? $jobTitle : null,
                    $company !== '' ? $company : null,
                    $bio !== '' ? $bio : null,
                    $careerGoal !== '' ? $careerGoal : null,
                    $city !== '' ? $city : null,
                    $newImage ?? $oldImage,
                    $newCv ?? $oldCv
                ]);

                $pdo->commit();

                if ($newImage !== null && $oldImage !== $newImage) {
                    deleteManagedFile($oldImage, 'profiles');
                }

                if ($newCv !== null && $oldCv !== $newCv) {
                    deleteManagedFile($oldCv, 'cv');
                }

                $_SESSION['user_name'] = $name;
                $success = trn('success_profile');

                $stmt->execute([$userId]);
                $profile = $stmt->fetch();
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if ($newImage !== null) {
                    deleteManagedFile($newImage, 'profiles');
                }

                if ($newCv !== null) {
                    deleteManagedFile($newCv, 'cv');
                }

                error_log($ex->getMessage());
                $error = $ex instanceof RuntimeException
                    ? $ex->getMessage()
                    : 'Profil kaydedilemedi. Tekrar deneyin.';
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
    <title>Profilim | MezunNet</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/chat.css?v=2">
    <style>
        .profile-page{max-width:760px;margin:40px auto;padding:0 20px}
        .profile-card{border:1px solid #e5e9f0;border-radius:16px;padding:28px}
        .profile-card label{display:block;font-weight:600;margin-top:15px}
        .profile-card input,.profile-card textarea{width:100%;padding:12px;margin-top:6px;border:1px solid #d9e0eb;border-radius:8px}
        .profile-card input[type=file]{padding:9px}
        .profile-card textarea{resize:vertical}
        .profile-photo{width:100px;height:100px;object-fit:cover;border-radius:50%;margin:12px 0}
        .language-switcher{display:inline-flex;gap:8px;align-items:center;margin:0 12px;font-size:14px}
        .language-switcher a{color:inherit;text-decoration:none}
        .language-switcher a:hover{text-decoration:underline}
        .notice{padding:12px;border-radius:8px;margin:15px 0;background:#edf4ff}
        .error{background:#fff0f0;color:#a52222}
    </style>
</head>
<body>
<header class="navbar">
    <a href="anasayfa" class="logo">Mezun<span>Net</span></a>

<nav>
    <a href="anasayfa"><?= e(trn('home')) ?></a>
    <a href="etkinlikler"><?= e(trn('Etkinlikler')) ?></a>
    <a href="mentorlar"><?= e(trn('mentors')) ?></a>
    <a href="profil"><?= e(trn('Profilim'))?></a>
    <a href="logout.php"><?= e(trn('logout')) ?></a>
    <?= languageSwitcher() ?>
</nav>
    
</header>

<main class="profile-page">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:20px; flex-wrap:wrap; margin-bottom:20px;">
    <div>
        <h1><?= e(trn('profile_title')) ?></h1>
        <p><?= e(trn('profile_intro')) ?></p>
    </div>

    <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
        <a href="admin/panel"
           style="padding:12px 22px; background:#2563eb; color:white;
           border-radius:10px; text-decoration:none; font-weight:600;">
            ⚙️ Yönetim Paneli
        </a>
    <?php endif; ?>
</div>
    

    <?php if ($error !== ''): ?>
        <div class="notice error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <div class="notice"><?= e($success) ?></div>
    <?php endif; ?>

    <section class="profile-card">
        <?php if (!empty($profile['profile_image'])): ?>
            <img class="profile-photo"
                 src="<?= e($profile['profile_image']) ?>"
                 alt="Profil fotoğrafım">
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION['csrf_token']) ?>">

            <label for="name"><?= e(trn('name')) ?> *</label>
            <input id="name" name="name" maxlength="100" required
                   value="<?= e($profile['name']) ?>">

            <label for="email"><?= e(trn('email')) ?></label>
            <input id="email" type="email" disabled
                   value="<?= e($profile['email']) ?>">
            <small><?= e(trn('email_note')) ?></small>

            <label for="university"><?= e(trn('university')) ?></label>

<input
    id="university"
    name="university"
    list="university-list"
    maxlength="150"
    placeholder="Üniversitenizi yazın veya listeden seçin..."
    value="<?= e($profile['university']) ?>"
    autocomplete="off"
>

<datalist id="university-list">
    <?php
    $universityFile = __DIR__ . '/api/universities.json';

    if (file_exists($universityFile)) {
        $universityData = json_decode(
            file_get_contents($universityFile),
            true
        );

        if (is_array($universityData)) {
            foreach ($universityData as $universityItem) {
                if (!empty($universityItem['name'])) {
                    echo '<option value="' .
                        e($universityItem['name']) . '">';
                }
            }
        }
    }
    ?>
</datalist>

            <label for="department"><?= e(trn('department')) ?></label>
            <input id="department" name="department" maxlength="150"
                   value="<?= e($profile['department']) ?>">

            <label for="graduation_year"><?= e(trn('graduation_year')) ?></label>
            <input id="graduation_year" name="graduation_year"
                   type="number" min="1901" max="<?= (int) date('Y') + 10 ?>"
                   value="<?= e($profile['graduation_year']) ?>">

            <label for="job_title"><?= e(trn('job_title')) ?></label>
            <input id="job_title" name="job_title" maxlength="150"
                   value="<?= e($profile['job_title']) ?>">

            <label for="company"><?= e(trn('company')) ?></label>
            <input id="company" name="company" maxlength="150"
                   value="<?= e($profile['company']) ?>">

            <label for="city"><?= e(trn('city')) ?></label>
            <input id="city" name="city" maxlength="100"
                   value="<?= e($profile['city']) ?>">

            <label for="bio"><?= e(trn('bio')) ?></label>
            <textarea id="bio" name="bio" rows="5" maxlength="5000"><?= e($profile['bio']) ?></textarea>
            <?php if (($profile['role'] ?? '') === 'student'): ?>
    <label for="career_goal">Kariyer Hedefim</label>
    <textarea
        id="career_goal"
        name="career_goal"
        rows="4"
        maxlength="2000"
        placeholder="Örneğin: Yazılım alanında uzmanlaşmak, yapay zekâ projelerinde çalışmak..."
    ><?= e($profile['career_goal'] ?? '') ?></textarea>
    <small>Hedeflerini yazarak sana uygun mentorların önerilmesine yardımcı olabilirsin.</small>
<?php endif; ?>

            <label for="profile_image"><?= e(trn('photo')) ?></label>
            <input id="profile_image" name="profile_image" type="file"
                   accept="image/jpeg,image/png,image/webp">

            <label for="cv"><?= e(trn('cv')) ?></label>
            <input id="cv" name="cv" type="file"
                   accept="application/pdf">

            <?php if (!empty($profile['cv_path'])): ?>
    <p>
        <a href="download_cv.php?user_id=<?= $userId ?>">
            <?= e(trn('saved_cv')) ?>
        </a>
    </p>
<?php endif; ?>

            <button type="submit" class="btn" style="margin-top:22px">
                <?= e(trn('save_profile')) ?>
            </button>
        </form>
    </section>
</main>
<script src="assets/js/script.js"></script>
<?php include __DIR__ . '/includes/chat_widget.php'; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="assets/js/chat.js?v=3"></script>
</body>
</html>
