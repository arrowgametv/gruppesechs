<?php
$host = "localhost";
$user = "root"; // domyślnie w XAMPP
$password = ""; // domyślnie puste w XAMPP
$dbname = "gruppe_sechs";

// Tworzenie połączenia
$conn = new mysqli($host, $user, $password, $dbname);

// Sprawdzenie połączenia
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
