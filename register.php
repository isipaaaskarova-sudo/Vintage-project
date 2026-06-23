<?php
session_start();
require_once 'database.php';

$errors = [];
$old_input = [];

// Получение данных из формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $city = trim($_POST['city'] ?? '');
    
    $old_input = $_POST;
    
    // Проверка email
    if (empty($email)) {
        $errors[] = "Email обязателен";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Некорректный email";
    }

    // Проверка пароля
    if (empty($password)) {
        $errors[] = "Пароль обязателен";
    } elseif (strlen($password) < 6) {
        $errors[] = "Пароль должен содержать минимум 6 символов";
    }

    // Проверка совпадения паролей
    if ($password !== $confirm_password) {
        $errors[] = "Пароли не совпадают";
    }

    // Проверка на пустые поля
    if (empty($first_name)) {
        $errors[] = "Имя обязательно";
    }

    // Проверка email на уникальность
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id_user FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "Пользователь с таким email уже существует";
        }
    }

    // Если нет ошибок, регистрируем
    if (empty($errors)) {
        // Хеширование пароля
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // В нашей БД поле называется 'password', а не 'password_hash'
        $stmt = $pdo->prepare("INSERT INTO users (email, password, first_name, last_name, city, role) 
                               VALUES (?, ?, ?, ?, ?, 'customer')");
        $stmt->execute([$email, $password_hash, $first_name, $last_name, $city]);

        $_SESSION['success'] = "Регистрация успешна! Войдите в аккаунт.";
        header("Location: login.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация - Lunie</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="form-container">
        <h1 class="form-title">Регистрация</h1>
        <p class="form-subtitle">Создайте новый аккаунт</p>
        
        <?php if (!empty($errors)): ?>
            <div style="color: red; text-align: center; margin-bottom: 1rem;">
                <?php foreach ($errors as $error): ?>
                    <p><?= $error ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="register.php">
            <div class="form-group">
                <label for="first_name">Имя </label>
                <input type="text" id="first_name" name="first_name" 
                       value="<?= htmlspecialchars($old_input['first_name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="last_name">Фамилия</label>
                <input type="text" id="last_name" name="last_name"
                       value="<?= htmlspecialchars($old_input['last_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="email">Email </label>
                <input type="email" id="email" name="email"
                       value="<?= htmlspecialchars($old_input['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="city">Город</label>
                <input type="text" id="city" name="city"
                       value="<?= htmlspecialchars($old_input['city'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="password">Пароль (минимум 6 символов)</label>
                <input type="password" id="password" name="password" required minlength="6">
            </div>
            <div class="form-group">
                <label for="confirm_password">Подтвердите пароль </label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
            </div>
            <button type="submit" class="form-btn">Зарегистрироваться</button>
        </form>
        <div class="form-footer">
            <p>Уже есть аккаунт? <a href="login.php">Войти</a></p>
        </div>
    </div>
</body>
</html>