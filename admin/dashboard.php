<?php
session_start();
require '../database.php';

// Проверка на админа
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Получение списка всех таблиц (кроме представлений)
$stmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
$tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Получение списка представлений
$stmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'");
$views = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ панель - Lunie</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f0e8; }
        .header { background: #3D2914; color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { font-size: 1.5rem; }
        .header a { color: white; text-decoration: none; padding: 0.5rem 1rem; background: #8B7355; border-radius: 4px; }
        .header a:hover { background: #D4C5B5; color: #3D2914; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        .section { background: white; padding: 2rem; border-radius: 8px; margin-bottom: 2rem; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .section h2 { color: #3D2914; margin-bottom: 1rem; border-bottom: 2px solid #D4C5B5; padding-bottom: 0.5rem; }
        .table-list { display: grid; gap: 1rem; }
        .table-item { padding: 1rem; background: #F5F0E8; border-radius: 4px; display: flex; justify-content: space-between; align-items: center; }
        .table-item a { 
            color: #3D2914; 
            text-decoration: none; 
            font-weight: bold; 
            padding: 0.4rem 0.9rem; 
            border: 1px solid #8B7355; 
            border-radius: 4px; 
            font-size: 0.9rem;
        }
        .table-item a:hover { background: #8B7355; color: white; }
        .badge { background: #8B7355; color: white; padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.8rem; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Админ панель Lunie</h1>
        <a href="../logout.php">Выйти</a>
    </div>

    <div class="container">
        <div class="section">
            <h2>Таблицы базы данных</h2>
            <div class="table-list">
                <?php foreach ($tables as $table): ?>
                    <div class="table-item">
                        <span><strong><?= $table ?></strong></span>
                        <a href="table_view.php?table=<?= $table ?>">Управление</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="section">
            <h2>Представления (только просмотр)</h2>
            <div class="table-list">
                <?php foreach ($views as $view): ?>
                    <div class="table-item">
                        <span><strong><?= $view ?></strong> <span class="badge">VIEW</span></span>
                        <a href="table_view.php?table=<?= $view ?>">Просмотр</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>
</html>