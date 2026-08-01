<?php
session_start();
require_once '../config/db.php';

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

    $matricula = trim($input['matricula'] ?? '');
    $email = trim($input['email'] ?? '');

    if (empty($matricula) || empty($email)) {
        echo json_encode(['status' => 'erro', 'mensagem' => 'Informe a matrícula e o e-mail institucional.']);
        exit();
    }

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE matricula = ? AND email = ?");
    $stmt->execute([$matricula, $email]);
    $usuario = $stmt->fetch();

    if ($usuario) {
        // Simula o envio do código de recuperação por e-mail
        echo json_encode([
            'status' => 'sucesso',
            'mensagem' => 'Código de recuperação enviado com sucesso para o e-mail ' . $email
        ]);
    } else {
        echo json_encode([
            'status' => 'erro',
            'mensagem' => 'Matrícula ou e-mail institucional não encontrados.'
        ]);
    }
    exit();
}

echo json_encode(['status' => 'erro', 'mensagem' => 'Método inválido.']);
?>
