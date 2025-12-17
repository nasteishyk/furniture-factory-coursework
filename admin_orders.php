<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'config.php';

if (!isset($conn)) {
    die("Помилка: файл config.php не підключено.");
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$current_page = $_SERVER['PHP_SELF'];

if (isset($_POST['update_status'])) {
    $order_ids = explode(',', $_POST['order_ids']);
    $new_status = $_POST['new_status'];
    $worker_id = isset($_POST['worker_id']) ? (int) $_POST['worker_id'] : 0;

    foreach ($order_ids as $id) {
        $id = (int) $id;
        $order_res = $conn->query("SELECT product_id, quantity, status FROM orders WHERE id = $id");
        $order = $order_res->fetch_assoc();

        if ($order) {
            $pid = $order['product_id'];
            $qty = $order['quantity'];
            $old_status = $order['status'];

            if ($new_status === 'Confirmed' && $old_status === 'Pending') {
                $prod_res = $conn->query("SELECT name, quantity FROM products WHERE id = $pid");
                $product = $prod_res->fetch_assoc();

                if ($product['quantity'] >= $qty) {
                    $conn->query("UPDATE products SET quantity = quantity - $qty WHERE id = $pid");
                    $stmt = $conn->prepare("UPDATE orders SET status = ?, worker_id = ? WHERE id = ?");
                    $stmt->bind_param("sii", $new_status, $worker_id, $id);
                    $stmt->execute();
                    $stmt->close();
                } else {
                    $_SESSION['error_msg'] = "Недостатньо товару '{$product['name']}' на складі!";
                }
            } elseif ($new_status === 'Canceled') {
                if ($old_status === 'Confirmed') {
                    $conn->query("UPDATE products SET quantity = quantity + $qty WHERE id = $pid");
                }
                $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
                $stmt->bind_param("si", $new_status, $id);
                $stmt->execute();
                $stmt->close();
            }
        }
    }
    header("Location: " . $current_page);
    exit;
}

$workers_res = $conn->query("SELECT id, full_name FROM workers ORDER BY full_name ASC");
$all_workers = $workers_res->fetch_all(MYSQLI_ASSOC);

$sql = "
    SELECT 
        MIN(o.id) as display_id, 
        GROUP_CONCAT(CONCAT(p.name, ' (', o.quantity, ' шт.)') SEPARATOR '<br>') AS products_list,
        w.full_name AS worker_name, 
        o.customer_name, 
        SUM(o.quantity) as total_qty, 
        SUM(o.total_price) as grand_total, 
        o.order_date, 
        o.status,
        o.worker_id,
        GROUP_CONCAT(o.id) as sub_ids
    FROM orders o
    LEFT JOIN products p ON o.product_id = p.id
    LEFT JOIN workers w ON o.worker_id = w.id
    GROUP BY o.customer_name, o.order_date, o.status
    ORDER BY o.order_date DESC
";

$result = $conn->query($sql);
$orders = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <title>Замовлення - Cozy Nest</title>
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
        }

        header div:first-child {
            font-size: 1.2rem;
            font-weight: 700;
            color: #fff;
        }

        header a {
            color: #FFDAB9;
            text-decoration: none;
            margin-left: 20px;
            font-weight: 600;
            transition: color 0.3s;
        }

        header a:hover {
            color: #fff;
        }

        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }

        h2 {
            font-weight: 700;
            color: #5D4037;
            margin-top: 30px;
            border-bottom: 2px solid #E0E0E0;
            padding-bottom: 5px;
        }

        .error-banner {
            background: #FFEBEE;
            color: #C62828;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #FFCDD2;
            font-weight: 600;
        }

        .table-wrapper {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
            overflow-x: auto;
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        table th,
        table td {
            padding: 15px 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 14px;
            vertical-align: middle;
        }

        table th {
            background: #f0f0f0;
            color: #5D4037;
            font-weight: 700;
            text-transform: uppercase;
        }

        table tr:hover td {
            background-color: #fafafa;
        }

        .worker-select {
            padding: 5px;
            border-radius: 4px;
            border: 1px solid #ccc;
            font-family: 'Montserrat', sans-serif;
            font-size: 13px;
            width: 100%;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            text-align: center;
        }

        .status-pending {
            background-color: #FFF3E0;
            color: #E65100;
            border: 1px solid #FFE0B2;
        }

        .status-confirmed {
            background-color: #E8F5E9;
            color: #2E7D32;
            border: 1px solid #C8E6C9;
        }

        .status-canceled {
            background-color: #FFEBEE;
            color: #C62828;
            border: 1px solid #FFCDD2;
        }

        .action-form {
            display: flex;
            gap: 5px;
        }

        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 12px;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn:disabled {
            background: #e0e0e0;
            color: #999;
            cursor: not-allowed;
            opacity: 0.6;
        }

        .btn-confirm {
            background: #66BB6A;
            color: white;
        }

        .btn-confirm:hover:not(:disabled) {
            background: #4CAF50;
        }

        .btn-cancel {
            background: #EF5350;
            color: white;
        }

        .btn-cancel:hover:not(:disabled) {
            background: #E53935;
        }
    </style>
</head>

<body>
    <header>
        <div>Адмінка Cozy Nest</div>
        <div>
            <a href="admin.php">Товари</a>
            <a href="admin_orders.php">Замовлення</a>
            <a href="logout.php">Вийти</a>
        </div>
    </header>

    <div class="container">
        <h2>Список замовлень</h2>

        <?php if (isset($_SESSION['error_msg'])): ?>
            <div class="error-banner">
                <?= $_SESSION['error_msg'];
                unset($_SESSION['error_msg']); ?>
            </div>
        <?php endif; ?>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Товари</th>
                        <th style="width: 220px;">Працівник</th>
                        <th>Клієнт</th>
                        <th>К-сть</th>
                        <th>Сума</th>
                        <th>Дата</th>
                        <th>Статус</th>
                        <th>Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><?= $o['display_id'] ?></td>
                            <td style="line-height: 1.4;"><?= $o['products_list'] ?></td>
                            <td>
                                <?php if ($o['status'] === "Pending"): ?>
                                    <select name="worker_id" form="form-<?= $o['display_id'] ?>" class="worker-select" required>
                                        <option value="">Оберіть працівника...</option>
                                        <?php foreach ($all_workers as $worker): ?>
                                            <option value="<?= $worker['id'] ?>"><?= htmlspecialchars($worker['full_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <?= htmlspecialchars($o['worker_name'] ?? 'Не призначено') ?>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($o['customer_name']) ?></td>
                            <td><?= $o['total_qty'] ?></td>
                            <td><b><?= number_format($o['grand_total'], 2, ',', ' ') ?> ₴</b></td>
                            <td><?= date('d.m.Y H:i', strtotime($o['order_date'])) ?></td>
                            <td>
                                <span class="status-badge status-<?= strtolower($o['status']) ?>">
                                    <?= $o['status'] === 'Pending' ? 'Очікує' : ($o['status'] === 'Confirmed' ? 'Підтверджено' : 'Скасовано') ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" class="action-form" id="form-<?= $o['display_id'] ?>">
                                    <input type="hidden" name="order_ids" value="<?= $o['sub_ids'] ?>">
                                    <input type="hidden" name="update_status" value="1">
                                    <button type="submit" name="new_status" value="Confirmed" class="btn btn-confirm"
                                        <?= ($o['status'] !== "Pending") ? 'disabled' : '' ?>>✓</button>
                                    <button type="submit" name="new_status" value="Canceled" class="btn btn-cancel"
                                        <?= ($o['status'] === "Canceled") ? 'disabled' : '' ?>
                                        onclick="return confirm('Змінити статус?')">✕</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>