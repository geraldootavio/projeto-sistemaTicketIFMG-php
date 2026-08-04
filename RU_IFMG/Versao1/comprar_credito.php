<?php
session_start();
require_once 'config/db.php';

if (empty($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];
$msg_sucesso = '';
$msg_erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valor = floatval($_POST['valor'] ?? 0);

    if ($valor >= 3.00) { // Valor mínimo hipotético da refeição
        try {
            $pdo->beginTransaction();

            // Adiciona saldo
            $stmt = $pdo->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id = ?");
            $stmt->execute([$valor, $usuario_id]);

            // Grava histórico de compra
            $stmtHist = $pdo->prepare("INSERT INTO historico (usuario_id, tipo, valor, descricao) VALUES (?, 'compra', ?, 'Compra Online de Crédito (PIX/Cartão)')");
            $stmtHist->execute([$usuario_id, $valor]);

            $pdo->commit();
            $msg_sucesso = "Créditos no valor de R$ " . number_format($valor, 2, ',', '.') . " adicionados com sucesso!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg_erro = "Erro ao processar compra. Tente novamente.";
        }
    } else {
        $msg_erro = "O valor mínimo para recarga de tickets é R$ 3,00.";
    }
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="pt-br" lang="pt-br">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Comprar Tickets — RU IFMG</title>
    <link rel="stylesheet" type="text/css" href="css/estilo.css" />
</head>
<body>
    <div class="cabecalho">
        <h1>Recarga de Saldo</h1>
        <p>Adquira tickets para o Restaurante Universitário</p>
    </div>

    <div class="container">
        <?php if (!empty($msg_sucesso)): ?>
            <div class="alerta alerta-sucesso"><?php echo htmlspecialchars($msg_sucesso); ?></div>
        <?php endif; ?>
        <?php if (!empty($msg_erro)): ?>
            <div class="alerta alerta-erro"><?php echo htmlspecialchars($msg_erro); ?></div>
        <?php endif; ?>

        <form action="comprar_credito.php" method="post">
            <div class="form-group">
                <label for="valor">Selecione ou digite o valor da recarga (R$):</label>
                <select name="valor" id="valor" class="form-control">
                    <option value="3.50">1 Ticket Refeição Aluno — R$ 3,50</option>
                    <option value="17.50">5 Tickets Refeição — R$ 17,50</option>
                    <option value="35.00">10 Tickets Refeição — R$ 35,00</option>
                    <option value="50.00">Recarga Livre — R$ 50,00</option>
                </select>
            </div>

            <button type="submit" class="btn" style="background-color: #1976D2;">Confirmar Pagamento e Recarga</button>
        </form>

        <a href="painel.php" class="btn" style="margin-top: 15px; background-color: #777;">&larr; Voltar ao Painel</a>
    </div>
</body>
</html>
