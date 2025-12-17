<?php
session_start();
include 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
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
        call_user_func_array([$stmt, 'bind_param'], $refs);
    }
    $stmt->execute();
    return $stmt;
}

$specific_fields_map = [
    1 => ['leg_material' => 'Матеріал ніжок', 'leg_color' => 'Колір ніжок', 'surface_type' => 'Тип покриття', 'max_load' => 'Макс. навантаження (кг)'],
    2 => ['door_mechanism' => 'Тип дверей', 'shelf_count' => 'Кількість полиць', 'drawer_count' => 'Кількість ящиків', 'corpus_material' => 'Матеріал корпусу'],
    3 => ['seat_material' => 'Матеріал сидіння', 'frame_material' => 'Матеріал каркасу', 'max_load' => 'Макс. навантаження (кг)'],
    4 => ['seating_capacity' => 'Кількість місць', 'upholstery_material' => 'Матеріал оббивки', 'filler_type' => 'Тип наповнювача', 'is_folding' => 'Трансформація'],
    5 => ['upholstery_material' => 'Матеріал оббивки', 'filler_type' => 'Тип наповнювача', 'is_storage' => 'Місце для зберігання']
];

$categories = $conn->query("SELECT * FROM categories ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
$materials = $conn->query("SELECT * FROM materials ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
$message = '';

if (isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $desc = trim($_POST['description']);
    $price = (float) $_POST['price'];
    $category_id = (int) $_POST['category'];
    $material_id = (int) $_POST['material'];
    $quantity = (int) $_POST['quantity'];
    $dynamic_details = [];
    if (isset($specific_fields_map[$category_id])) {
        foreach (array_keys($specific_fields_map[$category_id]) as $key) {
            if (isset($_POST[$key]))
                $dynamic_details[$key] = trim($_POST[$key]);
        }
    }
    $specific_details_json = json_encode($dynamic_details, JSON_UNESCAPED_UNICODE);
    if (empty($name) || $price <= 0 || $category_id <= 0 || $quantity < 0) {
        $message = "Заповніть коректно всі поля.";
    } elseif (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $img_name = time() . '_' . basename($_FILES['image']['name']);
        $img_path = 'uploads/' . $img_name;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $img_path)) {
            $sql = "INSERT INTO products (name, description, price, image, category_id, material_id, quantity, specific_details) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            execute_stmt($conn, $sql, 'ssdssiis', [$name, $desc, $price, $img_path, $category_id, $material_id, $quantity, $specific_details_json]);
            header("Location: admin.php?message=" . urlencode("Товар додано!"));
            exit;
        }
    }
}

if (isset($_POST['update_product'])) {
    $id = (int) $_POST['update_product'];
    $quantity = max(0, (int) $_POST['quantity']);
    $price = max(0.01, (float) $_POST['price']);
    $category_id = (int) $_POST['category_id_' . $id];
    $dynamic_details = [];
    if (isset($specific_fields_map[$category_id])) {
        foreach (array_keys($specific_fields_map[$category_id]) as $key) {
            if (isset($_POST[$key . '_' . $id]))
                $dynamic_details[$key] = trim($_POST[$key . '_' . $id]);
        }
    }
    $json = json_encode($dynamic_details, JSON_UNESCAPED_UNICODE);
    execute_stmt($conn, "UPDATE products SET quantity=?, price=?, specific_details=? WHERE id=?", 'idsi', [$quantity, $price, $json, $id]);
    header("Location: admin.php?message=" . urlencode("Оновлено!"));
    exit;
}

if (isset($_POST['delete_product'])) {
    $id = (int) $_POST['delete_product'];
    if ($id > 0) {
        execute_stmt($conn, "DELETE FROM orders WHERE product_id = ?", 'i', [$id])->close();
        $img_stmt = execute_stmt($conn, "SELECT image FROM products WHERE id=?", 'i', [$id]);
        $img_stmt->bind_result($img_path);
        $img_stmt->fetch();
        $img_stmt->close();
        execute_stmt($conn, "DELETE FROM products WHERE id=?", 'i', [$id])->close();
        if ($img_path && file_exists($img_path))
            unlink($img_path);
        header("Location: admin.php?message=" . urlencode("Видалено!"));
        exit;
    }
}

if (isset($_POST['reorder'])) {
    $id = (int) $_POST['reorder'];
    $conn->query("UPDATE products SET quantity = quantity + 6 WHERE id = $id");
    header("Location: admin.php?message=" . urlencode("Дозамовлено!"));
    exit;
}

