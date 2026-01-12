<?php
session_start();
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $status = $_POST['status'];
    $user_id = $_SESSION['user_id'];

    // Tutaj możesz dodać zapytanie do bazy danych, np.:
    // $sql = "UPDATE users SET work_status = ? WHERE id = ?";
    // ... i zapisać status w bazie.

    // Na razie tylko przekierowujemy z powrotem
    header("Location: dashboard.php?status_updated=" . $status);
    exit;
}
?>