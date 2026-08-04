<?php
session_start();
require_once 'config/db.php';
require_once 'config/funcoes.php';

if (empty($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];

// Renova o token do QR Code a cada acesso para máxima segurança
$token_qr = renovarQrCode($pdo, $usuario_id);

// Busca dados atualizados do usuário
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$usuario_id]);
$aluno = $stmt->fetch();

// Busca o Cardápio do Dia no MySQL
$stmtCardapio = $pdo->prepare("SELECT * FROM cardapio WHERE data_cardapio = CURDATE()");
$stmtCardapio->execute();
$cardapio_hoje = $stmtCardapio->fetch();

// Busca Histórico de Compras e Utilização
$stmtHist = $pdo->prepare("SELECT * FROM historico WHERE usuario_id = ? ORDER BY data_hora DESC LIMIT 8");
$stmtHist->execute([$usuario_id]);
$historico = $stmtHist->fetchAll();

// URL que o QR Code representa (A catraca do IFMG lerá este conteúdo via leitor óptico)
$payload_catraca = "IFMG-RU-ACCESS:" . $aluno['id'] . ":" . $token_qr;
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="pt-br" lang="pt-br">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Painel do Estudante — RU IFMG</title>
    <link rel="stylesheet" type="text/css" href="css/estilo.css" />
    <!-- Biblioteca leve para desenhar o QR Code diretamente no navegador sem enviar dados a terceiros -->
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body>
    <div class="cabecalho">
        <h1>Olá, <?php echo htmlspecialchars(explode(' ', $aluno['nome'])[0]); ?>!</h1>
        <p>Matrícula: <?php echo htmlspecialchars($aluno['matricula']); ?></p>
    </div>

    <div class="container">
        <!-- VISUALIZAÇÃO DO SALDO -->
        <div class="saldo-card">
            <span>Saldo Disponível para Refeições:</span>
            <div class="saldo-valor">R$ <?php echo number_format($aluno['saldo'], 2, ',', '.'); ?></div>
            <a href="comprar_credito.php" class="btn" style="margin-top: 10px; background-color: #1976D2;">+ Comprar Créditos / Tickets</a>
        </div>

        <!-- ACESSO POR QR CODE -->
        <h2>Seu Ticket de Acesso (QR Code)</h2>
        <p style="font-size: 0.85em; text-align: center; color: #666;">Aproxime o smartphone do leitor óptico na catraca do restaurante.</p>
        <div class="qrcode-area">
            <div id="qrcode" style="display: flex; justify-content: center;"></div>
            <p style="font-size: 0.75em; margin-top: 10px; color: #999;">Token dinâmico gerado de forma segura.</p>
        </div>

        <!-- CONSULTA DO CARDÁPIO DO DIA -->
        <div class="cardapio-box">
            <h3 style="color: #F57F17; margin-bottom: 5px;">🍽️ Cardápio de Hoje (IFMG Ouro Preto)</h3>
            <?php if ($cardapio_hoje): ?>
                <ul>
                    <li><strong>Principal:</strong> <?php echo htmlspecialchars($cardapio_hoje['prato_principal']); ?></li>
                    <li><strong>Opção Veg.:</strong> <?php echo htmlspecialchars($cardapio_hoje['opcao_vegetariana']); ?></li>
                    <li><strong>Guarnição:</strong> <?php echo htmlspecialchars($cardapio_hoje['guarnicao']); ?></li>
                    <li><strong>Salada:</strong> <?php echo htmlspecialchars($cardapio_hoje['salada']); ?></li>
                    <li><strong>Sobremesa:</strong> <?php echo htmlspecialchars($cardapio_hoje['sobremesa']); ?></li>
                    <li><strong>Suco:</strong> <?php echo htmlspecialchars($cardapio_hoje['suco']); ?></li>
                </ul>
            <?php else: ?>
                <p>O cardapio de hoje ainda não foi atualizado pela Nutrição.</p>
            <?php endif; ?>
        </div>

        <!-- HISTÓRICO DE COMPRA E UTILIZAÇÃO -->
        <h3>Histórico Recente</h3>
        <ul class="historico-list">
            <?php if (count($historico) > 0): ?>
                <?php foreach ($historico as $item): ?>
                    <li class="historico-item">
                        <span>
                            <strong><?php echo htmlspecialchars($item['descricao']); ?></strong><br />
                            <small style="color: #888;"><?php echo date('d/m/Y H:i', strtotime($item['data_hora'])); ?></small>
                        </span>
                        <span class="<?php echo $item['tipo']; ?>">
                            <?php echo ($item['tipo'] === 'compra' ? '+' : '-') . ' R$ ' . number_format($item['valor'], 2, ',', '.'); ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            <?php else: ?>
                <li style="text-align: center; color: #888; padding: 15px;">Nenhuma movimentação registrada.</li>
            <?php endif; ?>
        </ul>

        <form action="logout.php" method="post" style="margin-top: 20px;">
            <button type="submit" class="btn btn-danger">Sair do Sistema</button>
        </form>
    </div>

    <!-- Script de Geração Visual do QR Code no Smartphone -->
    <script type="text/javascript">
    //<![CDATA[
        new QRCode(document.getElementById("qrcode"), {
            text: "<?php echo $payload_catraca; ?>",
            width: 180,
            height: 180,
            colorDark : "#2E7D32",
            colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.H
        });
    //]]>
    </script>
</body>
</html>
