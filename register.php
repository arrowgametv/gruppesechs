<?php
session_start();
include 'config.php';

$error = ""; $success = "";

if (isset($_POST['register'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $badge = trim($_POST['badge_number']);
    $pass = $_POST['password'];
    $def_avatar = "assets/images/default_avatar.png";

    if (!empty($first_name) && !empty($last_name) && !empty($pass)) {
        $hashed = password_hash($pass, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (first_name, last_name, badge_number, password, avatar, role_id, status) VALUES (?, ?, ?, ?, ?, 1, 'off_duty')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssss", $first_name, $last_name, $badge, $hashed, $def_avatar);
        if ($stmt->execute()) { $success = "Konto utworzone!"; } else { $error = "Błąd rejestracji."; }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Rejestracja – Gruppe Sechs</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
    <div class="register-container">
        <div class="logo"><img src="assets/images/logo.png" alt="G6 Logo"></div>
        <h2>Rejestracja</h2>
        <?php if($error) echo "<div class='msg error'>$error</div>"; ?>
        <?php if($success) echo "<div class='msg success' style='color:#2ecc71; margin-bottom:10px;'>$success <a href='index.php'>Zaloguj się</a></div>"; ?>
        <form method="post">
            <div class="input-group"><input type="text" name="first_name" placeholder="Imię" required></div>
            <div class="input-group"><input type="text" name="last_name" placeholder="Nazwisko" required></div>
            <div class="input-group"><input type="text" name="badge_number" placeholder="Numer odznaki"></div>
            <div class="input-group"><input type="password" name="password" placeholder="Hasło" required></div>
            <button type="submit" name="register" class="auth-btn">Zarejestruj się</button>
        </form>
    </div>
</body>
</html>