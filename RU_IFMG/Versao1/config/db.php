<?php
$host = 'localhost';
$dbname = 'ru_ifmg';
$username = 'root';
$password = ''; // Altere de acordo com seu ambiente XAMPP/WAMP/LAMP

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    die("Erro crítico de conexão com o banco de dados: " . $e->getMessage());
}
?>
