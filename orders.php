<?php
session_start();
include 'config.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$customer_name = $_SESSION['username'];
$current_page = $_SERVER['PHP_SELF'];

if (isset($_POST['cancel_order'])) {
    $order_ids = explode(',', $_POST['order_ids']);
    foreach ($order_ids as $id) {
        $id = (int) $id;
        $stmt = $conn->prepare("UPDATE orders SET status = 'Canceled' WHERE id = ? AND customer_name = ? AND status = 'Pending'");
        $stmt->bind_param("is", $id, $customer_name);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: " . $current_page);
    exit;
}

$sql = "
    SELECT 
        MIN(o.id) as display_id, 
        GROUP_CONCAT(CONCAT(p.name, ' (', o.quantity, ' шт.)') SEPARATOR '<br>') AS products_list,
        o.order_date, 
        o.status,
        SUM(o.total_price) as grand_total,
        GROUP_CONCAT(o.id) as sub_ids
    FROM orders o
    LEFT JOIN products p ON o.product_id = p.id
    WHERE o.customer_name = ?
    GROUP BY o.order_date, o.status
    ORDER BY o.order_date DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $customer_name);
$stmt->execute();
$result = $stmt->get_result();
$orders = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <title>Мої замовлення - Cozy Nest</title>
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

        .container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
            flex: 1;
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

        .order-card {
            background: #fff;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid #eee;
            transition: transform 0.3s ease;
        }

        .order-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        .order-info h3 {
            margin: 0 0 5px 0;
            color: #5D4037;
            font-size: 1.1rem;
        }

        .order-date {
            font-size: 0.85rem;
            color: #888;
            margin-bottom: 15px;
            display: block;
        }

        .order-products {
            font-size: 0.95rem;
            color: #444;
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .order-total {
            font-weight: 700;
            font-size: 1.2rem;
            color: #5D4037;
        }

        .order-status-block {
            text-align: right;
            min-width: 200px;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 15px;
        }

        .status-pending {
            background: #FFF3E0;
            color: #E65100;
            border: 1px solid #FFE0B2;
        }

        .status-confirmed {
            background: #E8F5E9;
            color: #2E7D32;
            border: 1px solid #C8E6C9;
        }

        .status-canceled {
            background: #FFEBEE;
            color: #C62828;
            border: 1px solid #FFCDD2;
        }

        .cancel-btn {
            background: #EF5350;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            transition: background 0.3s;
        }

        .cancel-btn:hover {
            background: #d32f2f;
        }

        .empty-msg {
            text-align: center;
            padding: 60px;
            background: #fff;
            border-radius: 10px;
            color: #888;
        }

        footer {
            background: #3e2723;
            color: #ccc;
            text-align: center;
            padding: 40px 20px;
            margin-top: 60px;
        }
    </style>
</head>

<body>
    <header>
        <div><a href="index.php">Cozy Nest</a></div>
        <nav>
            <span>Привіт, <?= htmlspecialchars($_SESSION['username']) ?></span>
            <a href="products.php">Каталог</a>
            <a href="cart.php">Корзина (<?= isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0 ?>)</a>
            <a href="orders.php">Замовлення</a>
            <a href="logout.php">Вийти</a>
        </nav>
    </header>

    <div class="container">
        <h2 class="section-title">Історія замовлень</h2>

        <?php if (empty($orders)): ?>
            <div class="empty-msg">
                <p>Ви ще не здійснювали замовлень у нашому магазині.</p>
                <a href="products.php" style="color: #a76f4b; font-weight: 600;">Перейти до покупок</a>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $o): ?>
                <div class="order-card">
                    <div class="order-info">
                        <h3>Замовлення №<?= $o['display_id'] ?></h3>
                        <span class="order-date"><?= date('d.m.Y H:i', strtotime($o['order_date'])) ?></span>
                        <div class="order-products"><?= $o['products_list'] ?></div>
                        <div class="order-total"><?= number_format($o['grand_total'], 0, ',', ' ') ?> ₴</div>
                    </div>

                    <div class="order-status-block">
                        <div class="status-badge status-<?= strtolower($o['status']) ?>">
                            <?php
                            if ($o['status'] === 'Pending')
                                echo 'Очікує підтвердження';
                            elseif ($o['status'] === 'Confirmed')
                                echo 'Підтверджено';
                            else
                                echo 'Скасовано';
                            ?>
                        </div>
                        <br>
                        <?php if ($o['status'] === 'Pending'): ?>
                            <form method="POST">
                                <input type="hidden" name="order_ids" value="<?= $o['sub_ids'] ?>">
                                <button type="submit" name="cancel_order" class="cancel-btn"
                                    onclick="return confirm('Ви впевнені, що хочете скасувати замовлення?')">Скасувати</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>

</html>