$filter_category = (int) ($_GET['filter_category'] ?? 0);
$filter_material = (int) ($_GET['filter_material'] ?? 0);
$search = trim($_GET['search'] ?? '');
$sql = "SELECT p.*, c.name AS category_name, m.name AS material_name FROM products p JOIN categories c ON p.category_id = c.id JOIN materials m ON p.material_id = m.id WHERE 1=1";
$params = [];
$types = '';
if ($filter_category > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $filter_category;
    $types .= 'i';
}
if ($filter_material > 0) {
    $sql .= " AND p.material_id = ?";
    $params[] = $filter_material;
    $types .= 'i';
}
if ($search) {
    $sql .= " AND (p.id = ? OR p.name LIKE ?)";
    $params[] = $search;
    $params[] = "%$search%";
    $types .= 'ss';
}
$sql .= " ORDER BY p.id DESC";
$stmt = execute_stmt($conn, $sql, $types, $params);
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <title>Адмінка - Cozy Nest</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <script>
        const specificFieldsMap = <?= json_encode($specific_fields_map, JSON_UNESCAPED_UNICODE) ?>;
        function updateSpecificFields(selectElement) {
            const container = document.getElementById('specific-details-container');
            container.innerHTML = '';
            if (specificFieldsMap[selectElement.value]) {
                const fields = specificFieldsMap[selectElement.value];
                let html = '<h3 class="form-section-title">Деталі конструкції</h3>';
                for (const key in fields) html += `<input type="text" name="${key}" placeholder="${fields[key]}">`;
                container.innerHTML = html;
            }
        }
    </script>
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            background: #f4f4f4;
            margin: 0;
        }

        header {
            background: #5D4037;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #fff;
        }

        header a {
            color: #FFDAB9;
            text-decoration: none;
            margin-left: 20px;
            font-weight: 600;
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        form.add-form {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        }

        form.add-form textarea {
            grid-column: 1/4;
        }

        #specific-details-container {
            grid-column: 1/4;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
        }

        form.add-form button {
            grid-column: 1/4;
            background: #8b5e3c;
            color: #fff;
            border: none;
            padding: 12px;
            cursor: pointer;
            border-radius: 6px;
            font-weight: 600;
        }

        .table-wrapper {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: center;
            font-size: 14px;
        }

        th {
            background: #f0f0f0;
            color: #5D4037;
        }

        .product-img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
        }

        .status-low {
            background: #ffebee;
            color: #c62828;
            font-size: 11px;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: 700;
            margin-left: 5px;
        }

        .update-btn {
            background: #5D4037;
            color: #fff;
            border: none;
            padding: 6px 10px;
            border-radius: 4px;
            cursor: pointer;
        }

        .delete-btn {
            background: #FF7043;
            color: #fff;
            border: none;
            padding: 6px 10px;
            border-radius: 4px;
            cursor: pointer;
        }

        input,
        select,
        textarea {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-family: 'Montserrat';
        }

        .detail-block {
            padding: 8px;
            margin-top: 8px;
            border-left: 3px solid #8B4513;
            background: #FBFBFB;
            text-align: left;
            font-size: 13px;
        }
    </style>
</head>

<body>
    <header>
        <div>Адмінка Cozy Nest</div>
        <nav><a href="admin.php">Товари</a><a href="admin_orders.php">Замовлення</a><a href="logout.php">Вийти</a></nav>
    </header>
    <div class="container">
        <?php if (isset($_GET['message']))
            echo "<div style='padding:15px; background:#d4edda; margin-bottom:20px; border-radius:8px;'>" . htmlspecialchars($_GET['message']) . "</div>"; ?>
        <h2>Додати товар</h2>
        <form method="POST" enctype="multipart/form-data" class="add-form">
            <input type="text" name="name" placeholder="Назва" required>
            <input type="number" name="price" placeholder="Ціна" step="10" required>
            <input type="number" name="quantity" placeholder="Кількість" required>
            <textarea name="description" placeholder="Опис" rows="3" required></textarea>
            <select name="category" required onchange="updateSpecificFields(this)">
                <option value="">Категорія</option><?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= $c['name'] ?></option><?php endforeach; ?>
            </select>
            <select name="material" required>
                <option value="">Матеріал</option><?php foreach ($materials as $m): ?>
                    <option value="<?= $m['id'] ?>"><?= $m['name'] ?></option><?php endforeach; ?>
            </select>
            <input type="file" name="image" required>
            <div id="specific-details-container"></div>
            <button type="submit" name="add_product">Додати</button>
        </form>
        <h2>Список товарів</h2>
        <div class="table-wrapper">
            <table>
                <tr>
                    <th>ID</th>
                    <th>Назва</th>
                    <th>Кат/Мат</th>
                    <th>К-сть</th>
                    <th>Ціна</th>
                    <th>Фото</th>
                    <th>Дії</th>
                </tr>
                <?php foreach ($products as $p):
                    $det = json_decode($p['specific_details'], true);
                    $cur_map = $specific_fields_map[$p['category_id']] ?? []; ?>
                    <tr>
                        <td><?= $p['id'] ?></td>
                        <td style="text-align:left;">
                            <b><?= $p['name'] ?></b><?php if ($p['quantity'] <= 3)
                                echo '<span class="status-low">Закінчується</span>'; ?>
                            <div class="detail-block">
                                <small><?= htmlspecialchars($p['description']) ?></small>
                                <?php foreach ($cur_map as $k => $l)
                                    if (!empty($det[$k]))
                                        echo "<div><strong>$l:</strong> " . htmlspecialchars($det[$k]) . "</div>"; ?>
                            </div>
                        </td>
                        <td><?= $p['category_name'] ?><br><small><?= $p['material_name'] ?></small></td>
                        <form method="POST">
                            <td><input type="number" name="quantity" value="<?= $p['quantity'] ?>" style="width:60px;"></td>
                            <td><input type="number" name="price" value="<?= $p['price'] ?>" step="0.01" style="width:80px;">
                            </td>
                            <input type="hidden" name="category_id_<?= $p['id'] ?>" value="<?= $p['category_id'] ?>">
                            <?php foreach ($cur_map as $k => $l)
                                echo '<input type="hidden" name="' . $k . '_' . $p['id'] . '" value="' . htmlspecialchars($det[$k] ?? '') . '">'; ?>
                            <td><img src="<?= htmlspecialchars($p['image']) ?>" class="product-img"></td>
                            <td>
                                <button type="submit" name="update_product" value="<?= $p['id'] ?>"
                                    class="update-btn">✓</button>
                                <button type="submit" name="delete_product" value="<?= $p['id'] ?>" class="delete-btn"
                                    onclick="return confirm('Видалити?')">✕</button>
                                <?php if ($p['quantity'] <= 3)
                                    echo '<button type="submit" name="reorder" value="' . $p['id'] . '" style="display:block; width:100%; margin-top:5px; font-size:10px; cursor:pointer;">+6</button>'; ?>
                            </td>
                        </form>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
</body>

</html>