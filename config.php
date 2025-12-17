<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'furniture_factory';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo "Помилка підключення до БД: " . $conn->connect_error;
    exit;
}

$conn->set_charset("utf8mb4");
?>