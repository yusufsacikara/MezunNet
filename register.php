
<?php
ini_set('session.use_strict_mode', '1');

$isSecure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isSecure,
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/language.php';
require_once __DIR__ . '/config/database.php';

$error = '';
$name = '';
$email = '';
$role = 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        http_response_code(403);
        exit('Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.');
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'student';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adınızı ve geçerli bir e-posta adresini girin.';
    } elseif (strlen($password) < 8) {
        $error = 'Şifreniz en az 8 karakter olmalıdır.';
    } elseif (!in_array($role, ['student', 'mentor'], true)) {
        $error = 'Geçersiz kullanıcı türü.';
    } else {
        $check = $pdo->prepare(
            'SELECT id FROM users WHERE email = ?'
        );
        $check->execute([$email]);

        if ($check->fetch()) {
            $error = 'Bu e-posta adresi zaten kayıtlı.';
        } else {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    'INSERT INTO users (name, email, password, role)
                     VALUES (?, ?, ?, ?)'
                );

                $stmt->execute([
                    $name,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT),
                    $role
                ]);

                $userId = (int) $pdo->lastInsertId();

                $profile = $pdo->prepare(
                    'INSERT INTO profiles (user_id) VALUES (?)'
                );
                $profile->execute([$userId]);

                $pdo->commit();

                session_regenerate_id(true);

                $_SESSION['user_id'] = $userId;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_role'] = $role;

                $destinations = [
                    'student' => 'student/dashboard.php',
                    'mentor' => 'mentor/dashboard.php'
                ];

                header('Location: ' . $destinations[$role]);
                exit;

            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log($e->getMessage());
                $error = 'Kayıt sırasında bir hata oluştu.';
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
    <title>Kayıt Ol | MezunNet</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/chat.css?v=2">

    <style>
        .login-page {
            min-height: 75vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 45px 18px;
            background: var(--light, #f5f7fb);
        }

        .login-card {
            width: 100%;
            max-width: 440px;
            padding: 38px;
            background: white;
            border: 1px solid #e7ebf2;
            border-radius: 18px;
            box-shadow: 0 12px 35px rgba(20,43,74,.08);
        }

        .login-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 28px;
        }

        .login-card .logo {
            font-size: 27px;
        }

        .login-card h1 {
            color: var(--navy, #142b4a);
            font-size: 27px;
            margin-bottom: 7px;
        }

        .login-description {
            color: var(--muted, #718096);
            margin-bottom: 25px;
        }

        .login-card label {
            display: block;
            font-weight: 600;
            margin: 17px 0 7px;
        }

        .login-card input,
        .login-card select {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #d9e0eb;
            border-radius: 9px;
            font-size: 15px;
            outline: none;
            background: white;
            color: #26364b;
        }

        .login-card input:focus,
        .login-card select:focus {
            border-color: var(--blue, #315fbd);
            box-shadow: 0 0 0 3px rgba(49,95,189,.12);
        }

        .login-card .btn {
            width: 100%;
            margin-top: 25px;
            cursor: pointer;
            font-size: 15px;
        }

        .login-error {
            background: #fff0f0;
            color: #a52222;
            border: 1px solid #ffd4d4;
            padding: 12px 14px;
            border-radius: 9px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .login-register {
            text-align: center;
            margin-top: 23px;
            font-size: 14px;
        }

        .login-register a {
            color: var(--blue, #315fbd);
            font-weight: 700;
        }

        /* Tek Göster / Gizle düğmesi */
        .password-toggle {
            display: inline-block;
            width: auto !important;
            margin: 6px 0 0 !important;
            padding: 5px 11px;
            border: 1px solid #315fbd;
            border-radius: 7px;
            background: #eef3ff;
            color: #315fbd;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .password-toggle:hover {
            background: #315fbd;
            color: #fff;
        }

        body.dark-mode .login-card {
            background: #1f2937;
            border-color: #374151;
        }

        body.dark-mode .login-card h1,
        body.dark-mode .login-card label {
            color: #f3f4f6;
        }

        body.dark-mode .login-description,
        body.dark-mode .login-register {
            color: #d1d5db;
        }

        body.dark-mode .login-card input,
        body.dark-mode .login-card select {
            background: #374151;
            color: white;
            border-color: #4b5563;
        }

        body.dark-mode .password-toggle {
            background: #263b5c;
            color: #c7d8ff;
            border-color: #547fc7;
        }

        body.dark-mode .password-toggle:hover {
            background: #315fbd;
            color: #fff;
        }

        @media(max-width:480px) {
            .login-card {
                padding: 25px 20px;
            }

            .login-card h1 {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

<div class="login-page">
    <div class="login-card">

        <div class="login-top">
            <a href="anasayfa" class="logo">Mezun<span>Net</span></a>
            <?= languageSwitcher() ?>
        </div>

        <h1>Kayıt oluştur</h1>
        <p class="login-description">
            MezunNet topluluğuna katıl ve hesabını oluştur.
        </p>

        <?php if ($error !== ''): ?>
            <div class="login-error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <label for="name">Ad Soyad</label>
            <input
                id="name"
                name="name"
                type="text"
                required
                maxlength="100"
                autocomplete="name"
                placeholder="Adınız ve soyadınız"
                value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
            >

            <label for="email">E-posta adresi</label>
            <input
                id="email"
                name="email"
                type="email"
                required
                maxlength="150"
                autocomplete="email"
                placeholder="ornek@email.com"
                value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
            >

            <label for="password">Şifre (en az 8 karakter)</label>
            <input
                id="password"
                name="password"
                type="password"
                required
                minlength="8"
                autocomplete="new-password"
                placeholder="Şifrenizi oluşturun"
            >

           

            <label for="role">Hesap türü</label>
            <select id="role" name="role">
                <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>
                    Öğrenci
                </option>
                <option value="mentor" <?= $role === 'mentor' ? 'selected' : '' ?>>
                    Mezun / Mentor
                </option>
            </select>

            <button class="btn" type="submit">Kayıt Ol</button>
        </form>

        <p class="login-register">
            Zaten hesabın var mı?
            <a href="login">Giriş yap</a>
        </p>

    </div>
</div>



<script src="assets/js/script.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php include __DIR__ . '/includes/chat_widget.php'; ?>

<script src="assets/js/chat.js?v=3"></script>

</body>
</html>
