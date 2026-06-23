<?php
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/../backend/database.php';

requireAdmin();

$table = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['name'] ?? '');
if ($table === '') {
    header('Location: dashboard.php');
    exit;
}

$dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();
$check = $pdo->prepare(
    "SELECT TABLE_TYPE FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND TABLE_TYPE = 'BASE TABLE'"
);
$check->execute([$dbName, $table]);
if (!$check->fetch()) {
    die('Таблица не найдена');
}

$columnsStmt = $pdo->prepare(
    "SELECT COLUMN_NAME, DATA_TYPE, COLUMN_KEY, EXTRA
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
     ORDER BY ORDINAL_POSITION"
);
$columnsStmt->execute([$dbName, $table]);
$columns = $columnsStmt->fetchAll();

$columnNames = array_column($columns, 'COLUMN_NAME');
$primaryKey = 'id';
foreach ($columns as $col) {
    if ($col['COLUMN_KEY'] === 'PRI') {
        $primaryKey = $col['COLUMN_NAME'];
        break;
    }
}

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$error = null;

if ($action === 'delete' && $id !== null) {
    $stmt = $pdo->prepare("DELETE FROM `$table` WHERE `$primaryKey` = ?");
    $stmt->execute([$id]);
    header("Location: table.php?name=$table");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [];
    foreach ($columnNames as $col) {
        if ($col === $primaryKey && str_contains($columns[array_search($col, $columnNames, true)]['EXTRA'] ?? '', 'auto_increment')) {
            continue;
        }
        if ($col === 'password_hash' && !empty($_POST[$col])) {
            $data[$col] = password_hash($_POST[$col], PASSWORD_DEFAULT);
        } elseif (isset($_POST[$col])) {
            $data[$col] = $_POST[$col] === '' ? null : $_POST[$col];
        }
    }

    try {
        if ($action === 'create') {
            $fields = array_keys($data);
            $placeholders = array_fill(0, count($fields), '?');
            $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $fields) . '`) VALUES (' . implode(',', $placeholders) . ')';
            $pdo->prepare($sql)->execute(array_values($data));
        } elseif ($action === 'edit' && $id !== null) {
            $sets = [];
            $values = [];
            foreach ($data as $key => $value) {
                $sets[] = "`$key` = ?";
                $values[] = $value;
            }
            $values[] = $id;
            $sql = 'UPDATE `' . $table . '` SET ' . implode(', ', $sets) . " WHERE `$primaryKey` = ?";
            $pdo->prepare($sql)->execute($values);
        }
        header("Location: table.php?name=$table");
        exit;
    } catch (PDOException $e) {
        $error = $e->getMessage();
    }
}

$row = null;
if (($action === 'edit' || $action === 'view') && $id !== null) {
    $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE `$primaryKey` = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
}

$rows = $pdo->query("SELECT * FROM `$table` LIMIT 200")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($table) ?> - Админ</title>
    <link rel="stylesheet" href="../../style.css">
    <style>
        .admin-wrap { max-width: 1200px; margin: 30px auto; padding: 0 20px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 14px; }
        th { background: #f0f0ec; }
        .actions a { margin-right: 8px; }
        .form-grid { display: grid; gap: 12px; max-width: 600px; margin-top: 20px; }
        input, select, textarea { width: 100%; padding: 8px; }
    </style>
</head>
<body>
    <div class="admin-wrap">
        <p><a href="dashboard.php">← Назад в панель</a></p>
        <h1>Таблица: <?= htmlspecialchars($table) ?></h1>

        <?php if ($error): ?>
            <div style="color:#c0392b;"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
            <p><a href="table.php?name=<?= urlencode($table) ?>&action=create">+ Добавить запись</a></p>
            <table>
                <tr>
                    <?php foreach ($columnNames as $col): ?>
                        <th><?= htmlspecialchars($col) ?></th>
                    <?php endforeach; ?>
                    <th>Действия</th>
                </tr>
                <?php foreach ($rows as $item): ?>
                    <tr>
                        <?php foreach ($columnNames as $col): ?>
                            <td><?= htmlspecialchars((string) ($item[$col] ?? '')) ?></td>
                        <?php endforeach; ?>
                        <td class="actions">
                            <a href="table.php?name=<?= urlencode($table) ?>&action=edit&id=<?= urlencode($item[$primaryKey]) ?>">Изменить</a>
                            <a href="table.php?name=<?= urlencode($table) ?>&action=delete&id=<?= urlencode($item[$primaryKey]) ?>"
                               onclick="return confirm('Удалить запись?')">Удалить</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php else: ?>
            <h2><?= $action === 'create' ? 'Добавление' : 'Редактирование' ?></h2>
            <form method="POST" class="form-grid">
                <?php foreach ($columns as $col):
                    $name = $col['COLUMN_NAME'];
                    if ($name === $primaryKey && str_contains($col['EXTRA'], 'auto_increment') && $action === 'create') {
                        continue;
                    }
                    $value = $row[$name] ?? '';
                    if ($name === 'password_hash') {
                        $value = '';
                    }
                ?>
                    <label>
                        <?= htmlspecialchars($name) ?>
                        <?php if ($name === 'password_hash'): ?>
                            <input type="password" name="<?= htmlspecialchars($name) ?>" placeholder="Новый пароль">
                        <?php elseif (str_contains($col['DATA_TYPE'], 'text')): ?>
                            <textarea name="<?= htmlspecialchars($name) ?>"><?= htmlspecialchars((string) $value) ?></textarea>
                        <?php else: ?>
                            <input type="text" name="<?= htmlspecialchars($name) ?>"
                                   value="<?= htmlspecialchars((string) $value) ?>">
                        <?php endif; ?>
                    </label>
                <?php endforeach; ?>
                <button type="submit" class="btn btn-primary">Сохранить</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
