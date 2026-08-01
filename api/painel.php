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

$usuario_id = $_GET['usuario_id'] ?? $_POST['usuario_id'] ?? $_SESSION['usuario_id'] ?? null;

if (empty($usuario_id)) {
    $stmtTest = $pdo->prepare("SELECT id FROM usuarios LIMIT 1");
    $stmtTest->execute();
    $usuario_id = $stmtTest->fetchColumn();
}

if (empty($usuario_id)) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Nenhum usuário cadastrado.']);
    exit();
}

$_SESSION['usuario_id'] = $usuario_id;

$token_qr = renovarQrCode($pdo, $usuario_id);

$stmt = $pdo->prepare("SELECT id, nome, email, matricula, cpf, data_nascimento, saldo, qrcode_token FROM usuarios WHERE id = ?");
$stmt->execute([$usuario_id]);
$aluno = $stmt->fetch();

if (!$aluno) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Usuário não encontrado.']);
    exit();
}

$stmtCardapio = $pdo->prepare("SELECT * FROM cardapio WHERE data_cardapio = CURDATE()");
$stmtCardapio->execute();
$cardapio_hoje = $stmtCardapio->fetch();

if (!$cardapio_hoje) {
    $cardapio_hoje = [
        'prato_principal' => 'Strogonoff de Frango',
        'opcao_vegetariana' => 'Grão de Bico ao Curry',
        'guarnicao' => 'Batata Palha e Arroz Branco',
        'salada' => 'Alface, Tomate e Cenoura Ralada',
        'sobremesa' => 'Gelatina de Morango',
        'suco' => 'Suco de Laranja'
    ];
}

$stmtHist = $pdo->prepare("SELECT * FROM historico WHERE usuario_id = ? ORDER BY data_hora DESC LIMIT 15");
$stmtHist->execute([$usuario_id]);
$historico = $stmtHist->fetchAll();

// Calcula número de refeições consumidas no mês atual
$stmtRef = $pdo->prepare("SELECT COUNT(*) FROM historico WHERE usuario_id = ? AND tipo = 'consumo' AND MONTH(data_hora) = MONTH(CURDATE()) AND YEAR(data_hora) = YEAR(CURDATE())");
$stmtRef->execute([$usuario_id]);
$refeicoes_mes = intval($stmtRef->fetchColumn());

$nome_partes = explode(' ', trim($aluno['nome']));
$iniciais = strtoupper(substr($nome_partes[0], 0, 1) . (isset($nome_partes[1]) ? substr($nome_partes[1], 0, 1) : ''));
$primeiro_nome = $nome_partes[0];

$tickets_ativos = max(0, floor($aluno['saldo'] / 5.00));

$data_hora_atual = getDataHoraFormatadaPTBR();
$saudacao_atual = getSaudacaoAtual();

$payload_catraca = "IFMG-RU-ACCESS:" . $aluno['id'] . ":" . $token_qr;

echo json_encode([
    'status' => 'sucesso',
    'usuario' => [
        'id' => intval($aluno['id']),
        'nome' => $aluno['nome'],
        'primeiro_nome' => $primeiro_nome,
        'iniciais' => $iniciais,
        'email' => $aluno['email'],
        'matricula' => $aluno['matricula'],
        'saldo' => floatval($aluno['saldo']),
        'tickets_ativos' => $tickets_ativos,
        'refeicoes_mes' => $refeicoes_mes,
        'payload_catraca' => $payload_catraca,
        'qrcode_token' => $token_qr
    ],
    'data_hora_atual' => $data_hora_atual,
    'saudacao_atual' => $saudacao_atual,
    'cardapio_hoje' => $cardapio_hoje,
    'historico' => $historico
]);
?>
