<?php
session_start();
include 'config.php'; 

$message = '';

if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    if ($password !== $confirm_password) {
        $message = "Паролі не співпадають!";
    } else {
        $stmt_check = $conn->prepare("SELECT id FROM users WHERE username=?");
        $stmt_check->bind_param("s", $username);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        
        if ($result_check->num_rows > 0) {
            $message = "Користувач з таким логіном вже існує!";
        } else {
            $role = 'buyer';
            $stmt_insert = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, SHA2(?,256), ?)");
            $stmt_insert->bind_param("sss", $username, $password, $role);
            
            if ($stmt_insert->execute()) {
                $stmt_insert->close();
                
                $stmt_login = $conn->prepare("SELECT id, username, role FROM users WHERE username=?");
                $stmt_login->bind_param("s", $username);
                $stmt_login->execute();
                $result_login = $stmt_login->get_result();
                $user = $result_login->fetch_assoc();
                $stmt_login->close();

                if ($user) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
    
                    header("Location: index.php");
                    exit;
                } else {
                    $message = "Реєстрація успішна, але сталася помилка входу. Спробуйте увійти.";
                }

            } else {
                $stmt_insert->close();
                $message = "Помилка при реєстрації: " . $conn->error;
            }
        }
        $stmt_check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <title>Реєстрація - Cozy Nest</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            background: #f4f4f4;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: #333;
        }

        .register-container {
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: 360px;
            text-align: center;
        }

        h2 {
            margin: 0 0 30px 0;
            color: #5D4037;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 1.5rem;
        }

        form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        input {
            width: 100%;
            padding: 12px 15px;
            border-radius: 6px;
            border: 1px solid #ccc;
            font-size: 14px;
            box-sizing: border-box;
            font-family: 'Montserrat', sans-serif;
            outline: none;
            transition: border-color 0.3s;
        }

        input:focus {
            border-color: #5D4037;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #8b5e3c;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s, transform 0.2s;
            font-size: 14px;
            text-transform: uppercase;
            margin-top: 10px;
        }

        button:hover {
            background: #a76f4b;
            transform: translateY(-1px);
        }

        .message {
            color: #d32f2f;
            background: #ffebee;
            padding: 10px;
            border-radius: 6px;
            margin-top: 20px;
            font-size: 13px;
            border: 1px solid #ffcdd2;
        }

        .login-link {
            margin-top: 25px;
            font-size: 13px;
            color: #666;
        }

        .login-link a {
            color: #5D4037;
            text-decoration: none;
            font-weight: 600;
            margin-left: 5px;
            transition: color 0.3s;
        }

        .login-link a:hover {
            color: #8b5e3c;
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="register-container">
        <h2>Реєстрація</h2>
        <form method="POST">
            <input type="text" name="username" placeholder="Логін" required>
            <input type="password" name="password" placeholder="Пароль" required>
            <input type="password" name="confirm_password" placeholder="Підтвердіть пароль" required>
            <button type="submit" name="register">Зареєструватися</button>
        </form>

        <?php if ($message): ?>
            <div class="message"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="login-link">
            Вже є акаунт? <a href="login.php">Увійти</a>
        </div>
    </div>
</body>

</html>