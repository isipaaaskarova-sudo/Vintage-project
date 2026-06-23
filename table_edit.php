<?php
session_start();
require '../database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$table = $_GET['table'] ?? '';
$action = $_GET['action'] ?? '';
$allowed_tables = ['categories', 'brands', 'products', 'users', 'orders', 'order_items', 'favorites'];

if (!in_array($table, $allowed_tables)) {
    header("Location: dashboard.php");
    exit;
}

// Получение структуры таблицы
$stmt = $pdo->query("DESCRIBE `$table`");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Поиск первичного ключа
$pk_column = null;
foreach ($columns as $col) {
    if ($col['Key'] === 'PRI') {
        $pk_column = $col['Field'];
        break;
    }
}

// Если редактирование - получаем данные
$data = [];
if ($action === 'edit' && isset($_GET[$pk_column])) {
    $id = $_GET[$pk_column];
    $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE `$pk_column` = ?");
    $stmt->execute([$id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add') {
        $columns_to_insert = [];
        $values = [];
        $placeholders = [];
        
        foreach ($columns as $col) {
            if ($col['Key'] === 'PRI' && $col['Extra'] === 'auto_increment') continue;
            
            $columns_to_insert[] = $col['Field'];
            $values[] = $_POST[$col['Field']] ?? null;
            $placeholders[] = '?';
        }
        
        $sql = "INSERT INTO `$table` (" . implode(', ', $columns_to_insert) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        
    } elseif ($action === 'edit') {
        $id = $_POST[$pk_column];
        $updates = [];
        $values = [];
        
        foreach ($columns as $col) {
            if ($col['Key'] === 'PRI') continue;
            $updates[] = "`{$col['Field']}` = ?";
            $values[] = $_POST[$col['Field']] ?? null;
        }
        
        $values[] = $id;
        $sql = "UPDATE `$table` SET " . implode(', ', $updates) . " WHERE `$pk_column` = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
    }
    
    header("Location: table_view.php?table=$table");
    exit;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $action === 'add' ? 'Добавить' : 'Изменить' ?> - <?= $table ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f0e8; }
        .header { background: #3D2914; color: white; padding: 1rem 2rem; }
        .container { max-width: 600px; margin: 2rem auto; padding: 0 2rem; }
        .form { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .form h2 { color: #3D2914; margin-bottom: 1.5rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #3D2914; font-weight: bold; }
        .form-group input, .form-group textarea, .form-group select { 
            width: 100%; padding: 0.8rem; border: 1px solid #D4C5B5; border-radius: 4px; font-size: 1rem; 
        }
        .btn { padding: 0.8rem 2rem; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem; margin-right: 1rem; }
        .btn-save { background: #27ae60; color: white; }
        .btn-cancel { background: #95a5a6; color: white; text-decoration: none; display: inline-block; }
    </style>
</head>
<body>
    <div class="header">
        <h1><?= $action === 'add' ? 'Добавить' : 'Изменить' ?> запись в таблице <?= $table ?></h1>
    </div>

    <div class="container">
        <form method="POST" class="form">
            <h2><?= $action === 'add' ? 'Новая запись' : 'Редактирование' ?></h2>
            
            <?php foreach ($columns as $col): ?>
                <?php if ($col['Key'] === 'PRI' && $col['Extra'] === 'auto_increment' && $action === 'add') continue; ?>
                
                <div class="form-group">
                    <label><?= $col['Field'] ?> <?= $col['Null'] === 'NO' ? '*' : '' ?></label>
                    <input type="text" 
                           name="<?= $col['Field'] ?>" 
                           value="<?= htmlspecialchars($data[$col['Field']] ?? '') ?>"
                           <?= $col['Key'] === 'PRI' ? 'readonly' : '' ?>
                           required>
                </div>
            <?php endforeach; ?>
            
            <button