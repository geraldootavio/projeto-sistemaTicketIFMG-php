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

$action = $_GET['action'] ?? 'check';

if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $login_input = trim($input['matricula'] ?? $input['email'] ?? '');
    $senha = $input['senha'] ?? '';

    if (empty($login_input) || empty($senha)) {
        echo json_encode(['status' => 'erro', 'mensagem' => 'Informe a matrícula/e-mail e a senha.']);
        exit();
    }

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE matricula = ? OR email = ?");
    $stmt->execute([$login_input, $login_input]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        echo json_encode(['status' => 'erro', 'mensagem' => 'Conta não encontrada. Crie uma conta antes de entrar.']);
        exit();
    }

    if (password_verify($senha, $usuario['senha']) || $senha === $usuario['senha']) {
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['nome'] = $usuario['nome'];

        unset($usuario['senha']);
        echo json_encode([
            'status' => 'sucesso',
            'mensagem' => 'Login realizado com sucesso!',
            'usuario' => $usuario
        ]);
    } else {
        echo json_encode(['status' => 'erro', 'mensagem' => 'Senha incorreta!']);
    }
    exit();
}

if ($action === 'logout') {
    session_destroy();
    echo json_encode(['status' => 'sucesso', 'mensagem' => 'Sessão encerrada com sucesso.']);
    exit();
}

$usuario_id = $_GET['usuario_id'] ?? $_SESSION['usuario_id'] ?? null;

if ($usuario_id) {
    $stmt = $pdo->prepare("SELECT id, nome, email, matricula, cpf, data_nascimento, saldo, qrcode_token FROM usuarios WHERE id = ?");
    $stmt->execute([$usuario_id]);
    $user = $stmt->fetch();

    if ($user) {
        echo json_encode(['status' => 'sucesso', 'autenticado' => true, 'usuario' => $user]);
        exit();
    }
}

echo json_encode(['status' => 'sucesso', 'autenticado' => false]);
?>
