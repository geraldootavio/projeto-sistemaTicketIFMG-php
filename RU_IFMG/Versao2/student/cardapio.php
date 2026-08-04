<?php
/**
 * Pacote: student/cardapio.php
 * Cardápio do Dia e Avaliações de Alunos
 */

require_once __DIR__ . '/../config/config.php';
check_auth();
$user = get_logged_user();
$activePage = 'cardapio';

$db = getDB();
$tipo = $_GET['refeicao'] ?? 'almoco';
if (!in_array($tipo, ['almoco', 'jantar'])) $tipo = 'almoco';

$stmt = $db->prepare("SELECT * FROM cardapio WHERE refeicao = ? ORDER BY data_ref DESC LIMIT 1");
$stmt->execute([$tipo]);
$cardapio = $stmt->fetch();

if (!$cardapio) {
    $cardapio = [
        'dia_semana' => 'Quinta-feira',
        'data_ref' => date('Y-m-d'),
        'prato_principal' => 'Frango Grelhado ao Molho de Ervas',
        'guarnicao' => 'Batata Assada com Alecrim',
        'salada' => 'Alface, Tomate e Cenoura Ralada',
        'arroz' => 'Arroz Integral e Branco',
        'feijao' => 'Feijão Carioca',
        'sobremesa' => 'Mousse de Maracujá',
        'suco' => 'Laranja',
        'vegano' => 'Berinjela Grelhada com Tahine',
        'kcal' => 780,
        'proteinas' => '38g',
        'carboidratos' => '95g',
        'gorduras' => '22g',
        'fibras' => '12g'
    ];
}

$evalSuccess = false;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['estrelas'])) {
    $estrelas = (int)$_POST['estrelas'];
    if ($estrelas >= 1 && $estrelas <= 5) {
        $stmtEval = $db->prepare("INSERT INTO avaliacoes (usuario_id, refeicao, estrelas) VALUES (?, ?, ?)");
        $stmtEval->execute([$user['id'], $tipo, $estrelas]);
        $evalSuccess = true;
    }
}

