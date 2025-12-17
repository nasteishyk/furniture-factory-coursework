<?php
session_start();
include 'config.php'; 

if (isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]++;
    } else {
        $_SESSION['cart'][$product_id] = 1;
    }
    header("Location: index.php"); 
    exit; 
}

$sql = "SELECT * FROM products ORDER BY id ASC LIMIT 8"; 
$result = $conn->query($sql);

$products = [];
if ($result) {
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
}
?>
<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <title>Cozy Nest - Меблі від виробника</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box; 
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: #f4f4f4;
            color: #333;
            margin: 0;
            line-height: 1.6;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        header {
            background: #5D4037;
            color: #fff;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        header div:first-child a {
            font-size: 1.4rem;
            font-weight: 700;
            color: #fff;
            margin: 0;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        header nav {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        header nav a {
            color: #FFDAB9;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
            font-size: 14px;
            text-transform: uppercase;
        }

        header nav a:hover {
            color: #fff;
        }

        header nav span {
            color: #ccc;
            font-size: 14px;
        }

        .hero {
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1555041469-a586c61ea9bc?ixlib=rb-4.0.3&auto=format&fit=crop&w=1770&q=80');
            background-size: cover;
            background-position: center;
            height: 500px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            padding: 0 20px;
        }

        .hero-content h1 {
            font-size: 3.5rem;
            margin: 0 0 20px;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }

        .hero-content p {
            font-size: 1.2rem;
            margin-bottom: 30px;
            font-weight: 300;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .hero-btn {
            display: inline-block;
            background: #5D4037;
            color: white;
            padding: 15px 40px;
            text-decoration: none;
            border-radius: 30px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: background 0.3s, transform 0.2s;
            border: 2px solid #5D4037;
        }

        .hero-btn:hover {
            background: transparent;
            transform: translateY(-2px);
        }

        .features {
            background: #fff;
            padding: 60px 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }

        .features-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
            text-align: center;
        }

        .feature-item h3 {
            color: #5D4037;
            font-size: 1.3rem;
            margin-bottom: 10px;
        }

        .feature-item p {
            color: #666;
            font-size: 0.95rem;
        }

        .feature-icon {
            font-size: 2.5rem;
            color: #a76f4b;
            margin-bottom: 15px;
            display: block;
        }

        .container {
            max-width: 1200px;
            margin: 60px auto;
            padding: 0 20px;
            flex: 1;
            width: 100%;
        }

        .section-title {
            text-align: center;
            color: #5D4037;
            font-size: 2rem;
            margin-bottom: 40px;
            font-weight: 700;
            position: relative;
            padding-bottom: 15px;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background-color: #a76f4b;
            border-radius: 2px;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 20px;
            width: 100%;
        }

        .card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid #eee;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 20px rgba(0, 0, 0, 0.1);
            border-color: #e0e0e0;
        }

        .img-wrapper {
            width: 100%;
            height: 200px;
            overflow: hidden;
            background: #f9f9f9;
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 1px solid #f0f0f0;
        }

        .card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .card:hover img {
            transform: scale(1.05);
        }

        .card-content {
            padding: 15px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .card h4 {
            color: #5D4037;
            margin: 0 0 10px;
            font-size: 1rem;
            line-height: 1.4;
            font-weight: 700;
        }

        .card-desc {
            color: #666;
            font-size: 0.85rem;
            margin-bottom: 15px;
            flex-grow: 1;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
            border-top: 1px solid #f0f0f0;
            padding-top: 15px;
        }

        .price {
            font-size: 1.1rem;
            font-weight: 700;
            color: #5D4037;
        }

        .add-btn {
            padding: 8px 16px;
            border: none;
            background: #8b5e3c;
            color: #fff;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            font-size: 0.85rem;
        }

        .add-btn:hover {
            background: #a76f4b;
        }

        footer {
            background: #3e2723;
            color: #ccc;
            text-align: center;
            padding: 40px 20px;
            margin-top: 60px;
        }

        footer p {
            margin: 5px 0;
            font-size: 0.9rem;
        }
    </style>
</head>

<body>
    <header>
        <div><a href="index.php">Cozy Nest</a></div>
        <nav>
            <?php if (isset($_SESSION['username'])): ?>
                <span>Привіт, <?= htmlspecialchars($_SESSION['username']) ?></span>
                <a href="products.php">Каталог</a>
                <a href="cart.php">Корзина (<?= isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0 ?>)</a>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="admin.php">Адмінка</a>
                <?php endif; ?>
                <a href="orders.php">Замовлення</a>
                <a href="logout.php">Вийти</a>
            <?php else: ?>
                <a href="login.php">Увійти</a>
                <a href="register.php">Реєстрація</a>
            <?php endif; ?>
        </nav>
    </header>

    <section class="hero">
        <div class="hero-content">
            <h1>Меблі від виробника</h1>
            <p>Створюйте затишок у своєму домі з нашими унікальними меблями ручної роботи. Якість, яка надихає.</p>
            <a href="products.php" class="hero-btn">Перейти до каталогу</a>
        </div>
    </section>

    <section class="features">
        <div class="features-grid">
            <div class="feature-item">
                <span class="feature-icon">★</span>
                <h3>Висока якість</h3>
                <p>Ми використовуємо тільки найкращі матеріали та фурнітуру для довговічності.</p>
            </div>
            <div class="feature-item">
                <span class="feature-icon">🚚</span>
                <h3>Швидка доставка</h3>
                <p>Доставляємо меблі прямо до вашого дому в найкоротші терміни.</p>
            </div>
            <div class="feature-item">
                <span class="feature-icon">🛡️</span>
                <h3>Гарантія 2 роки</h3>
                <p>Ми впевнені у своїй продукції, тому надаємо повну гарантію.</p>
            </div>
        </div>
    </section>

    <div class="container">
        <h2 class="section-title">Популярні новинки</h2>
        
        <div class="products-grid">
            <?php foreach ($products as $p): ?>
                <div class="card">
                    <div class="img-wrapper">
                        <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                    </div>
                    
                    <div class="card-content">
                        <h4><?= htmlspecialchars($p['name']) ?></h4>
                        <div class="card-desc"><?= htmlspecialchars($p['description']) ?></div>
                        
                        <div class="card-footer">
                            <span class="price"><?= number_format($p['price'], 0, ',', ' ') ?> ₴</span>
                            <form method="POST">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <button type="submit" name="add_to_cart" class="add-btn">В корзину</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>

</html>