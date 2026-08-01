<?php
session_start();
require_once '../config/db.php';
require_once '../config/funcoes.php';

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    $nome = trim($input['nome'] ?? 'Matheus Carvalho Ribeiro');
    $matricula = trim($input['matricula'] ?? '202310045');
    $cpf = trim($input['cpf'] ?? '000.000.000-00');
    $email = trim($input['email'] ?? 'matheus@aluno.ifmg.edu.br');
    $nascimento = trim($input['data_nascimento'] ?? '2001-05-15');
    $senha = $input['senha'] ?? '123456';

    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, matricula, cpf, data_nascimento, senha, saldo, qrcode_token) VALUES (?, ?, ?, ?, ?, ?, 0.00, ?)");
        $token = bin2hex(random_bytes(16));
        $stmt->execute([$nome, $email, $matricula, $cpf, $nascimento, $senha_hash, $token]);

        $novo_id = $pdo->lastInsertId();
        $_SESSION['usuario_id'] = $novo_id;
        $_SESSION['nome'] = $nome;

        $stmtU = $pdo->prepare("SELECT id, nome, email, matricula, cpf, data_nascimento, saldo, qrcode_token FROM usuarios WHERE id = ?");
        $stmtU->execute([$novo_id]);
        $usuarioCriado = $stmtU->fetch();

        echo json_encode([
            'status' => 'sucesso',
            'mensagem' => 'Cadastro realizado com sucesso!',
            'usuario' => $usuarioCriado
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $stmtEx = $pdo->prepare("SELECT id, nome, email, matricula, cpf, data_nascimento, saldo, qrcode_token FROM usuarios WHERE matricula = ? OR email = ?");
            $stmtEx->execute([$matricula, $email]);
            $usuarioEx = $stmtEx->fetch();
            $_SESSION['usuario_id'] = $usuarioEx['id'];
            echo json_encode([
                'status' => 'sucesso',
                'mensagem' => 'Usuário conectado com sucesso!',
                'usuario' => $usuarioEx
            ]);
        } else {
            echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao cadastrar: ' . $e->getMessage()]);
        }
    }
    exit();
}

echo json_encode(['status' => 'erro', 'mensagem' => 'Método inválido.']);
?>
