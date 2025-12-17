<?php
session_start();
include 'config.php';

if (!isset($conn)) {
    die("Помилка конфігурації: Об'єкт підключення \$conn не знайдено.");
}

function execute_stmt($conn, $sql, $types = '', $params = [])
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Помилка підготовки запиту: " . $conn->error);
    }

    if ($types && $params) {
        $bind_params = array_merge([$types], $params);
        $refs = [];
        foreach ($bind_params as $key => $value) {
            $refs[$key] = &$bind_params[$key];
        }

        if (!call_user_func_array([$stmt, 'bind_param'], $refs)) {
            die("Помилка прив'язки параметрів: " . $stmt->error);
        }
    }

    $stmt->execute();
    return $stmt;
}

$order_success_message = false;
if (isset($_SESSION['order_success'])) {
    $order_success_message = true;
    unset($_SESSION['order_success']);
}

if (isset($_POST['add_to_cart'])) {
    $id = $_POST['product_id'];
    $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
    header("Location: cart.php");
    exit;
}

if (isset($_POST['plus'])) {
    $id = $_POST['product_id'];
    $_SESSION['cart'][$id]++;
    header("Location: cart.php");
    exit;
}

if (isset($_POST['minus'])) {
    $id = $_POST['product_id'];
    if ($_SESSION['cart'][$id] > 1) {
        $_SESSION['cart'][$id]--;
    } else {
        unset($_SESSION['cart'][$id]);
    }
    header("Location: cart.php");
    exit;
}

if (isset($_POST['checkout'])) {
    if (!empty($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $id => $qty) {

            $sql_select = "SELECT price FROM products WHERE id = ?";
            $stmt_select = execute_stmt($conn, $sql_select, 'i', [$id]);
            $result_select = $stmt_select->get_result();
            $product = $result_select ? $result_select->fetch_assoc() : null;
            $stmt_select->close();

            if ($product) {
                $total = $product['price'] * $qty;

                $sql_insert = "
                    INSERT INTO orders (product_id, worker_id, customer_name, quantity, total_price, status)
                    VALUES (?, ?, ?, ?, ?, ?)
                ";

                $customer_name = $_SESSION['username'] ?? "Гість";
                $worker_id = 1;
                $status = 'Pending';

                execute_stmt($conn, $sql_insert, 'iisids', [
                    $id,
                    $worker_id,
                    $customer_name,
                    $qty,
                    $total,
                    $status
                ])->close();
            }
        }
    }

    $_SESSION['cart'] = [];
    $_SESSION['order_success'] = true;

    header("Location: cart.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <title>Корзина - Cozy Nest</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            background: #f4f4f4;
            color: #333;
            margin: 0;
            line-height: 1.6;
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
        }

        header nav a:hover {
            color: #fff;
        }

        header nav span {
            color: #ccc;
            font-size: 14px;
        }

        .container {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
        }

        h2 {
            text-align: center;
            color: #5D4037;
            font-size: 2rem;
            margin-bottom: 30px;
            font-weight: 700;
        }

        .cart-wrapper {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            padding: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th,
        table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        table th {
            background: #f9f9f9;
            color: #5D4037;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.9rem;
        }

        .img {
            width: 70px;
            height: 70px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #eee;
        }

        .qty-box {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .qty-btn {
            background: #f0f0f0;
            color: #333;
            width: 30px;
            height: 30px;
            border: 1px solid #ccc;
            border-radius: 50%;
            cursor: pointer;
            font-weight: bold;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
        }

        .qty-btn:hover {
            background: #e0e0e0;
            border-color: #bbb;
        }

        .qty-val {
            font-weight: 600;
            font-size: 1.1rem;
            min-width: 20px;
            text-align: center;
        }

        .total-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #eee;
        }

        .total-price {
            font-size: 1.2rem;
            font-weight: 700;
            color: #5D4037;
        }

        .checkout {
            background: #8b5e3c;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: background 0.3s, transform 0.2s;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .checkout:hover {
            background: #a76f4b;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(139, 94, 60, 0.3);
        }

        .success {
            background: #d4edda;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #155724;
            border: 1px solid #c3e6cb;
            font-weight: 600;
            text-align: center;
        }

        .empty-cart {
            text-align: center;
            padding: 50px 0;
            color: #888;
            font-size: 1.2rem;
        }

        @media (max-width: 768px) {
            header {
                flex-direction: column;
                gap: 15px;
            }

            .total-section {
                flex-direction: column;
                gap: 20px;
            }

            .checkout {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <header>
        <div><a href="index.php">Cozy Nest</a></div>
        <nav>
            <?php if (isset($_SESSION['username'])): ?>
                <span>Привіт, <?= htmlspecialchars($_SESSION['username']) ?></span>
                <a href="products.php">КАТАЛОГ</a>
                <a href="cart.php">КОРЗИНА (<?= isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0 ?>)</a>
                <a href="orders.php">ЗАМОВЛЕННЯ</a>
                <a href="logout.php">ВИЙТИ</a>
            <?php else: ?>
                <a href="login.php">Увійти</a>
                <a href="register.php">Реєстрація</a>
            <?php endif; ?>
        </nav>
    </header>

    <div class="container">

        <?php if ($order_success_message): ?>
            <div class="success">Дякуємо! Ваше замовлення успішно оформлено!</div>
        <?php endif; ?>

        <h2>Ваша корзина</h2>

        <div class="cart-wrapper">
            <?php if (empty($_SESSION['cart'])): ?>
                <div class="empty-cart">Корзина порожня... <a href="products.php" style="color: #8b5e3c;">Перейти до
                        покупок</a></div>
            <?php else: ?>

                <table>
                    <thead>
                        <tr>
                            <th>Фото</th>
                            <th>Назва</th>
                            <th>Ціна</th>
                            <th>Кількість</th>
                            <th>Сума</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $total_sum = 0;
                        foreach ($_SESSION['cart'] as $id => $qty):

                            $sql_select_prod = "SELECT name, price, image FROM products WHERE id = ?";
                            $stmt_select_prod = execute_stmt($conn, $sql_select_prod, 'i', [$id]);
                            $result_select_prod = $stmt_select_prod->get_result();
                            $p = $result_select_prod ? $result_select_prod->fetch_assoc() : null;
                            $stmt_select_prod->close();

                            if (!$p)
                                continue;

                            $total_sum += $p['price'] * $qty;
                            ?>
                            <tr>
                                <td><img class="img" src="<?= htmlspecialchars($p['image']) ?>"></td>
                                <td style="font-weight: 600; color: #333;"><?= htmlspecialchars($p['name']) ?></td>
                                <td><?= number_format($p['price'], 0, ',', ' ') ?> ₴</td>
                                <td>
                                    <form method="POST" class="qty-box">
                                        <input type="hidden" name="product_id" value="<?= $id ?>">
                                        <button class="qty-btn" name="minus">−</button>
                                        <span class="qty-val"><?= $qty ?></span>
                                        <button class="qty-btn" name="plus">+</button>
                                    </form>
                                </td>
                                <td style="font-weight: 700; color: #5D4037;">
                                    <?= number_format($p['price'] * $qty, 0, ',', ' ') ?> ₴</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="total-section">
                    <div class="total-price">Всього: <?= number_format($total_sum, 0, ',', ' ') ?> ₴</div>
                    <form method="POST">
                        <button class="checkout" name="checkout">Оформити замовлення</button>
                    </form>
                </div>

            <?php endif; ?>
        </div>

    </div>

</body>

</html>