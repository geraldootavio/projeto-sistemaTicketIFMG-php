<?php

$host = "localhost";
$dbname = "login";
$user = "root";
$password = "";

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $user,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
   // echo "Conexão OK";

} catch (PDOException $e) {

    die("Erro de conexão: " . $e->getMessage());

}