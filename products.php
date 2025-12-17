<?php
session_start();
include 'config.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] === 'admin') {
    header('Location: login.php');
    exit;
}

$specific_fields_map = [
    1 => ['leg_material' => 'Матеріал ніжок', 'leg_color' => 'Колір ніжок', 'surface_type' => 'Тип покриття', 'max_load' => 'Макс. навантаження'],
    2 => ['door_mechanism' => 'Тип дверей', 'shelf_count' => 'Кількість полиць', 'drawer_count' => 'Ящики', 'corpus_material' => 'Матеріал корпусу'],
    3 => ['seat_material' => 'Сидіння', 'frame_material' => 'Каркас', 'max_load' => 'Макс. навантаження'],
    4 => ['seating_capacity' => 'Місць', 'upholstery_material' => 'Оббивка', 'filler_type' => 'Наповнювач', 'is_folding' => 'Трансформація'],
    5 => ['upholstery_material' => 'Оббивка', 'filler_type' => 'Наповнювач', 'is_storage' => 'Місце для зберігання']
];

$category_filter = $_GET['category'] ?? 'all';
$material_filter = $_GET['material'] ?? '';
$search_query = trim($_GET['search'] ?? '');
$detail_filters = $_GET['details'] ?? [];

$sql = "SELECT * FROM products WHERE 1";
$param_types = '';
$params = [];

if ($category_filter !== 'all') {
    $sql .= " AND category_id=?";
    $param_types .= 'i';
    $params[] = (int) $category_filter;
}
if ($material_filter) {
    $sql .= " AND material_id=?";
    $param_types .= 'i';
    $params[] = (int) $material_filter;
}
if ($search_query) {
    $sql .= " AND name LIKE ?";
    $param_types .= 's';
    $params[] = "%$search_query%";
}

if (!empty($detail_filters) && is_array($detail_filters)) {
    foreach ($detail_filters as $key => $value) {
        if (!empty($value)) {
            $sql .= " AND JSON_EXTRACT(specific_details, '$.$key') LIKE ?";
            $param_types .= 's';
            $params[] = "%$value%";
        }
    }
}

$stmt = $conn->prepare($sql);
$products = [];

if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($param_types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$categories = $conn->query("SELECT * FROM categories ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
$materials = $conn->query("SELECT * FROM materials ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <title>Каталог - Cozy Nest</title>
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
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .toolbar {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }

        .filter-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: center;
            margin-bottom: 15px;
        }

        .filter-btn {
            padding: 8px 16px;
            border-radius: 20px;
            border: 1px solid #ddd;
            background: #fff;
            cursor: pointer;
            transition: 0.3s;
            font-size: 13px;
            font-weight: 600;
            font-family: 'Montserrat', sans-serif;
        }

        .filter-btn.active {
            background: #5D4037;
            color: white;
            border-color: #5D4037;
        }

        .details-filter-panel {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            background: #f9f9f9;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            border: 1px dashed #ccc;
        }

        .details-filter-panel label {
            font-size: 12px;
            font-weight: 700;
            color: #5D4037;
            display: block;
            margin-bottom: 5px;
        }

        .details-filter-panel input {
            width: 100%;
            padding: 8px;
            border-radius: 5px;
            border: 1px solid #ddd;
            font-size: 13px;
            font-family: 'Montserrat', sans-serif;
        }

        .search-group {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 15px;
        }

        .search-btn {
            background: #8b5e3c;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-family: 'Montserrat', sans-serif;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(4, 270px);
            gap: 25px;
            justify-content: center;
        }

        .card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: 0.3s;
            border: 1px solid #eee;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 20px rgba(0, 0, 0, 0.1);
        }

        .img-wrapper {
            height: 200px;
            overflow: hidden;
            background: #f9f9f9;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .card-content {
            padding: 20px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .card h4 {
            margin: 0 0 10px;
            color: #5D4037;
            font-size: 1rem;
            font-weight: 700;
        }

        .specific-info {
            background: #fdfaf7;
            padding: 10px;
            border-radius: 5px;
            font-size: 0.8rem;
            margin-bottom: 15px;
            border-left: 3px solid #a76f4b;
        }

        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .price {
            font-weight: 700;
            font-size: 1.1rem;
            color: #5D4037;
        }

        .add-btn {
            background: #8b5e3c;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.85rem;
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

    <div class="container">
        <div class="toolbar">
            <form method="GET">
                <div class="filter-group">
                    <button type="submit" name="category" value="all"
                        class="filter-btn <?= ($category_filter === 'all') ? 'active' : '' ?>">Всі товари</button>
                    <?php foreach ($categories as $c): ?>
                        <button type="submit" name="category" value="<?= $c['id'] ?>"
                            class="filter-btn <?= ($category_filter == $c['id']) ? 'active' : '' ?>">
                            <?= htmlspecialchars($c['name']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <?php if ($category_filter !== 'all' && isset($specific_fields_map[$category_filter])): ?>
                    <div class="details-filter-panel">
                        <?php foreach ($specific_fields_map[$category_filter] as $key => $label): ?>
                            <div>
                                <label><?= $label ?></label>
                                <input type="text" name="details[<?= $key ?>]"
                                    value="<?= htmlspecialchars($detail_filters[$key] ?? '') ?>"
                                    placeholder="Пошук...">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="search-group">
                    <select name="material" onchange="this.form.submit()"
                        style="padding: 10px; border-radius: 6px; border: 1px solid #ccc; font-family: 'Montserrat';">
                        <option value="">Всі матеріали</option>
                        <?php foreach ($materials as $m): ?>
                            <option value="<?= $m['id'] ?>" <?= ($material_filter == $m['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="search" placeholder="Пошук..."
                        value="<?= htmlspecialchars($search_query) ?>"
                        style="padding: 10px; border-radius: 6px; border: 1px solid #ccc; flex-grow: 1; font-family: 'Montserrat';">
                    <button type="submit" class="search-btn">Застосувати</button>
                    <a href="products.php"
                        style="padding: 10px; color: #888; text-decoration: none; font-size: 13px;">Скинути</a>
                </div>
            </form>
        </div>

        <div class="products-grid">
            <?php foreach ($products as $p):
                $details = json_decode($p['specific_details'] ?? '{}', true);
                $cat_fields = $specific_fields_map[$p['category_id']] ?? [];
                ?>
                <div class="card">
                    <div class="img-wrapper"><img src="<?= htmlspecialchars($p['image']) ?>"></div>
                    <div class="card-content">
                        <h4><?= htmlspecialchars($p['name']) ?></h4>
                        <p style="font-size: 0.85rem; color: #666;"><?= htmlspecialchars($p['description']) ?></p>

                        <?php if (!empty($details) && !empty($cat_fields)): ?>
                            <div class="specific-info">
                                <?php foreach ($cat_fields as $k => $l): ?>
                                    <?php if (isset($details[$k]) && !empty($details[$k])): ?>
                                        <div><strong><?= $l ?>:</strong> <?= htmlspecialchars($details[$k]) ?></div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="card-footer">
                            <span class="price"><?= number_format($p['price'], 0, ',', ' ') ?> ₴</span>
                            <form method="POST" action="cart.php">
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