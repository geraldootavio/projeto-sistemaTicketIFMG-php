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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    $usuario_id = intval($input['usuario_id'] ?? $_SESSION['usuario_id'] ?? 1);
    $nota = intval($input['nota'] ?? 5);
    $sugestao = trim($input['sugestao'] ?? '');

    try {
        $stmt = $pdo->prepare("INSERT INTO pesquisas_satisfacao (usuario_id, nota, sugestao) VALUES (?, ?, ?)");
        $stmt->execute([$usuario_id, $nota, $sugestao]);

        echo json_encode([
            'status' => 'sucesso',
            'mensagem' => 'Pesquisa enviada com sucesso! Agradecemos o seu feedback.'
        ]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao salvar pesquisa: ' . $e->getMessage()]);
    }
    exit();
}

echo json_encode(['status' => 'erro', 'mensagem' => 'Método inválido.']);
?>
