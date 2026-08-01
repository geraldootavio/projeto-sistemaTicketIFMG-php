<?php
session_start();
require_once 'config/db.php';
require_once 'config/funcoes.php';

// Auto-login test user ID 1 if session is empty for smooth demo/testing
if (empty($_SESSION['usuario_id'])) {
    $stmtTest = $pdo->prepare("SELECT * FROM usuarios LIMIT 1");
    $stmtTest->execute();
    $testUser = $stmtTest->fetch();
    if ($testUser) {
        $_SESSION['usuario_id'] = $testUser['id'];
        $_SESSION['nome'] = $testUser['nome'];
    } else {
        header("Location: index.php");
        exit();
    }
}

$usuario_id = $_SESSION['usuario_id'];

// Renova token do QR Code para segurança
$token_qr = renovarQrCode($pdo, $usuario_id);

// Busca dados atualizados do aluno
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$usuario_id]);
$aluno = $stmt->fetch();

if (!$aluno) {
    header("Location: index.php");
    exit();
}

// Processa compra de tickets se enviado formulário
$msg_compra = '';
$erro_compra = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action_comprar_ticket'])) {
    $qtd_tickets = intval($_POST['qtd_tickets'] ?? 1);
    if ($qtd_tickets < 1) $qtd_tickets = 1;
    $valor_total = $qtd_tickets * 5.00;

    try {
        $pdo->beginTransaction();

        $stmtUpd = $pdo->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id = ?");
        $stmtUpd->execute([$valor_total, $usuario_id]);

        $stmtHist = $pdo->prepare("INSERT INTO historico (usuario_id, tipo, valor, descricao, data_hora) VALUES (?, 'compra', ?, ?, NOW())");
        $stmtHist->execute([$usuario_id, $valor_total, "Compra de {$qtd_tickets} ticket" . ($qtd_tickets > 1 ? 's' : '')]);

        $pdo->commit();

        // Recarrega saldo atualizado
        $aluno['saldo'] += $valor_total;
        $msg_compra = "Sucesso! {$qtd_tickets} ticket(s) adquirido(s) por R$ " . number_format($valor_total, 2, ',', '.') . ".";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $erro_compra = "Erro ao processar compra: " . $e->getMessage();
    }
}

// Processa avaliação do cardápio se enviado
$msg_avaliacao = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action_avaliar_cardapio'])) {
    $nota = intval($_POST['nota'] ?? 5);
    $stmtAval = $pdo->prepare("INSERT INTO pesquisas_satisfacao (usuario_id, nota, sugestao) VALUES (?, ?, 'Avaliação enviada pelo painel')");
    $stmtAval->execute([$usuario_id, $nota]);
    $msg_avaliacao = "Obrigado pela sua avaliação!";
}

// Busca Cardápio do Dia no MySQL
$stmtCardapio = $pdo->prepare("SELECT * FROM cardapio WHERE data_cardapio = CURDATE()");
$stmtCardapio->execute();
$cardapio_hoje = $stmtCardapio->fetch();

// Dados de backup caso o cardápio do dia não esteja no banco
if (!$cardapio_hoje) {
    $cardapio_hoje = [
        'prato_principal' => 'Frango Grelhado ao Molho de Ervas',
        'opcao_vegetariana' => 'Berinjela Grelhada com Tahine',
        'guarnicao' => 'Batata Assada com Alecrim',
        'salada' => 'Alface, Tomate e Cenoura Ralada',
        'sobremesa' => 'Mousse de Maracujá',
        'suco' => 'Laranja'
    ];
}

// Busca Histórico Recente
$stmtHist = $pdo->prepare("SELECT * FROM historico WHERE usuario_id = ? ORDER BY data_hora DESC LIMIT 10");
$stmtHist->execute([$usuario_id]);
$historico = $stmtHist->fetchAll();

// Gera iniciais para o Avatar Circle
$nome_partes = explode(' ', trim($aluno['nome']));
$iniciais = strtoupper(substr($nome_partes[0], 0, 1) . (isset($nome_partes[1]) ? substr($nome_partes[1], 0, 1) : ''));
$primeiro_nome = $nome_partes[0];

