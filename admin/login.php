<?php
require_once __DIR__ . '/config.php';

// Если уже авторизован — в админку
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . adminUrl());
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if ($login === '' || $password === '') {
        $error = 'Введите логин и пароль';
    } else {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare("
                SELECT id, login, password_hash, name, role, is_active 
                FROM users 
                WHERE login = :login 
                LIMIT 1
            ");
            $stmt->execute(['login' => $login]);
            $user = $stmt->fetch();
            
            if ($user && $user['is_active'] && password_verify($password, $user['password_hash'])) {
                // Успешный вход
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_login'] = $user['login'];
                $_SESSION['user_name']  = $user['name'];
                $_SESSION['user_role']  = $user['role'];
                
                // Обновляем время последнего входа
                $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = :id")
                    ->execute(['id' => $user['id']]);
                
                header('Location: ' . adminUrl());
                exit;
            } else {
                $error = 'Неверный логин или пароль';
            }
        } catch (Throwable $e) {
            $error = 'Ошибка сервера. Попробуйте позже.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в админку — Genshin ✧ MyGame</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .login-page {
            background: linear-gradient(135deg, #1d212d 0%, #101321 100%);
        }
        .login-box {
            width: 380px;
        }
        .login-logo a {
            color: #FFD780;
            font-size: 24px;
        }
    </style>
</head>
<body class="hold-transition login-page">
    <div class="login-box">
        <div class="login-logo">
            <a href="#"><b>Genshin</b> ✧ MyGame</a>
        </div>
        <div class="card">
            <div class="card-body login-card-body">
                <p class="login-box-msg">Войдите в систему</p>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="input-group mb-3">
                        <input type="text" name="login" class="form-control" 
                               placeholder="Логин" value="<?= e($_POST['login'] ?? '') ?>" required autofocus>
                        <div class="input-group-append">
                            <div class="input-group-text"><span class="fas fa-user"></span></div>
                        </div>
                    </div>
                    <div class="input-group mb-3">
                        <input type="password" name="password" class="form-control" placeholder="Пароль" required>
                        <div class="input-group-append">
                            <div class="input-group-text"><span class="fas fa-lock"></span></div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-sign-in-alt"></i> Войти
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <div class="text-center text-white-50 small">
            Genshin ✧ MyGame Admin · v1.0
        </div>
    </div>
</body>
</html>