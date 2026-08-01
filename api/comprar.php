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

$input = json_decode(file_get_contents('php://input'), true);

$usuario_id = $input['usuario_id'] ?? $_SESSION['usuario_id'] ?? null;

if (empty($usuario_id)) {
    $stmtTest = $pdo->prepare("SELECT id FROM usuarios LIMIT 1");
    $stmtTest->execute();
    $usuario_id = $stmtTest->fetchColumn();
}

if (empty($usuario_id)) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Sessão expirada. Faça login novamente.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qtd_tickets = intval($input['qtd_tickets'] ?? 1);
    if ($qtd_tickets < 1) $qtd_tickets = 1;
    $valor_total = $qtd_tickets * 5.00;

    try {
        $pdo->beginTransaction();

        $stmtUpd = $pdo->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id = ?");
        $stmtUpd->execute([$valor_total, $usuario_id]);

        $stmtHist = $pdo->prepare("INSERT INTO historico (usuario_id, tipo, valor, descricao, data_hora) VALUES (?, 'compra', ?, ?, NOW())");
        $stmtHist->execute([$usuario_id, $valor_total, "Compra de {$qtd_tickets} ticket" . ($qtd_tickets > 1 ? 's' : '')]);

        $pdo->commit();

        $stmtU = $pdo->prepare("SELECT saldo FROM usuarios WHERE id = ?");
        $stmtU->execute([$usuario_id]);
        $novoSaldo = floatval($stmtU->fetchColumn());
        $ticketsAtivos = max(0, floor($novoSaldo / 5.00));

        echo json_encode([
            'status' => 'sucesso',
            'mensagem' => "Sucesso! {$qtd_tickets} ticket(s) adquirido(s) por R$ " . number_format($valor_total, 2, ',', '.') . ".",
            'novo_saldo' => $novoSaldo,
            'tickets_ativos' => $ticketsAtivos
        ]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao processar compra: ' . $e->getMessage()]);
    }
    exit();
}

echo json_encode(['status' => 'erro', 'mensagem' => 'Método inválido.']);
?>
