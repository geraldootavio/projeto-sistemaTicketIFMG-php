<?php
require_once 'config/db.php';

$sucesso = false;
$erro = '';

// Descriptografa o ID vindo da URL do SMS
$usuario_id = isset($_GET['u']) ? intval(base64_decode(urldecode($_GET['u']))) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario_id = intval($_POST['usuario_id'] ?? 0);
    $nota = intval($_POST['nota'] ?? 5);
    $sugestao = trim($_POST['sugestao'] ?? '');

    if ($usuario_id > 0 && $nota >= 1 && $nota <= 5) {
        $stmt = $pdo->prepare("INSERT INTO pesquisas_satisfacao (usuario_id, nota, sugestao) VALUES (?, ?, ?)");
        $stmt->execute([$usuario_id, $nota, $sugestao]);
        $sucesso = true;
    } else {
        $erro = "Por favor, selecione uma nota de avaliação de 1 a 5 estrelas.";
    }
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="pt-br" lang="pt-br">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Pesquisa de Satisfação — RU IFMG Ouro Preto</title>
    <link rel="stylesheet" type="text/css" href="css/estilo.css" />
</head>
<body>
    <div class="cabecalho">
        <h1>Avaliação do RU</h1>
        <p>Sua opinião melhora a qualidade de nossa alimentação!</p>
    </div>

    <div class="container">
        <?php if ($sucesso): ?>
            <div class="alerta alerta-sucesso">
                <h3>Obrigado pelo retorno! 🥗</h3>
                <p>Sua avaliação e sugestão foram enviadas à equipe de Nutrição do IFMG Campus Ouro Preto.</p>
            </div>
            <a href="index.php" class="btn">&larr; Ir para a Página Inicial</a>
        <?php else: ?>

            <?php if (!empty($erro)): ?>
                <div class="alerta alerta-erro"><?php echo htmlspecialchars($erro); ?></div>
            <?php endif; ?>

            <form action="pesquisa.php" method="post">
                <input type="hidden" name="usuario_id" value="<?php echo $usuario_id; ?>" />

                <div class="form-group">
                    <label>Como você avalia a refeição de hoje?</label>
                    <div style="font-size: 1.2em; text-align: center; margin: 15px 0;">
                        <input type="radio" name="nota" value="5" id="n5" checked="checked" /> <label for="n5" style="display:inline;">⭐⭐⭐⭐⭐ (Excelente)</label><br />
                        <input type="radio" name="nota" value="4" id="n4" /> <label for="n4" style="display:inline;">⭐⭐⭐⭐ (Boa)</label><br />
                        <input type="radio" name="nota" value="3" id="n3" /> <label for="n3" style="display:inline;">⭐⭐⭐ (Regular)</label><br />
                        <input type="radio" name="nota" value="2" id="n2" /> <label for="n2" style="display:inline;">⭐⭐ (Ruim)</label><br />
                        <input type="radio" name="nota" value="1" id="n1" /> <label for="n1" style="display:inline;">⭐ (Péssima)</label>
                    </div>
                </div>

                <div class="form-group">
                    <label for="sugestao">Sugestões de Alimentos e Bebidas para os próximos cardápios:</label>
                    <textarea id="sugestao" name="sugestao" class="form-control" rows="4" placeholder="Ex: Gostaria que houvesse mais opções de sucos naturais ou purê de batatas..."></textarea>
                </div>

                <button type="submit" class="btn" style="background-color: #F57F17;">Enviar Avaliação</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