$sugSuccess = false;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['sugestao_texto'])) {
    $texto = sanitize($_POST['sugestao_texto']);
    if (!empty($texto)) {
        $stmtSug = $db->prepare("INSERT INTO sugestoes (usuario_id, texto) VALUES (?, ?)");
        $stmtSug->execute([$user['id'], $texto]);
        $sugSuccess = true;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cardápio do Dia · RU IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
  <style>
    .star-btn {
      background: none; border: none; font-size: 28px; color: var(--text-dark); cursor: pointer; transition: color 0.15s;
    }
    .star-btn:hover { color: var(--accent-amber); }
  </style>
</head>
<body>
  <div class="app-container">
    <?php include __DIR__ . '/../components/sidebar.php'; ?>

    <main class="main-content" style="max-width:700px;">
      <div style="margin-bottom: 24px;">
        <h1 class="page-title">Cardápio do Dia</h1>
        <p class="page-sub"><?= htmlspecialchars($cardapio['dia_semana']) ?>, <?= date('d/m/Y', strtotime($cardapio['data_ref'])) ?></p>
      </div>

      <div style="display:inline-flex; gap:8px; background:var(--bg-card); border:1px solid var(--border-color); border-radius:12px; padding:4px; margin-bottom:20px;">
        <a href="cardapio.php?refeicao=almoco" class="btn <?= $tipo === 'almoco' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size:12px; padding:8px 16px;">
          Almoço · 11h–13h30
        </a>
        <a href="cardapio.php?refeicao=jantar" class="btn <?= $tipo === 'jantar' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size:12px; padding:8px 16px;">
          Jantar · 17h30–19h30
        </a>
      </div>

      <div class="card" style="margin-bottom:20px; padding:0; overflow:hidden;">
        <?php
        $itens = [
          'Prato Principal' => $cardapio['prato_principal'],
          'Guarnição' => $cardapio['guarnicao'],
          'Salada' => $cardapio['salada'],
          'Arroz/Feijão' => $cardapio['arroz'] . ' · ' . $cardapio['feijao'],
          'Sobremesa' => $cardapio['sobremesa'],
          'Suco Natural' => $cardapio['suco'],
          'Opção Vegana' => $cardapio['vegano'],
        ];
        foreach ($itens as $lbl => $val):
        ?>
          <div style="display:flex; align-items:flex-start; gap:16px; padding:14px 20px; border-bottom:1px solid var(--border-color);">
            <span style="font-size:12px; font-weight:600; color:var(--text-muted); width:120px; flex-shrink:0;"><?= $lbl ?></span>
            <span style="font-size:14px; color:var(--text-main); font-weight:500;"><?= htmlspecialchars($val) ?></span>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="card" style="margin-bottom:20px;">
        <h3 style="font-size:14px; font-weight:700; margin-bottom:16px;">Informação Nutricional Estimada</h3>
        <div style="display:grid; grid-template-columns:repeat(5, 1fr); gap:8px; text-align:center;">
          <div>
            <div style="font-size:18px;">🔥</div>
            <div style="font-size:14px; font-weight:800; color:var(--text-main);"><?= $cardapio['kcal'] ?> kcal</div>
            <div style="font-size:10px; color:var(--text-muted);">Calorias</div>
          </div>
          <div>
            <div style="font-size:18px;">📈</div>
            <div style="font-size:14px; font-weight:800; color:var(--text-main);"><?= $cardapio['proteinas'] ?></div>
            <div style="font-size:10px; color:var(--text-muted);">Proteínas</div>
          </div>
          <div>
            <div style="font-size:18px;">🌾</div>
            <div style="font-size:14px; font-weight:800; color:var(--text-main);"><?= $cardapio['carboidratos'] ?></div>
            <div style="font-size:10px; color:var(--text-muted);">Carboidratos</div>
          </div>
          <div>
            <div style="font-size:18px;">💧</div>
            <div style="font-size:14px; font-weight:800; color:var(--text-main);"><?= $cardapio['gorduras'] ?></div>
            <div style="font-size:10px; color:var(--text-muted);">Gorduras</div>
          </div>
          <div>
            <div style="font-size:18px;">🍃</div>
            <div style="font-size:14px; font-weight:800; color:var(--text-main);"><?= $cardapio['fibras'] ?></div>
            <div style="font-size:10px; color:var(--text-muted);">Fibras</div>
          </div>
        </div>
      </div>

      <div class="card" style="margin-bottom:20px;">
        <h3 style="font-size:14px; font-weight:700; margin-bottom:4px;">Avalie o cardápio de hoje</h3>
        <p style="font-size:12px; color:var(--text-muted); margin-bottom:12px;">Sua avaliação nos ajuda a melhorar!</p>

        <?php if ($evalSuccess): ?>
          <div class="alert alert-green">✓ Obrigado pela sua avaliação!</div>
        <?php else: ?>
          <form method="POST" action="cardapio.php?refeicao=<?= $tipo ?>" style="display:flex; align-items:center; gap:12px;">
            <div style="display:flex; gap:4px;">
              <?php for ($s = 1; $s <= 5; $s++): ?>
                <button type="submit" name="estrelas" value="<?= $s ?>" class="star-btn">★</button>
              <?php endfor; ?>
            </div>
            <span style="font-size:12px; color:var(--text-muted);">Clique nas estrelas para votar</span>
          </form>
        <?php endif; ?>
      </div>

      <div class="card">
        <h3 style="font-size:14px; font-weight:700; margin-bottom:4px;">Sugestão de cardápio</h3>
        <p style="font-size:12px; color:var(--text-muted); margin-bottom:12px;">Envie suas ideias para a cozinha!</p>

        <?php if ($sugSuccess): ?>
          <div class="alert alert-green">✓ Sugestão enviada com sucesso!</div>
        <?php else: ?>
          <form method="POST" action="cardapio.php?refeicao=<?= $tipo ?>">
            <div class="form-group">
              <textarea name="sugestao_texto" rows="3" placeholder="Ex: Gostaria de ver mais opções..." class="form-control" style="resize:none;" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary" style="float:right;">Enviar Sugestão</button>
          </form>
        <?php endif; ?>
      </div>
    </main>
  </div>
</body>
</html>
