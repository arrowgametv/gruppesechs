<?php
ob_start();
session_start();
include 'config.php';

// Jeśli użytkownik jest już zalogowany, przenieś go do dashboardu
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if (isset($_POST['login'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $password = $_POST['password'];

    if (!empty($first_name) && !empty($last_name) && !empty($password)) {
        // Przygotowanie zapytania
        $sql = "SELECT id, password FROM users WHERE first_name = ? AND last_name = ?";
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("ss", $first_name, $last_name);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($user = $result->fetch_assoc()) {
                // Weryfikacja hasła
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    header("Location: dashboard.php");
                    exit;
                } else {
                    $error = "Nieprawidłowe hasło.";
                }
            } else {
                $error = "Nie znaleziono takiego pracownika.";
            }
        } else {
            $error = "Błąd połączenia z bazą danych.";
        }
    } else {
        $error = "Wypełnij wszystkie pola.";
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logowanie – Gruppe Sechs</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
    <div class="register-container">
        <div class="logo">
            <img src="assets/images/logo.png" alt="Gruppe Sechs Logo">
        </div>
        <h2>Gruppe Sechs Corporation</h2>
        <h2>Panel Pracownika</h2>
    
        <?php if($error): ?>
            <div class="msg error" style="color: #e74c3c; margin-bottom: 15px; font-weight: bold;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <div class="input-group">
                <input type="text" name="first_name" placeholder="Imię postaci" required>
            </div>
            <div class="input-group">
                <input type="text" name="last_name" placeholder="Nazwisko postaci" required>
            </div>
            <div class="input-group">
                <input type="password" name="password" placeholder="Hasło" required>
            </div>
            <button type="submit" name="login" class="auth-btn">Zaloguj się</button>
        </form>
        
        <p class="auth-footer">Nie masz konta? <a href="register.php">Zarejestruj się</a></p>
    </div>
</body>
</html>