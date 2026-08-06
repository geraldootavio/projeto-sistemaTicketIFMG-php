<?php

session_start();

if (!isset($_SESSION["id"])) {
    header("Location: ../index.php");
    exit;
}

require_once "../includes/conexao.php";

// Verifica se o ID foi informado
if (!isset($_GET["id"])) {
    header("Location: listar.php");
    exit;
}

$id = (int) $_GET["id"];

// Impede que o usuário exclua a própria conta
if ($id == $_SESSION["id"]) {

    header("Location: listar.php?erro=1");
    exit;

}

// Verifica se o usuário existe
$sql = "SELECT id FROM usuarios WHERE id = :id";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(":id", $id, PDO::PARAM_INT);
$stmt->execute();

if ($stmt->rowCount() == 0) {

    header("Location: listar.php");
    exit;

}

// Exclui o usuário
$sql = "DELETE FROM usuarios WHERE id = :id";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(":id", $id, PDO::PARAM_INT);
$stmt->execute();

header("Location: listar.php?excluido=1");
exit;