// Página ativa na navegação
$page = $_GET['page'] ?? 'inicio';

// URL payload do QR Code para a catraca
$payload_catraca = "IFMG-RU-ACCESS:" . $aluno['id'] . ":" . $token_qr;

// Cálculo de tickets ativos (Preço por ticket: R$ 5,00)
$tickets_ativos = max(0, floor($aluno['saldo'] / 5.00));

// Data, hora e saudação dinâmicas do dia atual
$data_hora_atual = getDataHoraFormatadaPTBR();
$saudacao_atual = getSaudacaoAtual();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Painel do Estudante — RU IFMG</title>
    <link rel="stylesheet" type="text/css" href="css/estilo.css" />
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body>
    <div class="app-container">
        <!-- SIDEBAR (Navegação Esquerda) -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <div class="logo-badge">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 2v6a3 3 0 0 1-3 3 3 3 0 0 1-3-3V2"></path>
                        <path d="M15 2v16"></path>
                        <path d="M7 2v10a2 2 0 0 0 2 2 2 2 0 0 0 2-2V2"></path>
                        <path d="M9 2v20"></path>
                    </svg>
                </div>
                <div class="sidebar-brand-text">
                    <h1>RU - IFMG</h1>
                    <span>Campus Ouro Preto</span>
                </div>
            </div>

            <div class="sidebar-user">
                <div class="avatar-circle"><?php echo htmlspecialchars($iniciais); ?></div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($aluno['nome']); ?></div>
                    <div class="user-meta">Matrícula <?php echo htmlspecialchars($aluno['matricula']); ?></div>
                </div>
            </div>

            <ul class="nav-menu">
                <li class="nav-item <?php echo $page === 'inicio' ? 'active' : ''; ?>">
                    <a href="painel.php?page=inicio">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                        Início
                    </a>
                </li>
                <li class="nav-item <?php echo $page === 'comprar' ? 'active' : ''; ?>">
                    <a href="painel.php?page=comprar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"></rect><path d="M12 12h.01"></path><path d="M17 12h.01"></path><path d="M7 12h.01"></path></svg>
                        Comprar Ticket
                    </a>
                </li>
                <li class="nav-item <?php echo $page === 'cardapio' ? 'active' : ''; ?>">
                    <a href="painel.php?page=cardapio">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2v6a3 3 0 0 1-3 3 3 3 0 0 1-3-3V2"></path><path d="M15 2v16"></path><path d="M7 2v10a2 2 0 0 0 2 2 2 2 0 0 0 2-2V2"></path><path d="M9 2v20"></path></svg>
                        Cardápio do Dia
                    </a>
                </li>
                <li class="nav-item <?php echo $page === 'historico' ? 'active' : ''; ?>">
                    <a href="painel.php?page=historico">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        Histórico
                    </a>
                </li>
                <li class="nav-item <?php echo $page === 'saldo' ? 'active' : ''; ?>">
                    <a href="painel.php?page=saldo">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                        Meu Saldo
                    </a>
                </li>

            </ul>

            <div class="sidebar-balance-widget">
                <div class="sidebar-balance-label">Saldo disponível</div>
                <div class="sidebar-balance-val">R$ <?php echo number_format($aluno['saldo'], 2, ',', '.'); ?></div>
                <div class="sidebar-balance-sub"><?php echo $tickets_ativos; ?> ticket<?php echo $tickets_ativos != 1 ? 's' : ''; ?> ativo<?php echo $tickets_ativos != 1 ? 's' : ''; ?></div>
            </div>

            <form action="logout.php" method="post">
                <button type="submit" class="sidebar-logout">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    Sair
                </button>
            </form>
        </aside>

        <!-- ÁREA PRINCIPAL -->
        <main class="main-content">

            <?php if ($page === 'inicio'): ?>
                <!-- SCREENSHOT 3: INÍCIO / DASHBOARD -->
                <header class="main-header">
                    <h2 class="greeting-title"><?php echo $saudacao_atual; ?>, <?php echo htmlspecialchars($primeiro_nome); ?>!</h2>
                    <div class="greeting-date greeting-date-live"><?php echo $data_hora_atual; ?></div>
                </header>

                <!-- STATS GRID (4 CARDS) -->
                <section class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <span class="stat-label">SALDO</span>
                            <div class="stat-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
                            </div>
                        </div>
                        <div class="stat-value">R$ <?php echo number_format($aluno['saldo'], 2, ',', '.'); ?></div>
                        <div class="stat-subtext">em créditos</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <span class="stat-label">TICKETS ATIVOS</span>
                            <div class="stat-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 5v2"></path><path d="M15 11v2"></path><path d="M15 17v2"></path><path d="M5 5h14a2 2 0 0 1 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3a2 2 0 0 0 0-4V7a2 2 0 0 1 2-2z"></path></svg>
                            </div>
                        </div>
                        <div class="stat-value"><?php echo $tickets_ativos; ?></div>
                        <div class="stat-subtext">prontos para uso</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <span class="stat-label">REFEIÇÕES NO MÊS</span>
                            <div class="stat-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2v6a3 3 0 0 1-3 3 3 3 0 0 1-3-3V2"></path><path d="M15 2v16"></path><path d="M7 2v10a2 2 0 0 0 2 2 2 2 0 0 0 2-2V2"></path><path d="M9 2v20"></path></svg>
                            </div>
                        </div>
                        <div class="stat-value">14</div>
                        <div class="stat-subtext">julho/2026</div>
                    </div>


                </section>

                <!-- MIDDLE GRID (Gráfico + Ações Rápidas) -->
                <section class="middle-grid">
                    <div class="card-box">
                        <div class="card-box-header">
                            <div>
                                <h3 class="card-box-title">Refeições por semana</h3>
                                <div class="card-box-subtitle">Julho de 2026</div>
                            </div>
                            <span class="badge-pill">+14% vs junho</span>
                        </div>

                        <div class="chart-container">
                            <svg width="100%" height="100%" viewBox="0 0 500 150" preserveAspectRatio="none">
                                <defs>
                                    <linearGradient id="chartGrad" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#10b981" stop-opacity="0.3" />
                                        <stop offset="100%" stop-color="#10b981" stop-opacity="0.0" />
                                    </linearGradient>
                                </defs>
                                <!-- Preenchimento com gradiente suave -->
                                <path d="M 30,95 Q 160,25 280,75 T 470,30 L 470,140 L 30,140 Z" fill="url(#chartGrad)" />
                                <!-- Linha da curva verde neon -->
                                <path d="M 30,95 Q 160,25 280,75 T 470,30" fill="none" stroke="#10b981" stroke-width="3" stroke-linecap="round" />
                                <!-- Pontos de Dados -->
                                <circle cx="30" cy="95" r="4" fill="#10b981" />
                                <circle cx="170" cy="40" r="4" fill="#10b981" />
                                <circle cx="310" cy="72" r="4" fill="#10b981" />
                                <circle cx="470" cy="30" r="4" fill="#10b981" />

                                <!-- Rotulos dos eixos -->
                                <text x="30" y="145" fill="#8ca495" font-size="11" text-anchor="middle">Sem 1</text>
                                <text x="170" y="145" fill="#8ca495" font-size="11" text-anchor="middle">Sem 2</text>
                                <text x="310" y="145" fill="#8ca495" font-size="11" text-anchor="middle">Sem 3</text>
                                <text x="470" y="145" fill="#8ca495" font-size="11" text-anchor="middle">Sem 4</text>
                            </svg>
                        </div>
                    </div>

                    <div class="card-box">
                        <div class="card-box-header">
                            <h3 class="card-box-title">Ações rápidas</h3>
                        </div>

                        <div class="quick-actions-list">
                            <a href="painel.php?page=comprar" class="action-row">
                                <div class="action-left">
                                    <span class="action-icon">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 5v2"></path><path d="M15 11v2"></path><path d="M15 17v2"></path><path d="M5 5h14a2 2 0 0 1 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3a2 2 0 0 0 0-4V7a2 2 0 0 1 2-2z"></path></svg>
                                    </span>
                                    <span>Comprar ticket</span>
                                </div>
                                <span class="action-arrow">&rsaquo;</span>
                            </a>

                            <a href="painel.php?page=cardapio" class="action-row">
                                <div class="action-left">
                                    <span class="action-icon">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2v6a3 3 0 0 1-3 3 3 3 0 0 1-3-3V2"></path><path d="M15 2v16"></path><path d="M7 2v10a2 2 0 0 0 2 2 2 2 0 0 0 2-2V2"></path><path d="M9 2v20"></path></svg>
                                    </span>
                                    <span>Ver cardápio</span>
                                </div>
                                <span class="action-arrow">&rsaquo;</span>
                            </a>



                            <a href="painel.php?page=historico" class="action-row">
                                <div class="action-left">
                                    <span class="action-icon">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                    </span>
                                    <span>Ver histórico</span>
                                </div>
                                <span class="action-arrow">&rsaquo;</span>
                            </a>
                        </div>
                    </div>
                </section>

                <!-- MOVIMENTAÇÕES RECENTES -->
                <section class="card-box">
                    <div class="card-box-header">
                        <h3 class="card-box-title">Movimentações recentes</h3>
                        <a href="painel.php?page=historico" class="form-link" style="font-size: 0.85rem;">Ver todas &nearr;</a>
                    </div>

                    <div class="transaction-list">
                        <?php if (count($historico) > 0): ?>
                            <?php foreach (array_slice($historico, 0, 5) as $item): ?>
                                <div class="transaction-item">
                                    <div class="trans-left">
                                        <div class="trans-icon <?php echo $item['tipo'] === 'compra' ? 'in' : 'out'; ?>">
                                            <?php if ($item['tipo'] === 'compra'): ?>
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><polyline points="19 12 12 19 5 12"></polyline></svg>
                                            <?php else: ?>
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="19" x2="12" y2="5"></line><polyline points="5 12 12 5 19 12"></polyline></svg>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div class="trans-title"><?php echo htmlspecialchars($item['descricao']); ?></div>
                                            <div class="trans-date"><?php echo date('d/m/Y - H:i', strtotime($item['data_hora'])); ?></div>
                                        </div>
                                    </div>
                                    <div class="trans-amount <?php echo $item['tipo'] === 'compra' ? 'positive' : 'negative'; ?>">
                                        <?php echo ($item['tipo'] === 'compra' ? '+R$ ' : 'R$ ') . number_format($item['valor'], 2, ',', '.'); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="trans-date" style="text-align: center; padding: 1rem;">Nenhuma movimentação recente encontrada.</div>
                        <?php endif; ?>
                    </div>
                </section>

            <?php elseif ($page === 'cardapio'): ?>
                <!-- SCREENSHOT 4: CARDÁPIO DO DIA -->
                <header class="main-header">
                    <h2 class="greeting-title">Cardápio do Dia</h2>
                    <div class="greeting-date greeting-date-live"><?php echo $data_hora_atual; ?></div>
                </header>

                <div class="meal-toggle-bar">
                    <button type="button" class="tab-btn active">Almoço · 11h–13h30</button>
                    <button type="button" class="tab-btn">Jantar · 17h30–19h30</button>
                </div>

                <!-- Tabela do Cardápio -->
                <div class="menu-table-card">
                    <div class="menu-row">
                        <div class="menu-label">Prato Principal</div>
                        <div class="menu-value"><?php echo htmlspecialchars($cardapio_hoje['prato_principal']); ?></div>
                    </div>
                    <div class="menu-row">
                        <div class="menu-label">Guarnição</div>
                        <div class="menu-value"><?php echo htmlspecialchars($cardapio_hoje['guarnicao']); ?></div>
                    </div>
                    <div class="menu-row">
                        <div class="menu-label">Salada</div>
                        <div class="menu-value"><?php echo htmlspecialchars($cardapio_hoje['salada']); ?></div>
                    </div>
                    <div class="menu-row">
                        <div class="menu-label">Arroz/Feijão</div>
                        <div class="menu-value">Arroz Integral e Branco · Feijão Carioca</div>
                    </div>
                    <div class="menu-row">
                        <div class="menu-label">Sobremesa</div>
                        <div class="menu-value"><?php echo htmlspecialchars($cardapio_hoje['sobremesa']); ?></div>
                    </div>
                    <div class="menu-row">
                        <div class="menu-label">Suco Natural</div>
                        <div class="menu-value"><?php echo htmlspecialchars($cardapio_hoje['suco']); ?></div>
                    </div>
                    <div class="menu-row">
                        <div class="menu-label">Opção Vegana</div>
                        <div class="menu-value"><?php echo htmlspecialchars($cardapio_hoje['opcao_vegetariana']); ?></div>
                    </div>
                </div>

                <!-- Informação Nutricional Estimada -->
                <div class="card-box" style="margin-bottom: 1.5rem;">
                    <div class="card-box-header">
                        <h3 class="card-box-title">Informação Nutricional Estimada</h3>
                    </div>
                    <div class="nutrition-grid">
                        <div class="nutrition-item">
                            <div class="nutrition-icon">🔥</div>
                            <div class="nutrition-val">780 kcal</div>
                            <div class="nutrition-lbl">Calorias</div>
                        </div>
                        <div class="nutrition-item">
                            <div class="nutrition-icon">📈</div>
                            <div class="nutrition-val">38g</div>
                            <div class="nutrition-lbl">Proteínas</div>
                        </div>
                        <div class="nutrition-item">
                            <div class="nutrition-icon">🌽</div>
                            <div class="nutrition-val">95g</div>
                            <div class="nutrition-lbl">Carboidratos</div>
                        </div>
                        <div class="nutrition-item">
                            <div class="nutrition-icon">💧</div>
                            <div class="nutrition-val">22g</div>
                            <div class="nutrition-lbl">Gorduras</div>
                        </div>
                        <div class="nutrition-item">
                            <div class="nutrition-icon">🍃</div>
                            <div class="nutrition-val">12g</div>
                            <div class="nutrition-lbl">Fibras</div>
                        </div>
                    </div>
                </div>

                <!-- Avalie o cardápio de hoje -->
                <div class="card-box">
                    <div class="card-box-header">
                        <div>
                            <h3 class="card-box-title">Avalie o cardápio de hoje</h3>
                            <div class="card-box-subtitle">Sua avaliação nos ajuda a melhorar!</div>
                        </div>
                    </div>

                    <?php if (!empty($msg_avaliacao)): ?>
                        <div class="alerta alerta-sucesso"><?php echo htmlspecialchars($msg_avaliacao); ?></div>
                    <?php endif; ?>

                    <form action="painel.php?page=cardapio" method="post" class="rating-box">
                        <input type="hidden" name="action_avaliar_cardapio" value="1" />
                        <input type="hidden" name="nota" id="notaInput" value="5" />
                        
                        <div class="stars-container" id="starsWrapper">
                            <span data-star="1">☆</span>
                            <span data-star="2">☆</span>
                            <span data-star="3">☆</span>
                            <span data-star="4">☆</span>
                            <span data-star="5" class="active">★</span>
                        </div>

                        <button type="submit" class="btn-primary" style="width: auto; padding: 0.6rem 1.5rem;">Avaliar</button>
                    </form>
                </div>

            <?php elseif ($page === 'comprar'): ?>
                <!-- SCREENSHOT 5: COMPRAR TICKET -->
                <header class="main-header">
                    <h2 class="greeting-title">Comprar Ticket Alimentação</h2>
                    <div class="greeting-date">Valor unitário: R$ 5,00 por refeição</div>
                </header>

                <?php if (!empty($msg_compra)): ?>
                    <div class="alerta alerta-sucesso"><?php echo htmlspecialchars($msg_compra); ?></div>
                <?php endif; ?>
                <?php if (!empty($erro_compra)): ?>
                    <div class="alerta alerta-erro"><?php echo htmlspecialchars($erro_compra); ?></div>
                <?php endif; ?>

                <form action="painel.php?page=comprar" method="post">
                    <input type="hidden" name="action_comprar_ticket" value="1" />
                    <input type="hidden" name="qtd_tickets" id="qtdTicketsInput" value="1" />

                    <!-- Card 1: Quantidade de tickets -->
                    <div class="card-box" style="margin-bottom: 1.25rem;">
                        <div class="card-box-header">
                            <h3 class="card-box-title">Quantidade de tickets</h3>
                        </div>

                        <div class="ticket-stepper-box">
                            <button type="button" class="stepper-btn" id="btnMinus">-</button>
                            <div class="stepper-display">
                                <div class="stepper-num" id="ticketNum">1</div>
                                <div class="stepper-txt" id="ticketTxt">ticket</div>
                            </div>
                            <button type="button" class="stepper-btn" id="btnPlus">+</button>
                        </div>

                        <div class="quick-qty-pills">
                            <button type="button" class="qty-pill" onclick="setQty(5)">5</button>
                            <button type="button" class="qty-pill" onclick="setQty(10)">10</button>
                            <button type="button" class="qty-pill" onclick="setQty(15)">15</button>
                            <button type="button" class="qty-pill" onclick="setQty(20)">20</button>
                        </div>
                    </div>

                    <!-- Card 2: Total a pagar -->
                    <div class="card-box" style="margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between;">
                        <span class="card-box-title">Total a pagar</span>
                        <span class="stat-value" id="totalPagarDisplay" style="color: var(--accent-green-light); margin: 0;">R$ 5.00</span>
                    </div>

                    <!-- Card 3: Forma de pagamento -->
                    <div class="card-box" style="margin-bottom: 1.5rem;">
                        <div class="card-box-header">
                            <h3 class="card-box-title">Forma de pagamento</h3>
                        </div>

                        <div class="payment-options-grid">
                            <div class="payment-card selected" id="payPix" onclick="selectPayment('pix')">
                                <div class="payment-icon">
                                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                                </div>
                                <div class="payment-title">Pix</div>
                                <div class="payment-sub">Aprovação imediata</div>
                            </div>

                            <div class="payment-card" id="payCard" onclick="selectPayment('cartao')">
                                <div class="payment-icon">
                                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                                </div>
                                <div class="payment-title">Cartão de Crédito</div>
                                <div class="payment-sub">Visa, Mastercard</div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary" style="max-width: 300px;">Confirmar Pagamento e Recarregar</button>
                </form>

            <?php elseif ($page === 'saldo'): ?>
                <!-- MEU SALDO & QR CODE CATRACA -->
                <header class="main-header">
                    <h2 class="greeting-title">Meu Saldo & Ticket QR Code</h2>
                    <div class="greeting-date">Aproxime o smartphone da catraca do restaurante</div>
                </header>

                <div class="card-box" style="margin-bottom: 1.5rem; text-align: center;">
                    <div class="sidebar-balance-label" style="font-size: 0.9rem;">Saldo Total em Conta</div>
                    <div class="stat-value" style="color: var(--accent-green-light); font-size: 2.5rem; margin: 0.5rem 0;">R$ <?php echo number_format($aluno['saldo'], 2, ',', '.'); ?></div>
                    <div class="stat-subtext" style="font-size: 0.9rem;"><?php echo $tickets_ativos; ?> ticket(s) ativo(s) pronto(s) para acesso à catraca</div>
                </div>

                <div class="card-box" style="text-align: center; padding: 2.5rem 1.5rem;">
                    <h3 class="card-box-title" style="margin-bottom: 0.5rem;">QR Code de Acesso Dinâmico</h3>
                    <p class="card-box-subtitle" style="margin-bottom: 1.5rem;">Este token é atualizado automaticamente a cada acesso para evitar cópias.</p>

                    <div id="qrcode" style="display: flex; justify-content: center; margin: 1.5rem 0;"></div>
                    
                    <a href="painel.php?page=comprar" class="btn-primary" style="display: inline-block; width: auto; padding: 0.75rem 2rem; margin-top: 1rem; text-decoration: none;">+ Adicionar Créditos / Tickets</a>
                </div>

            <?php elseif ($page === 'historico'): ?>
                <!-- HISTÓRICO COMPLETO -->
                <header class="main-header">
                    <h2 class="greeting-title">Histórico de Transações</h2>
                    <div class="greeting-date">Extrato de recargas e consumo no refeitório</div>
                </header>

                <div class="card-box">
                    <div class="transaction-list">
                        <?php if (count($historico) > 0): ?>
                            <?php foreach ($historico as $item): ?>
                                <div class="transaction-item">
                                    <div class="trans-left">
                                        <div class="trans-icon <?php echo $item['tipo'] === 'compra' ? 'in' : 'out'; ?>">
                                            <?php if ($item['tipo'] === 'compra'): ?>
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><polyline points="19 12 12 19 5 12"></polyline></svg>
                                            <?php else: ?>
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="19" x2="12" y2="5"></line><polyline points="5 12 12 5 19 12"></polyline></svg>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div class="trans-title"><?php echo htmlspecialchars($item['descricao']); ?></div>
                                            <div class="trans-date"><?php echo date('d/m/Y - H:i', strtotime($item['data_hora'])); ?></div>
                                        </div>
                                    </div>
                                    <div class="trans-amount <?php echo $item['tipo'] === 'compra' ? 'positive' : 'negative'; ?>">
                                        <?php echo ($item['tipo'] === 'compra' ? '+R$ ' : 'R$ ') . number_format($item['valor'], 2, ',', '.'); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="trans-date" style="text-align: center; padding: 2rem;">Nenhuma movimentação cadastrada até o momento.</div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php endif; ?>

        </main>

        <!-- Floating help icon button -->
        <a href="#" onclick="alert('Dúvidas sobre os tickets ou cardápio? Procure a Coordenadoria de Assuntos Estudantis (CAE).'); return false;" class="help-float-btn" title="Ajuda">?</a>
    </div>

    <!-- Scripts interativos de Geração de QR Code, Stepper e Estrelas -->
    <script type="text/javascript">
        // Geração do QR Code se estiver na tela de saldo
        if (document.getElementById("qrcode")) {
            new QRCode(document.getElementById("qrcode"), {
                text: "<?php echo $payload_catraca; ?>",
                width: 190,
                height: 190,
                colorDark: "#04140d",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            });
        }

        // Stepper para Quantidade de Tickets
        let qty = 1;
        const ticketNum = document.getElementById('ticketNum');
        const ticketTxt = document.getElementById('ticketTxt');
        const qtdInput = document.getElementById('qtdTicketsInput');
        const totalDisplay = document.getElementById('totalPagarDisplay');

        function updateTicketDisplay() {
            if (!ticketNum) return;
            ticketNum.textContent = qty;
            ticketTxt.textContent = qty === 1 ? 'ticket' : 'tickets';
            if (qtdInput) qtdInput.value = qty;
            if (totalDisplay) {
                const total = (qty * 5.00).toFixed(2);
                totalDisplay.textContent = 'R$ ' + total.replace('.', ',');
            }
        }

        const btnMinus = document.getElementById('btnMinus');
        const btnPlus = document.getElementById('btnPlus');
        if (btnMinus) {
            btnMinus.addEventListener('click', () => {
                if (qty > 1) { qty--; updateTicketDisplay(); }
            });
        }
        if (btnPlus) {
            btnPlus.addEventListener('click', () => {
                qty++; updateTicketDisplay();
            });
        }

        function setQty(val) {
            qty = val;
            updateTicketDisplay();
        }

        function selectPayment(type) {
            const pix = document.getElementById('payPix');
            const card = document.getElementById('payCard');
            if (type === 'pix') {
                pix.classList.add('selected');
                card.classList.remove('selected');
            } else {
                card.classList.add('selected');
                pix.classList.remove('selected');
            }
        }

        // Atualização em tempo real do relógio no header
        function atualizarRelogioHeader() {
            const elementos = document.querySelectorAll('.greeting-date-live');
            if (!elementos.length) return;
            const agora = new Date();
            const dias = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];
            const meses = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
            const diaSemana = dias[agora.getDay()];
            const dia = String(agora.getDate()).padStart(2, '0');
            const mes = meses[agora.getMonth()];
            const ano = agora.getFullYear();
            const hora = String(agora.getHours()).padStart(2, '0');
            const min = String(agora.getMinutes()).padStart(2, '0');
            const texto = `${diaSemana}, ${dia} de ${mes} de ${ano} às ${hora}:${min}`;
            elementos.forEach(el => el.textContent = texto);
        }
        setInterval(atualizarRelogioHeader, 1000);
    </script>
</body>
</html>
