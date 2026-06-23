<?php
session_start();
require '../backend/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Список представлений для просмотра
$views = [
    'v_available_products' => 'Товары в наличии',
    'v_customers_by_city' => 'Покупатели по городам',
    'v_popular_brands' => 'Популярные бренды',
    'v_clothing_by_year' => 'Одежда по годам',
    'v_dresses_category' => 'Категория "Платья"'
];

$current_view = $_GET['view'] ?? null;
$results = null;
$current_view_name = null;

if ($current_view && isset($views[$current_view])) {
    $current_view_name = $views[$current_view];
    $results = $pdo->query("SELECT * FROM {$current_view}")->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Представления</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        table { width: 100%; background: white; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #2196F3; color: white; }
        .menu { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .menu a { display: inline-block; padding: 10px 20px; margin: 5px; background: #2196F3; color: white; text-decoration: none; border-radius: 4px; }
        .menu a:hover { background: #1976D2; }
        .back { display: inline-block; padding: 10px 20px; background: #4CAF50; color: white; text-decoration: none; border-radius: 4px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <a href="dashboard.php" class="back">← Назад в панель</a>
    <h1>👁️ Представления (только для просмотра)</h1>
    
    <div class="menu">
        <h3>Выберите представление:</h3>
        <?php foreach ($views as $key => $name): ?>
            <a href="views.php?view=<?= $key ?>"><?= $name ?></a>
        <?php endforeach; ?>
    </div>
    
    <?php if ($current_view_name): ?>
        <h2><?= htmlspecialchars($current_view_name) ?></h2>
        <?php if ($results): ?>
            <table>
                <thead>
                    <tr>
                        <?php foreach (array_keys($results[0]) as $column): ?>
                            <th><?= htmlspecialchars($column) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $row): ?>
                        <tr>
                            <?php foreach ($row as $cell): ?>
                                <td><?= htmlspecialchars($cell ?? '-') ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Нет данных</p>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>