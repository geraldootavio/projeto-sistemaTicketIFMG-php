<?php
session_start();
require_once '../config/db.php';
require_once '../config/funcoes.php';

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if (empty($_SESSION['usuario_id'])) {
    $stmtTest = $pdo->prepare("SELECT * FROM usuarios LIMIT 1");
    $stmtTest->execute();
    $testUser = $stmtTest->fetch();
    if ($testUser) $_SESSION['usuario_id'] = $testUser['id'];
}

$usuario_id = $_SESSION['usuario_id'] ?? 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $nota = intval($input['nota'] ?? 5);
    $sugestao = trim($input['sugestao'] ?? 'Avaliação enviada pelo aplicativo mobile');

    try {
        $stmtAval = $pdo->prepare("INSERT INTO pesquisas_satisfacao (usuario_id, nota, sugestao) VALUES (?, ?, ?)");
        $stmtAval->execute([$usuario_id, $nota, $sugestao]);

        echo json_encode(['status' => 'sucesso', 'mensagem' => 'Obrigado pela sua avaliação!']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao registrar avaliação: ' . $e->getMessage()]);
    }
    exit();
}

echo json_encode(['status' => 'erro', 'mensagem' => 'Método inválido.']);
?>
