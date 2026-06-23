<?php
session_start();
require '../database.php';

if ($_SESSION['user_role'] !== 'admin') {
    die('Доступ запрещен');
}

// Удаление товара
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: products.php");
}

// Получение всех товаров
$products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Управление товарами</title>
</head>
<body>
    <h1>Товары</h1>
    <a href="product_add.php">Добавить товар</a>
    
    <table border="1">
        <tr>
            <th>ID</th>
            <th>Название</th>
            <th>Категория</th>
            <th>Бренд</th>
            <th>Цена</th>
            <th>В наличии</th>
            <th>Действия</th>
        </tr>
        <?php foreach ($products as $product): ?>
        <tr>
            <td><?= $product['id'] ?></td>
            <td><?= htmlspecialchars($product['name']) ?></td>
            <td><?= htmlspecialchars($product['category']) ?></td>
            <td><?= htmlspecialchars($product['brand']) ?></td>
            <td><?= $product['price'] ?></td>
            <td><?= $product['stock_quantity'] ?></td>
            <td>
                <a href="product_edit.php?id=<?= $product['id'] ?>">Изменить</a>
                <a href="products.php?delete=<?= $product['id'] ?>" 
                   onclick="return confirm('Удалить?')">Удалить</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>