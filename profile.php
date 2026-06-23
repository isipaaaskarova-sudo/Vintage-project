<?php
session_start();
require 'database.php';

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Получение данных пользователя
// В нашей БД поле называется 'id_user'
$stmt = $pdo->prepare("SELECT * FROM users WHERE id_user = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Получение заказов пользователя
// В нашей БД поле называется 'id_user' и 'order_date' (не 'created_at')
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id_user = ? ORDER BY order_date DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();

// Получение избранного
// В нашей БД поля: 'id_product' в products и favorites, 'id_user' в favorites
$stmt = $pdo->prepare("SELECT p.* FROM products p 
                       JOIN favorites f ON p.id_product = f.id_product 
                       WHERE f.id_user = ?");
$stmt->execute([$user_id]);
$favorites = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Личный кабинет - Lunie</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="header-container">
            <a href="index.html" class="logo">Lunie</a>
            <nav>
                <ul>
                    <li><a href="index.html">Главная</a></li>
                    <li><a href="catalog.html">Каталог</a></li>
                    <li><a href="about.html">О нас</a></li>
                    <li><a href="eco.html">Эко-инициативы</a></li>
                </ul>
            </nav>
            <div class="header-icons">
                <a href="cart.html" class="header-icon">
                    <img src="img/корзина.png" alt="Корзина">
                </a>
                <a href="favorites.html" class="header-icon">
                    <img src="img/избранное.png" alt="Избранное">
                </a>
                <a href="profile.php" class="header-icon">
                    <img src="img/профиль.png" alt="Профиль">
                </a>
                <a href="logout.php" class="btn btn-primary">Выйти</a>
            </div>
        </div>
    </header>

    <div class="profile-page">
        <div class="profile-container">
            <aside class="profile-sidebar">
                <div class="profile-user-info">
                    <div class="profile-avatar">
                        <img src="img/avatar-placeholder.png" alt="Аватар">
                    </div>
                    <h3><?= htmlspecialchars($user['first_name']) ?> <?= htmlspecialchars($user['last_name']) ?></h3>
                    <p><?= htmlspecialchars($user['email']) ?></p>
                </div>
                
                <nav class="profile-menu">
                    <a href="#profile-data" class="profile-menu-item active">
                        <img src="img/профиль.png" alt="Мои данные" class="menu-icon">
                        <span>Мои данные</span>
                    </a>
                    <a href="#my-orders" class="profile-menu-item">
                        <img src="img/эко-упаковка.png" alt="Мои заказы" class="menu-icon">
                        <span>Мои заказы</span>
                    </a>
                    <a href="#my-favorites" class="profile-menu-item">
                        <img src="img/избранное.png" alt="Избранное" class="menu-icon">
                        <span>Избранное</span>
                    </a>
                    <a href="#settings" class="profile-menu-item">
                        <img src="img/настройки.png" alt="Настройки" class="menu-icon">
                        <span>Настройки</span>
                    </a>
                    <a href="index.html" class="profile-menu-item logout">
                        <img src="img/logout.png " alt="Выйти" class="menu-icon">
                        <span>Выйти</span>
                    </a>
                </nav>
            </aside>

            <main class="profile-content">
                <!-- Мои данные -->
                <section id="profile-data" class="profile-section active">
                    <h2 class="section-title">Мои данные</h2>
                    
                    <form class="profile-form" method="POST" action="update_profile.php">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="firstName">Имя *</label>
                                <input type="text" id="firstName" name="first_name" 
                                       value="<?= htmlspecialchars($user['first_name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="lastName">Фамилия *</label>
                                <input type="text" id="lastName" name="last_name" 
                                       value="<?= htmlspecialchars($user['last_name']) ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" 
                                   value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="phone">Телефон</label>
                            <input type="tel" id="phone" name="phone" 
                                   value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label for="city">Город</label>
                            <input type="text" id="city" name="city" 
                                   value="<?= htmlspecialchars($user['city'] ?? '') ?>">
                        </div>

                        <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                    </form>
                </section>

                <!-- Мои заказы -->
                <section id="my-orders" class="profile-section">
                    <h2 class="section-title">Мои заказы</h2>
                    
                    <?php if (empty($orders)): ?>
                        <p style="text-align: center; color: #999; padding: 2rem;">У вас пока нет заказов</p>
                    <?php else: ?>
                        <div class="orders-list">
                            <?php foreach ($orders as $order): ?>
                                <div class="order-card">
                                    <div class="order-header">
                                        <div class="order-info">
                                            <span class="order-number">Заказ №<?= $order['id_order'] ?></span>
                                            <span class="order-date">от <?= date('d.m.Y', strtotime($order['order_date'])) ?></span>
                                        </div>
                                        <span class="order-status"><?= htmlspecialchars($order['status']) ?></span>
                                    </div>
                                    <div class="order-footer">
                                        <span class="order-total">Итого: <?= number_format($order['total_amount'], 0, '.', ' ') ?> ₽</span>
                                        <span>Способ доставки: <?= htmlspecialchars($order['delivery_method']) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Избранное -->
                <section id="my-favorites" class="profile-section">
                    <h2 class="section-title">Избранное</h2>
                    
                    <?php if (empty($favorites)): ?>
                        <p style="text-align: center; color: #999; padding: 2rem;">В избранном пока ничего нет</p>
                    <?php else: ?>
                        <div class="favorites-grid">
                            <?php foreach ($favorites as $item): ?>
                                <div class="favorite-card">
                                    <div class="favorite-image-wrapper">
                                        <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                                    </div>
                                    <div class="favorite-info">
                                        <h4><?= htmlspecialchars($item['name']) ?></h4>
                                        <p class="price"><?= number_format($item['price'], 0, '.', ' ') ?> ₽</p>
                                        <a href="cart.html" class="btn btn-primary btn-small">В корзину</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>

    <footer>
        <div class="footer-container">
            <div class="footer-section">
                <h3>Lunie</h3>
                <p>Магазин одежды, созданный с любовью к деталям и уважением к природе.</p>
                <div class="social-links">
                    <a href="https://t.me/lunie_vintage" target="_blank">
                        <img src="img/тг.png" alt="Telegram">
                    </a>
                    <a href="https://instagram.com/lunie_vintage" target="_blank">
                        <img src="img/инста.png" alt="Instagram">
                    </a>
                    <a href="https://vk.com/lunie_vintage" target="_blank">
                        <img src="img/вк.png" alt="VK">
                    </a>
                </div>
            </div>
            <div class="footer-section">
                <h3>Покупателям</h3>
                <p><a href="#">Как оформить заказ</a></p>
                <p><a href="delivery.html">Доставка и возврат</a></p>
                <p><a href="sizes.html">Размерная сетка</a></p>
                <p><a href="reviews.html">Отзывы</a></p>
            </div>
            <div class="footer-section">
                <h3>Контакты</h3>
                <p>г. Москва, ул. Лунная, 15</p>
                <p>+7 (495) 123-45-67</p>
                <p>shopp@lunie.com</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2026 Lunie. Все права защищены.</p>
        </div>
    </footer>

    <script>
        // Переключение между разделами личного кабинета
        document.querySelectorAll('.profile-menu-item').forEach(item => {
            item.addEventListener('click', function(e) {
                if (!this.classList.contains('logout')) {
                    e.preventDefault();
                    
                    // Убираем active со всех пунктов меню и секций
                    document.querySelectorAll('.profile-menu-item').forEach(i => i.classList.remove('active'));
                    document.querySelectorAll('.profile-section').forEach(s => s.classList.remove('active'));
                    
                    // Добавляем active текущему пункту
                    this.classList.add('active');
                    
                    // Показываем соответствующую секцию
                    const targetId = this.getAttribute('href').substring(1);
                    document.getElementById(targetId).classList.add('active');
                }
            });
        });

        // Удаление из избранного
        document.querySelectorAll('.remove-favorite-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                if (confirm('Удалить товар из избранного?')) {
                    this.closest('.favorite-card').remove();
                }
            });
        });
    </script>
</body>
</html>