<?php
require_once 'config/db.php';

$sucesso = false;
$erro = '';

$usuario_id = isset($_GET['u']) ? intval(base64_decode(urldecode($_GET['u']))) : 0;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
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
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Pesquisa de Satisfação — RU IFMG Ouro Preto</title>
    <link rel="stylesheet" type="text/css" href="css/estilo.css" />
</head>
<body>
    <div class="auth-wrapper">
        <div class="brand-header">
            <div class="logo-badge">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 2v6a3 3 0 0 1-3 3 3 3 0 0 1-3-3V2"></path>
                    <path d="M15 2v16"></path>
                    <path d="M7 2v10a2 2 0 0 0 2 2 2 2 0 0 0 2-2V2"></path>
                    <path d="M9 2v20"></path>
                </svg>
            </div>
            <h1 class="brand-title">Avaliação do RU</h1>
            <p class="brand-subtitle">Sua opinião melhora a qualidade da nossa alimentação!</p>
        </div>

        <div class="auth-card">
            <?php if ($sucesso): ?>
                <div class="alerta alerta-sucesso">
                    <h3 style="margin-bottom: 0.5rem;">Obrigado pelo retorno! 🥗</h3>
                    <p>Sua avaliação foi enviada com sucesso à equipe de Nutrição do IFMG Campus Ouro Preto.</p>
                </div>
                <a href="painel.php" class="btn-primary" style="display: block; text-align: center; text-decoration: none;">Voltar ao Painel</a>
            <?php else: ?>

                <?php if (!empty($erro)): ?>
                    <div class="alerta alerta-erro"><?php echo htmlspecialchars($erro); ?></div>
                <?php endif; ?>

                <form action="pesquisa.php" method="post">
                    <input type="hidden" name="usuario_id" value="<?php echo $usuario_id; ?>" />

                    <div class="form-group">
                        <label class="form-label">Como você avalia a refeição de hoje?</label>
                        <div style="font-size: 1.3rem; margin: 1rem 0; display: flex; gap: 0.5rem; justify-content: center; cursor: pointer;">
                            <label><input type="radio" name="nota" value="5" checked /> ⭐⭐⭐⭐⭐ (Excelente)</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="sugestao" class="form-label">Sugestões de Alimentos e Bebidas:</label>
                        <textarea id="sugestao" name="sugestao" class="form-control" rows="4" placeholder="Ex: Gostaria que houvesse mais opções de sucos naturais..."></textarea>
                    </div>

                    <button type="submit" class="btn-primary">Enviar Avaliação</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
