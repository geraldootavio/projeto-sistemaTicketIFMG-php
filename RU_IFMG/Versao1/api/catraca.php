<?php
require_once '../config/db.php';
require_once '../config/funcoes.php';

header('Content-Type: application/json; charset=UTF-8');

// O leitor óptico da catraca envia a string do QR Code via POST
$payload = $_POST['qrcode_payload'] ?? '';

// Exemplo de teste manual pela URL: catraca.php?teste_id=1
if (isset($_GET['teste_id'])) {
    $stmtT = $pdo->prepare("SELECT id, qrcode_token FROM usuarios WHERE id = ?");
    $stmtT->execute([$_GET['teste_id']]);
    $uT = $stmtT->fetch();
    if ($uT) $payload = "IFMG-RU-ACCESS:" . $uT['id'] . ":" . $uT['qrcode_token'];
}

$partes = explode(':', $payload);
if (count($partes) !== 3 || $partes[0] !== 'IFMG-RU-ACCESS') {
    echo json_encode(['status' => 'erro', 'mensagem' => 'QR Code inválido ou não reconhecido.']);
    exit();
}

$usuario_id = intval($partes[1]);
$token = $partes[2];

try {
    $pdo->beginTransaction();

    // Valida Token e Saldo no MySQL
    $stmt = $pdo->prepare("SELECT id, nome, telefone, saldo FROM usuarios WHERE id = ? AND qrcode_token = ? FOR UPDATE");
    $stmt->execute([$usuario_id, $token]);
    $aluno = $stmt->fetch();

    if (!$aluno) {
        throw new Exception("QR Code expirado ou clonado! Solicite a atualização da tela.");
    }

    $valor_refeicao = 3.50; // Valor fixo do ticket refeição no IFMG

    if ($aluno['saldo'] < $valor_refeicao) {
        throw new Exception("Saldo insuficiente! Saldo atual: R$ " . number_format($aluno['saldo'], 2, ',', '.'));
    }

    // Debita o saldo
    $stmtDebito = $pdo->prepare("UPDATE usuarios SET saldo = saldo - ? WHERE id = ?");
    $stmtDebito->execute([$valor_refeicao, $usuario_id]);

    // Grava histórico de utilização
    $stmtHist = $pdo->prepare("INSERT INTO historico (usuario_id, tipo, valor, descricao) VALUES (?, 'consumo', ?, 'Acesso ao Refeitório (Refeição do Dia)')");
    $stmtHist->execute([$usuario_id, $valor_refeicao]);

    // Invalida o QR Code após o uso para impedir reaproveitamento
    renovarQrCode($pdo, $usuario_id);

    // DISPARO AUTOMÁTICO DO SMS COM PESQUISA DE SATISFAÇÃO
    dispararSmsPesquisa($aluno['telefone'], explode(' ', $aluno['nome'])[0], $usuario_id);

    $pdo->commit();

    echo json_encode([
        'status' => 'sucesso',
        'mensagem' => 'Catraca Liberada! Bom apetite, ' . $aluno['nome'],
        'sms_enviado' => true
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['status' => 'erro', 'mensagem' => $e->getMessage()]);
}
?>
