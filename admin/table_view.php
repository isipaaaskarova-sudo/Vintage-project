<?php
session_start();
require '../database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$table = $_GET['table'] ?? '';
$allowed_tables = ['categories', 'brands', 'products', 'users', 'orders', 'order_items', 'favorites'];
$views = ['v_available_products', 'v_customers_by_city', 'v_popular_brands', 'v_clothing_by_year', 'v_dresses_category'];

$is_view = in_array($table, $views);

// Получение данных и структуры
if ($table && (in_array($table, $allowed_tables) || $is_view)) {
    $stmt = $pdo->query("SELECT * FROM `$table`");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Получаем имена столбцов
    $stmt_cols = $pdo->query("DESCRIBE `$table`");
    $columns = $stmt_cols->fetchAll(PDO::FETCH_COLUMN);
} else {
    header("Location: dashboard.php");
    exit;
}

// Удаление записи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete']) && !$is_view) {
    $id = $_POST['id'];
    $pk_column = $_POST['pk_column'];
    $stmt = $pdo->prepare("DELETE FROM `$table` WHERE `$pk_column` = ?");
    $stmt->execute([$id]);
    header("Location: table_view.php?table=$table");
    exit;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $table ?> - Админ панель</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f0e8; }
        .header { background: #3D2914; color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; }
        .header a { color: white; text-decoration: none; padding: 0.5rem 1rem; background: #8B7355; border-radius: 4px; }
        .container { max-width: 1400px; margin: 2rem auto; padding: 0 2rem; }
        .section { background: white; padding: 2rem; border-radius: 8px; margin-bottom: 2rem; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .section h2 { color: #3D2914; margin-bottom: 1rem; }
        .table-wrapper { overflow-x: auto; width: 100%; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; min-width: 600px; }
        th, td { padding: 0.7rem 0.8rem; text-align: left; border-bottom: 1px solid #D4C5B5; vertical-align: middle; word-break: break-word; max-width: 200px; }
        th { background: #F5F0E8; font-weight: bold; color: #3D2914; white-space: nowrap; }
        tr:hover td { background: #faf7f2; }
        td.actions-cell { white-space: nowrap; width: 160px; min-width: 160px; }
        .btn { padding: 0.35rem 0.75rem; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; font-size: 0.85rem; line-height: 1.4; }
        .btn-edit { background: #8B7355; color: white; }
        .btn-edit:hover { background: #6e5a43; }
        .btn-delete { background: #c0392b; color: white; }
        .btn-delete:hover { background: #a93226; }
        .btn-add { background: #27ae60; color: white; margin-bottom: 1rem; padding: 0.5rem 1rem; font-size: 0.95rem; }
        .btn-add:hover { background: #219a52; }
        .badge { background: #8B7355; color: white; padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.8rem; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Таблица: <?= $table ?> <?= $is_view ? '<span class="badge">VIEW</span>' : '' ?></h1>
        <a href="dashboard.php">Назад к панели</a>
    </div>

    <div class="container">
        <div class="section">
            <h2>Записи: <?= count($rows) ?></h2>
            
            <?php if (!$is_view): ?>
                <a href="table_edit.php?table=<?= $table ?>&action=add" class="btn btn-add">+ Добавить запись</a>
            <?php endif; ?>

            <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <?php foreach ($columns as $col): ?>
                            <th><?= htmlspecialchars($col) ?></th>
                        <?php endforeach; ?>
                        <?php if (!$is_view): ?>
                            <th>Действия</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <?php foreach ($columns as $col): ?>
                                <td><?= htmlspecialchars($row[$col] ?? '') ?></td>
                            <?php endforeach; ?>
                            <?php if (!$is_view): ?>
                                <td class="actions-cell">
                                    <a href="table_edit.php?table=<?= $table ?>&action=edit&<?= $columns[0] ?>=<?= $row[$columns[0]] ?>" class="btn btn-edit">Изменить</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Удалить запись?')">
                                        <input type="hidden" name="id" value="<?= $row[$columns[0]] ?>">
                                        <input type="hidden" name="pk_column" value="<?= $columns[0] ?>">
                                        <button type="submit" name="delete" class="btn btn-delete">Удалить</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</body>
</html>