<?php
session_start();
require_once 'config/db.php';
require_once 'config/funcoes.php';

// Exige login e privilégio de administrador
if (empty($_SESSION['usuario_id']) || empty($_SESSION['is_admin'])) {
    header("Location: index.php");
    exit();
}

$admin_id = $_SESSION['usuario_id'];

// Busca dados do Administrador logado
$stmtAdmin = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmtAdmin->execute([$admin_id]);
$admin = $stmtAdmin->fetch();

$msg_sucesso = '';
$msg_erro = '';

// 1. AÇÃO: DEBITAR TICKET / LEITOR DA CATRACA
$aluno_encontrado = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action_debitar_ticket'])) {
    $busca = trim($_POST['busca_aluno'] ?? '');

    if (!empty($busca)) {
        // Suporta payload do QR Code (ex: IFMG-RU-ACCESS:1:token...)
        $usuario_id_qr = 0;
        if (strpos($busca, 'IFMG-RU-ACCESS:') === 0) {
            $partes = explode(':', $busca);
            if (count($partes) >= 2) {
                $usuario_id_qr = intval($partes[1]);
            }
        }

        if ($usuario_id_qr > 0) {
            $stmtBusca = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
            $stmtBusca->execute([$usuario_id_qr]);
        } else {
            $stmtBusca = $pdo->prepare("SELECT * FROM usuarios WHERE matricula = ? OR cpf = ? OR email = ? OR nome = ? OR id = ? OR nome LIKE ? LIMIT 1");
            $stmtBusca->execute([$busca, $busca, $busca, $busca, intval($busca), "%{$busca}%"]);
        }

        $aluno_encontrado = $stmtBusca->fetch();

        if ($aluno_encontrado) {
            $tipo_u = strtolower(trim($aluno_encontrado['tipo_usuario'] ?? 'aluno'));
            $preco_ticket = obterPrecoPorTipo($pdo, $tipo_u);
            $rotulo_cat = getRotuloTipoUsuario($tipo_u);

            if ($aluno_encontrado['saldo'] >= $preco_ticket) {
                try {
                    $pdo->beginTransaction();

                    // Debita o valor do saldo
                    $stmtUpd = $pdo->prepare("UPDATE usuarios SET saldo = saldo - ? WHERE id = ?");
                    $stmtUpd->execute([$preco_ticket, $aluno_encontrado['id']]);

                    // Registra o consumo no histórico
                    $stmtHist = $pdo->prepare("INSERT INTO historico (usuario_id, tipo, valor, descricao, data_hora) VALUES (?, 'consumo', ?, ?, NOW())");
                    $desc = "Consumo de Refeição no RU - " . $rotulo_cat . " (Catraca)";
                    $stmtHist->execute([$aluno_encontrado['id'], $preco_ticket, $desc]);

                    $pdo->commit();

                    $aluno_encontrado['saldo'] -= $preco_ticket;
                    $msg_sucesso = "Refeição debitada com sucesso! Cliente: " . htmlspecialchars($aluno_encontrado['nome']) . " (" . $rotulo_cat . ") · Valor Cobrado: R$ " . number_format($preco_ticket, 2, ',', '.') . " · Novo Saldo: R$ " . number_format($aluno_encontrado['saldo'], 2, ',', '.');
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $msg_erro = "Erro ao processar débito: " . $e->getMessage();
                }
            } else {
                $msg_erro = "Saldo insuficiente! O cliente " . htmlspecialchars($aluno_encontrado['nome']) . " (" . $rotulo_cat . ") possui apenas R$ " . number_format($aluno_encontrado['saldo'], 2, ',', '.') . " (Valor necessário: R$ " . number_format($preco_ticket, 2, ',', '.') . ").";
            }
        } else {
            $msg_erro = "Nenhum usuário encontrado com os dados informados.";
        }
    } else {
        $msg_erro = "Por favor, digite a matrícula, CPF, e-mail ou escaneie o QR Code.";
    }
}

// 1.5 AÇÃO: ATUALIZAR PREÇOS DAS REFEIÇÕES (GESTÃO FINANCEIRA)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action_atualizar_precos'])) {
    $p_aluno = floatval(str_replace(',', '.', $_POST['preco_aluno'] ?? '5.00'));
    $p_servidor = floatval(str_replace(',', '.', $_POST['preco_servidor'] ?? '16.00'));
    $p_visitante = floatval(str_replace(',', '.', $_POST['preco_visitante'] ?? '25.00'));

    if ($p_aluno >= 0 && $p_servidor >= 0 && $p_visitante >= 0) {
        try {
            atualizarPrecosRefeicao($pdo, $p_aluno, $p_servidor, $p_visitante);
            $msg_sucesso = "Valores de cobrança das refeições atualizados com sucesso! (Alunos: R$ " . number_format($p_aluno, 2, ',', '.') . " | Servidores: R$ " . number_format($p_servidor, 2, ',', '.') . " | Visitantes: R$ " . number_format($p_visitante, 2, ',', '.') . ")";
        } catch (Exception $e) {
            $msg_erro = "Erro ao atualizar preços: " . $e->getMessage();
        }
    } else {
        $msg_erro = "Por favor, informe valores válidos iguais ou superiores a zero.";
    }
}

// Helper para identificar o ID do aluno na gestão manual de balcão
function resolverIdAlunoBalcao($pdo) {
    $target_id = intval($_POST['aluno_id'] ?? 0);
    $busca_balcao = trim($_POST['busca_aluno_balcao'] ?? '');

    if ($target_id <= 0 && !empty($busca_balcao)) {
        $stmtFind = $pdo->prepare("SELECT id FROM usuarios WHERE is_admin = 0 AND (matricula = ? OR cpf = ? OR email = ? OR nome = ? OR id = ? OR nome LIKE ?) LIMIT 1");
        $stmtFind->execute([$busca_balcao, $busca_balcao, $busca_balcao, $busca_balcao, intval($busca_balcao), "%{$busca_balcao}%"]);
        $alunoF = $stmtFind->fetch();
        if ($alunoF) {
            $target_id = intval($alunoF['id']);
        }
    }
    return $target_id;
}

// 2. AÇÃO: RECARGA MANUAL DE CRÉDITOS
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action_adicionar_credito'])) {
    $target_user_id = resolverIdAlunoBalcao($pdo);
    $valor_recarga = floatval(str_replace(',', '.', $_POST['valor_recarga'] ?? '0'));

    if ($target_user_id > 0 && $valor_recarga > 0) {
        $stmtCheck = $pdo->prepare("SELECT nome, saldo FROM usuarios WHERE id = ?");
        $stmtCheck->execute([$target_user_id]);
        $alunoTarget = $stmtCheck->fetch();

        if ($alunoTarget) {
            try {
                $pdo->beginTransaction();

                $stmtUpd = $pdo->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id = ?");
                $stmtUpd->execute([$valor_recarga, $target_user_id]);

                $stmtHist = $pdo->prepare("INSERT INTO historico (usuario_id, tipo, valor, descricao, data_hora) VALUES (?, 'compra', ?, 'Recarga Manual (Atendimento Admin)', NOW())");
                $stmtHist->execute([$target_user_id, $valor_recarga]);

                $pdo->commit();
                $msg_sucesso = "Recarga de R$ " . number_format($valor_recarga, 2, ',', '.') . " realizada com sucesso para " . htmlspecialchars($alunoTarget['nome']) . "!";
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $msg_erro = "Erro ao adicionar crédito: " . $e->getMessage();
            }
        } else {
            $msg_erro = "Estudante não encontrado.";
        }
    } else {
        $msg_erro = "Selecione um aluno e informe um valor de recarga válido.";
    }
}

// 2.2 AÇÃO: REMOVER CRÉDITO / DÉBITO MANUAL DE CRÉDITOS
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action_remover_credito'])) {
    $target_user_id = resolverIdAlunoBalcao($pdo);
    $valor_debito = floatval(str_replace(',', '.', $_POST['valor_recarga'] ?? '0'));

    if ($target_user_id > 0 && $valor_debito > 0) {
        $stmtCheck = $pdo->prepare("SELECT nome, saldo FROM usuarios WHERE id = ?");
        $stmtCheck->execute([$target_user_id]);
        $alunoTarget = $stmtCheck->fetch();

        if ($alunoTarget) {
            if ($alunoTarget['saldo'] >= $valor_debito) {
                try {
                    $pdo->beginTransaction();

                    $stmtUpd = $pdo->prepare("UPDATE usuarios SET saldo = saldo - ? WHERE id = ?");
                    $stmtUpd->execute([$valor_debito, $target_user_id]);

                    $stmtHist = $pdo->prepare("INSERT INTO historico (usuario_id, tipo, valor, descricao, data_hora) VALUES (?, 'consumo', ?, 'Remoção / Ajuste Manual de Crédito (Admin)', NOW())");
                    $stmtHist->execute([$target_user_id, $valor_debito]);

                    $pdo->commit();
                    $msg_sucesso = "Remoção de R$ " . number_format($valor_debito, 2, ',', '.') . " realizada com sucesso para " . htmlspecialchars($alunoTarget['nome']) . "!";
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $msg_erro = "Erro ao remover crédito: " . $e->getMessage();
                }
            } else {
                $msg_erro = "Saldo insuficiente para remoção! O aluno possui apenas R$ " . number_format($alunoTarget['saldo'], 2, ',', '.') . ".";
            }
        } else {
            $msg_erro = "Estudante não encontrado.";
        }
    } else {
        $msg_erro = "Selecione um aluno e informe um valor de débito válido.";
    }
}

// 3. AÇÃO: SALVAR CARDÁPIO DO DIA
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action_salvar_cardapio'])) {
    $data_c = trim($_POST['data_cardapio'] ?? date('Y-m-d'));
    $prato_principal = trim($_POST['prato_principal'] ?? '');
    $opcao_vegetariana = trim($_POST['opcao_vegetariana'] ?? '');
    $guarnicao = trim($_POST['guarnicao'] ?? '');
    $salada = trim($_POST['salada'] ?? '');
    $sobremesa = trim($_POST['sobremesa'] ?? '');
    $suco = trim($_POST['suco'] ?? '');

    if (!empty($prato_principal)) {
        try {
            $stmtCard = $pdo->prepare("INSERT INTO cardapio (data_cardapio, prato_principal, opcao_vegetariana, guarnicao, salada, sobremesa, suco) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?) 
                                       ON DUPLICATE KEY UPDATE 
                                       prato_principal = VALUES(prato_principal),
                                       opcao_vegetariana = VALUES(opcao_vegetariana),
                                       guarnicao = VALUES(guarnicao),
                                       salada = VALUES(salada),
                                       sobremesa = VALUES(sobremesa),
                                       suco = VALUES(suco)");
            $stmtCard->execute([$data_c, $prato_principal, $opcao_vegetariana, $guarnicao, $salada, $sobremesa, $suco]);
            $msg_sucesso = "Cardápio do dia (" . date('d/m/Y', strtotime($data_c)) . ") atualizado com sucesso!";
        } catch (PDOException $e) {
            $msg_erro = "Erro ao salvar cardápio: " . $e->getMessage();
        }
    } else {
        $msg_erro = "Informe pelo menos o Prato Principal para salvar o cardápio.";
    }
}

// DADOS GERAIS DO DASHBOARD ADMIN
$page = $_GET['page'] ?? 'catraca';

// Preços parametrizados vigentes por categoria
$precos_vigentes = obterPrecosRefeicao($pdo);

// Total de Alunos/Clientes Cadastrados
$stmtTotalAlunos = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE is_admin = 0");
$total_alunos = $stmtTotalAlunos->fetchColumn();

// Total de Refeições Debitadas Hoje
$stmtHoje = $pdo->query("SELECT COUNT(*) FROM historico WHERE tipo = 'consumo' AND DATE(data_hora) = CURDATE()");
$refeicoes_hoje = $stmtHoje->fetchColumn();

// Saldo Total em Circulação
$stmtTotalSaldo = $pdo->query("SELECT SUM(saldo) FROM usuarios WHERE is_admin = 0");
$saldo_circulacao = $stmtTotalSaldo->fetchColumn() ?: 0.00;

// Média de Avaliação das Pesquisas
$stmtMediaNota = $pdo->query("SELECT AVG(nota) FROM pesquisas_satisfacao");
$media_nota = round($stmtMediaNota->fetchColumn() ?: 5.0, 1);

// Busca Cardápio de Hoje
$stmtCardapioHoje = $pdo->prepare("SELECT * FROM cardapio WHERE data_cardapio = CURDATE()");
$stmtCardapioHoje->execute();
$cardapio_admin = $stmtCardapioHoje->fetch() ?: [
    'prato_principal' => '',
    'opcao_vegetariana' => '',
    'guarnicao' => '',
    'salada' => '',
    'sobremesa' => '',
    'suco' => ''
];

// Busca Lista de Estudantes/Clientes para aba Alunos
$stmtAlunosList = $pdo->query("SELECT * FROM usuarios WHERE is_admin = 0 ORDER BY nome ASC");
$alunos_lista = $stmtAlunosList->fetchAll();

// Busca Pesquisas de Satisfação Recentes
$stmtPesquisas = $pdo->query("SELECT p.*, u.nome, u.matricula FROM pesquisas_satisfacao p JOIN usuarios u ON p.usuario_id = u.id ORDER BY p.data_envio DESC LIMIT 20");
$pesquisas_lista = $stmtPesquisas->fetchAll();

// Busca Consumos Recentes da Catraca com tipo de usuário
$stmtConsumos = $pdo->query("SELECT h.*, u.nome, u.matricula, u.tipo_usuario FROM historico h JOIN usuarios u ON h.usuario_id = u.id WHERE h.tipo = 'consumo' ORDER BY h.data_hora DESC LIMIT 15");
$consumos_recentes = $stmtConsumos->fetchAll();

// Métricas de Gestão Financeira
$faturamento_total_refeicoes = $pdo->query("SELECT SUM(valor) FROM historico WHERE tipo = 'consumo'")->fetchColumn() ?: 0.00;
$faturamento_hoje_refeicoes = $pdo->query("SELECT SUM(valor) FROM historico WHERE tipo = 'consumo' AND DATE(data_hora) = CURDATE()")->fetchColumn() ?: 0.00;
$arrecadacao_total_recargas = $pdo->query("SELECT SUM(valor) FROM historico WHERE tipo = 'compra'")->fetchColumn() ?: 0.00;

// Consumos e Faturamento por Categoria (Alunos, Servidores, Visitantes)
$stmtCatStats = $pdo->query("
    SELECT u.tipo_usuario, COUNT(h.id) as total_refeicoes, SUM(h.valor) as total_faturamento 
    FROM historico h 
    JOIN usuarios u ON h.usuario_id = u.id 
    WHERE h.tipo = 'consumo' 
    GROUP BY u.tipo_usuario
");
$cat_stats_raw = $stmtCatStats->fetchAll(PDO::FETCH_ASSOC);
$stats_categorias = [
    'aluno'     => ['qtd' => 0, 'valor' => 0.00],
    'servidor'  => ['qtd' => 0, 'valor' => 0.00],
    'visitante' => ['qtd' => 0, 'valor' => 0.00]
];
foreach ($cat_stats_raw as $row) {
    $t = strtolower(trim($row['tipo_usuario'] ?? 'aluno'));
    if (isset($stats_categorias[$t])) {
        $stats_categorias[$t]['qtd'] = intval($row['total_refeicoes']);
        $stats_categorias[$t]['valor'] = floatval($row['total_faturamento']);
    }
}

$data_hora_atual = getDataHoraFormatadaPTBR();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Painel de Administração — RU IFMG</title>
    <link rel="stylesheet" type="text/css" href="css/estilo.css" />
</head>
<body>
    <div class="app-container">
        <!-- SIDEBAR ADMIN -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <div class="logo-badge" style="background-color: #854d0e; border-color: #ca8a04; color: #fef08a;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                </div>
                <div class="sidebar-brand-text">
                    <h1>Módulo Admin</h1>
                    <span>RU IFMG · Gestão</span>
                </div>
            </div>

            <div class="sidebar-user">
                <div class="avatar-circle" style="background-color: #d97706;">ADM</div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($admin['nome']); ?></div>
                    <div class="user-meta">Administrador</div>
                </div>
            </div>

            <ul class="nav-menu">
                <li class="nav-item <?php echo $page === 'catraca' ? 'active' : ''; ?>">
                    <a href="admin.php?page=catraca">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path><polyline points="13 2 13 9 20 9"></polyline></svg>
                        Debitar Ticket (Catraca)
                    </a>
                </li>
                <li class="nav-item <?php echo $page === 'alunos' ? 'active' : ''; ?>">
                    <a href="admin.php?page=alunos">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                        Estudantes & Saldos
                    </a>
                </li>
                <li class="nav-item <?php echo $page === 'financeiro' ? 'active' : ''; ?>">
                    <a href="admin.php?page=financeiro">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                        Gestão Financeira
                    </a>
                </li>
                <li class="nav-item <?php echo $page === 'cardapio' ? 'active' : ''; ?>">
                    <a href="admin.php?page=cardapio">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2v6a3 3 0 0 1-3 3 3 3 0 0 1-3-3V2"></path><path d="M15 2v16"></path><path d="M7 2v10a2 2 0 0 0 2 2 2 2 0 0 0 2-2V2"></path><path d="M9 2v20"></path></svg>
                        Gestão de Cardápio
                    </a>
                </li>
                <li class="nav-item <?php echo $page === 'pesquisas' ? 'active' : ''; ?>">
                    <a href="admin.php?page=pesquisas">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                        Avaliações & Pesquisas
                    </a>
                </li>
            </ul>

            <form action="logout.php" method="post" style="margin-top: auto;">
                <button type="submit" class="sidebar-logout">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    Sair do Sistema
                </button>
            </form>
        </aside>

        <!-- ÁREA PRINCIPAL ADMIN -->
        <main class="main-content">
            <header class="main-header">
                <h2 class="greeting-title">Painel de Controle Administrador</h2>
                <div class="greeting-date"><?php echo $data_hora_atual; ?></div>
            </header>

            <!-- STATS GENERALS -->
            <section class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">REFEIÇÕES HOJE</span>
                        <div class="stat-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2v6a3 3 0 0 1-3 3 3 3 0 0 1-3-3V2"></path><path d="M15 2v16"></path><path d="M7 2v10a2 2 0 0 0 2 2 2 2 0 0 0 2-2V2"></path><path d="M9 2v20"></path></svg>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $refeicoes_hoje; ?></div>
                    <div class="stat-subtext">tickets debitados hoje</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">ESTUDANTES ATIVOS</span>
                        <div class="stat-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $total_alunos; ?></div>
                    <div class="stat-subtext">alunos cadastrados</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">AVALIAÇÃO MÉDIA</span>
                        <div class="stat-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                        </div>
                    </div>
                    <div class="stat-value">⭐ <?php echo number_format($media_nota, 1, ',', '.'); ?></div>
                    <div class="stat-subtext">satisfação geral no RU</div>
                </div>
            </section>

            <!-- MENSAGENS DE FEEDBACK -->
            <?php if (!empty($msg_sucesso)): ?>
                <div class="alerta alerta-sucesso"><?php echo $msg_sucesso; ?></div>
            <?php endif; ?>

            <?php if (!empty($msg_erro)): ?>
                <div class="alerta alerta-erro"><?php echo $msg_erro; ?></div>
            <?php endif; ?>

            <!-- ABA 1: CATRACA / DEBITAR TICKET -->
            <?php if ($page === 'catraca'): ?>
                <div class="card-box" style="margin-bottom: 1.75rem;">
                    <div class="card-box-header">
                        <div>
                            <h3 class="card-box-title">Terminal de Débito de Refeição (Catraca do Refeitório)</h3>
                            <div class="card-box-subtitle">Digite a Matrícula, CPF ou Nome do Aluno</div>
                        </div>
                    </div>

                    <form action="admin.php?page=catraca" method="post" style="display: flex; gap: 1rem; align-items: flex-end;" id="form_debitar_ticket">
                        <div class="form-group autocomplete-container" style="margin-bottom: 0;">
                            <label for="busca_aluno" class="form-label">Identificação do Aluno / Busca por Nome, Matrícula ou CPF</label>
                            <input type="text" id="busca_aluno" name="busca_aluno" class="form-control" placeholder="Digite o Nome, Matrícula, CPF ou QR Code..." autocomplete="off" required />
                            <div id="autocomplete_dropdown" class="autocomplete-dropdown"></div>
                        </div>
                        <button type="submit" name="action_debitar_ticket" class="btn-primary" style="width: auto; padding: 0.8rem 2rem;">Debitar Refeição</button>
                    </form>
                </div>

                <!-- ÚLTIMOS CONSUMOS DEBITADOS -->
                <div class="card-box">
                    <div class="card-box-header">
                        <h3 class="card-box-title">Últimos Acessos Debitados na Catraca</h3>
                    </div>

                    <div class="transaction-list">
                        <?php if (count($consumos_recentes) > 0): ?>
                            <?php foreach ($consumos_recentes as $item): 
                                $t_cat_item = strtolower(trim($item['tipo_usuario'] ?? 'aluno'));
                                $badge_item_class = 'badge-' . $t_cat_item;
                            ?>
                                <div class="transaction-item">
                                    <div class="trans-left">
                                        <div class="trans-icon out">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="19" x2="12" y2="5"></line><polyline points="5 12 12 5 19 12"></polyline></svg>
                                        </div>
                                        <div>
                                            <div class="trans-title" style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                                <span><?php echo htmlspecialchars($item['nome']); ?> (Matrícula: <?php echo htmlspecialchars($item['matricula']); ?>)</span>
                                                <span class="badge-tipo <?php echo $badge_item_class; ?>"><?php echo getRotuloTipoUsuario($t_cat_item); ?></span>
                                            </div>
                                            <div class="trans-date"><?php echo date('d/m/Y - H:i:s', strtotime($item['data_hora'])); ?> · <?php echo htmlspecialchars($item['descricao']); ?></div>
                                        </div>
                                    </div>
                                    <div class="trans-amount negative">
                                        -R$ <?php echo number_format($item['valor'], 2, ',', '.'); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="trans-date" style="text-align: center; padding: 1.5rem;">Nenhum débito realizado na catraca hoje.</div>
                        <?php endif; ?>
                    </div>
                </div>

            <!-- ABA 2: GESTÃO DE ALUNOS & SALDOS -->
            <?php elseif ($page === 'alunos'): ?>
                <div class="card-box" style="margin-bottom: 1.75rem;">
                    <div class="card-box-header">
                        <h3 class="card-box-title">Gestão Manual de Créditos & Saldos em Balcão</h3>
                    </div>

                    <form action="admin.php?page=alunos" method="post" style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
                        <div class="form-group autocomplete-container" style="flex: 2; min-width: 280px; margin-bottom: 0;">
                            <label for="busca_aluno_balcao" class="form-label">Identificação do Aluno / Busca por Nome, Matrícula ou CPF</label>
                            <input type="text" id="busca_aluno_balcao" name="busca_aluno_balcao" class="form-control" placeholder="Digite o Nome, Matrícula ou CPF do aluno..." autocomplete="off" required />
                            <input type="hidden" id="aluno_id_balcao" name="aluno_id" value="" />
                            <div id="autocomplete_dropdown_balcao" class="autocomplete-dropdown"></div>
                        </div>

                        <div class="form-group" style="flex: 1; min-width: 150px; margin-bottom: 0;">
                            <label for="valor_recarga" class="form-label">Valor (R$)</label>
                            <input type="text" id="valor_recarga" name="valor_recarga" class="form-control" placeholder="Ex: 10,00" required />
                        </div>

                        <div style="display: flex; gap: 0.5rem;">
                            <button type="submit" name="action_adicionar_credito" class="btn-primary" style="width: auto; padding: 0.8rem 1.25rem;">+ Adicionar</button>
                            <button type="submit" name="action_remover_credito" class="btn-primary" style="width: auto; padding: 0.8rem 1.25rem; background-color: var(--accent-red);">- Remover</button>
                        </div>
                    </form>
                </div>

                <div class="card-box">
                    <div class="card-box-header">
                        <h3 class="card-box-title">Lista de Estudantes Cadastrados</h3>
                    </div>

                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                            <thead>
                                <tr style="border-bottom: 1px solid var(--border-card); color: var(--text-muted);">
                                    <th style="padding: 0.75rem;">Nome</th>
                                    <th style="padding: 0.75rem;">Categoria</th>
                                    <th style="padding: 0.75rem;">Matrícula</th>
                                    <th style="padding: 0.75rem;">E-mail</th>
                                    <th style="padding: 0.75rem;">CPF</th>
                                    <th style="padding: 0.75rem;">Saldo Disponível</th>
                                    <th style="padding: 0.75rem;">Tickets Ativos</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($alunos_lista as $a): 
                                    $t_cat = strtolower(trim($a['tipo_usuario'] ?? 'aluno'));
                                    $p_cat = $precos_vigentes[$t_cat] ?? 5.00;
                                    $tkts = ($p_cat > 0) ? floor($a['saldo'] / $p_cat) : 0;
                                    $badge_class = 'badge-' . $t_cat;
                                ?>
                                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                        <td style="padding: 0.75rem; color: var(--text-white); font-weight: 600;"><?php echo htmlspecialchars($a['nome']); ?></td>
                                        <td style="padding: 0.75rem;">
                                            <span class="badge-tipo <?php echo $badge_class; ?>">
                                                <?php echo getRotuloTipoUsuario($t_cat); ?>
                                            </span>
                                        </td>
                                        <td style="padding: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($a['matricula']); ?></td>
                                        <td style="padding: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($a['email']); ?></td>
                                        <td style="padding: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($a['cpf']); ?></td>
                                        <td style="padding: 0.75rem; color: var(--accent-green-light); font-weight: 700;">R$ <?php echo number_format($a['saldo'], 2, ',', '.'); ?></td>
                                        <td style="padding: 0.75rem; color: var(--text-white);"><?php echo $tkts; ?> ticket(s) <span style="font-size: 0.75rem; color: var(--text-muted);">(R$ <?php echo number_format($p_cat, 2, ',', '.'); ?>/un)</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- ABA FINANCEIRO: GESTÃO FINANCEIRA & TABELA DE PREÇOS -->
            <?php elseif ($page === 'financeiro'): ?>
                <div class="card-box" style="margin-bottom: 1.75rem;">
                    <div class="card-box-header">
                        <div>
                            <h3 class="card-box-title">Controle Financeiro & Tabela de Preços por Categoria</h3>
                            <div class="card-box-subtitle">Defina e altere os valores cobrados por refeição para Alunos, Servidores e Visitantes</div>
                        </div>
                    </div>

                    <form action="admin.php?page=financeiro" method="post">
                        <div class="price-config-grid">
                            <!-- CARD ALUNOS -->
                            <div class="price-card">
                                <div class="price-card-header">
                                    <span class="price-card-title">Estudantes / Alunos</span>
                                    <span class="badge-tipo badge-aluno">Aluno</span>
                                </div>
                                <div style="font-size: 0.82rem; color: var(--text-muted);">Cobrança por refeição servida aos alunos</div>
                                <div class="price-input-wrapper">
                                    <span class="price-currency">R$</span>
                                    <input type="text" name="preco_aluno" class="form-control price-input" value="<?php echo number_format($precos_vigentes['aluno'], 2, ',', '.'); ?>" required />
                                </div>
                            </div>

                            <!-- CARD SERVIDORES -->
                            <div class="price-card">
                                <div class="price-card-header">
                                    <span class="price-card-title">Servidores / Docentes</span>
                                    <span class="badge-tipo badge-servidor">Servidor</span>
                                </div>
                                <div style="font-size: 0.82rem; color: var(--text-muted);">Cobrança por refeição para servidores e professores</div>
                                <div class="price-input-wrapper">
                                    <span class="price-currency">R$</span>
                                    <input type="text" name="preco_servidor" class="form-control price-input" value="<?php echo number_format($precos_vigentes['servidor'], 2, ',', '.'); ?>" required />
                                </div>
                            </div>

                            <!-- CARD VISITANTES -->
                            <div class="price-card">
                                <div class="price-card-header">
                                    <span class="price-card-title">Visitantes / Externos</span>
                                    <span class="badge-tipo badge-visitante">Visitante</span>
                                </div>
                                <div style="font-size: 0.82rem; color: var(--text-muted);">Cobrança por refeição para público externo</div>
                                <div class="price-input-wrapper">
                                    <span class="price-currency">R$</span>
                                    <input type="text" name="preco_visitante" class="form-control price-input" value="<?php echo number_format($precos_vigentes['visitante'], 2, ',', '.'); ?>" required />
                                </div>
                            </div>
                        </div>

                        <button type="submit" name="action_atualizar_precos" class="btn-primary" style="max-width: 320px; padding: 0.85rem 1.5rem;">
                            Salvar e Atualizar Tabela de Preços
                        </button>
                    </form>
                </div>

                <!-- INDICADORES E RESUMO DE FATURAMENTO -->
                <div class="card-box" style="margin-bottom: 1.75rem;">
                    <div class="card-box-header">
                        <h3 class="card-box-title">Indicadores Financeiros Gerais</h3>
                    </div>

                    <section class="stats-grid" style="margin-bottom: 0;">
                        <div class="stat-card">
                            <div class="stat-header">
                                <span class="stat-label">FATURAMENTO TOTAL</span>
                                <div class="stat-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                                </div>
                            </div>
                            <div class="stat-value" style="color: var(--accent-green-light);">R$ <?php echo number_format($faturamento_total_refeicoes, 2, ',', '.'); ?></div>
                            <div class="stat-subtext">total em refeições debitadas</div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-header">
                                <span class="stat-label">FATURAMENTO HOJE</span>
                                <div class="stat-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                </div>
                            </div>
                            <div class="stat-value" style="color: #60a5fa;">R$ <?php echo number_format($faturamento_hoje_refeicoes, 2, ',', '.'); ?></div>
                            <div class="stat-subtext">refeições debitadas hoje</div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-header">
                                <span class="stat-label">RECARGAS VENDIDAS</span>
                                <div class="stat-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                                </div>
                            </div>
                            <div class="stat-value" style="color: #fbbf24;">R$ <?php echo number_format($arrecadacao_total_recargas, 2, ',', '.'); ?></div>
                            <div class="stat-subtext">créditos inseridos pelos clientes</div>
                        </div>
                    </section>
                </div>

                <!-- CONSUMO DETALHADO POR CATEGORIA -->
                <div class="card-box">
                    <div class="card-box-header">
                        <h3 class="card-box-title">Consumo e Faturamento por Categoria</h3>
                    </div>

                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                            <thead>
                                <tr style="border-bottom: 1px solid var(--border-card); color: var(--text-muted);">
                                    <th style="padding: 0.75rem;">Categoria</th>
                                    <th style="padding: 0.75rem;">Preço por Refeição</th>
                                    <th style="padding: 0.75rem;">Refeições Consumidas</th>
                                    <th style="padding: 0.75rem;">Faturamento Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                    <td style="padding: 0.75rem; color: var(--text-white); font-weight: 600;">
                                        <span class="badge-tipo badge-aluno">Estudante / Aluno</span>
                                    </td>
                                    <td style="padding: 0.75rem; color: var(--accent-green-light); font-weight: 600;">R$ <?php echo number_format($precos_vigentes['aluno'], 2, ',', '.'); ?></td>
                                    <td style="padding: 0.75rem; color: var(--text-white);"><?php echo $stats_categorias['aluno']['qtd']; ?> refeição(ões)</td>
                                    <td style="padding: 0.75rem; color: var(--text-white); font-weight: 700;">R$ <?php echo number_format($stats_categorias['aluno']['valor'], 2, ',', '.'); ?></td>
                                </tr>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                    <td style="padding: 0.75rem; color: var(--text-white); font-weight: 600;">
                                        <span class="badge-tipo badge-servidor">Servidor / Docente</span>
                                    </td>
                                    <td style="padding: 0.75rem; color: var(--accent-green-light); font-weight: 600;">R$ <?php echo number_format($precos_vigentes['servidor'], 2, ',', '.'); ?></td>
                                    <td style="padding: 0.75rem; color: var(--text-white);"><?php echo $stats_categorias['servidor']['qtd']; ?> refeição(ões)</td>
                                    <td style="padding: 0.75rem; color: var(--text-white); font-weight: 700;">R$ <?php echo number_format($stats_categorias['servidor']['valor'], 2, ',', '.'); ?></td>
                                </tr>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                    <td style="padding: 0.75rem; color: var(--text-white); font-weight: 600;">
                                        <span class="badge-tipo badge-visitante">Visitante / Externo</span>
                                    </td>
                                    <td style="padding: 0.75rem; color: var(--accent-green-light); font-weight: 600;">R$ <?php echo number_format($precos_vigentes['visitante'], 2, ',', '.'); ?></td>
                                    <td style="padding: 0.75rem; color: var(--text-white);"><?php echo $stats_categorias['visitante']['qtd']; ?> refeição(ões)</td>
                                    <td style="padding: 0.75rem; color: var(--text-white); font-weight: 700;">R$ <?php echo number_format($stats_categorias['visitante']['valor'], 2, ',', '.'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- ABA 3: GESTÃO DE CARDÁPIO -->
            <?php elseif ($page === 'cardapio'): ?>
                <div class="card-box">
                    <div class="card-box-header">
                        <div>
                            <h3 class="card-box-title">Atualizar Cardápio do Dia</h3>
                            <div class="card-box-subtitle">O cardápio atualizado é exibido imediatamente para os alunos no painel web</div>
                        </div>
                    </div>

                    <form action="admin.php?page=cardapio" method="post">
                        <div class="form-group">
                            <label for="data_cardapio" class="form-label">Data do Cardápio</label>
                            <input type="date" id="data_cardapio" name="data_cardapio" class="form-control" value="<?php echo date('Y-m-d'); ?>" required />
                        </div>

                        <div class="form-group">
                            <label for="prato_principal" class="form-label">Prato Principal</label>
                            <input type="text" id="prato_principal" name="prato_principal" class="form-control" placeholder="Ex: Strogonoff de Frango" value="<?php echo htmlspecialchars($cardapio_admin['prato_principal']); ?>" required />
                        </div>

                        <div class="form-group">
                            <label for="opcao_vegetariana" class="form-label">Opção Vegana / Vegetariana</label>
                            <input type="text" id="opcao_vegetariana" name="opcao_vegetariana" class="form-control" placeholder="Ex: Berinjela Grelhada ao Tahine" value="<?php echo htmlspecialchars($cardapio_admin['opcao_vegetariana']); ?>" />
                        </div>

                        <div class="form-group">
                            <label for="guarnicao" class="form-label">Guarnição</label>
                            <input type="text" id="guarnicao" name="guarnicao" class="form-control" placeholder="Ex: Batata Assada com Alecrim" value="<?php echo htmlspecialchars($cardapio_admin['guarnicao']); ?>" />
                        </div>

                        <div class="form-group">
                            <label for="salada" class="form-label">Salada</label>
                            <input type="text" id="salada" name="salada" class="form-control" placeholder="Ex: Alface, Tomate e Cenoura Ralada" value="<?php echo htmlspecialchars($cardapio_admin['salada']); ?>" />
                        </div>

                        <div class="form-group">
                            <label for="sobremesa" class="form-label">Sobremesa</label>
                            <input type="text" id="sobremesa" name="sobremesa" class="form-control" placeholder="Ex: Mousse de Maracujá" value="<?php echo htmlspecialchars($cardapio_admin['sobremesa']); ?>" />
                        </div>

                        <div class="form-group">
                            <label for="suco" class="form-label">Suco Natural</label>
                            <input type="text" id="suco" name="suco" class="form-control" placeholder="Ex: Laranja Natural" value="<?php echo htmlspecialchars($cardapio_admin['suco']); ?>" />
                        </div>

                        <button type="submit" name="action_salvar_cardapio" class="btn-primary" style="max-width: 250px;">Salvar Cardápio</button>
                    </form>
                </div>

            <!-- ABA 4: PESQUISAS DE SATISFAÇÃO -->
            <?php elseif ($page === 'pesquisas'): ?>
                <div class="card-box">
                    <div class="card-box-header">
                        <div>
                            <h3 class="card-box-title">Feedbacks e Pesquisas de Satisfação dos Alunos</h3>
                            <div class="card-box-subtitle">Opiniões enviadas pelos estudantes referente ao restaurante</div>
                        </div>
                    </div>

                    <div class="transaction-list">
                        <?php if (count($pesquisas_lista) > 0): ?>
                            <?php foreach ($pesquisas_lista as $p): ?>
                                <div class="transaction-item" style="flex-direction: column; align-items: flex-start; gap: 0.4rem;">
                                    <div style="display: flex; justify-content: space-between; width: 100%;">
                                        <strong style="color: var(--text-white);"><?php echo htmlspecialchars($p['nome']); ?> (Matrícula: <?php echo htmlspecialchars($p['matricula']); ?>)</strong>
                                        <span style="color: #facc15; font-weight: bold;"><?php echo str_repeat('⭐', $p['nota']); ?> (<?php echo $p['nota']; ?>/5)</span>
                                    </div>
                                    <div style="color: var(--text-muted); font-size: 0.88rem;">
                                        "<?php echo htmlspecialchars($p['sugestao'] ?: 'Sem comentário adicional'); ?>"
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--text-dimmed);">
                                        Enviado em: <?php echo date('d/m/Y - H:i', strtotime($p['data_envio'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="trans-date" style="text-align: center; padding: 2rem;">Nenhuma pesquisa enviada pelos estudantes até o momento.</div>
                        <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        function setupAutocomplete(inputId, dropdownId, hiddenId) {
            const inputBusca = document.getElementById(inputId);
            const dropdown = document.getElementById(dropdownId);
            const inputHidden = hiddenId ? document.getElementById(hiddenId) : null;
            let selectedIndex = -1;
            let itemsData = [];

            if (!inputBusca || !dropdown) return;

            function fecharDropdown() {
                dropdown.classList.remove('active');
                dropdown.innerHTML = '';
                selectedIndex = -1;
                itemsData = [];
            }

            function buscarAlunos(query) {
                fetch('api_buscar_alunos.php?q=' + encodeURIComponent(query))
                    .then(res => res.json())
                    .then(data => {
                        itemsData = data;
                        if (!Array.isArray(data) || data.length === 0) {
                            fecharDropdown();
                            return;
                        }

                        dropdown.innerHTML = '';
                        selectedIndex = -1;

                        data.forEach((aluno, index) => {
                            const item = document.createElement('div');
                            item.className = 'autocomplete-item';
                            item.dataset.index = index;

                            const saldoNum = parseFloat(aluno.saldo);
                            const precoNum = parseFloat(aluno.preco_refeicao || 5.00);
                            const saldoClass = saldoNum >= precoNum ? '' : 'insuficiente';
                            const tipoCat = (aluno.tipo_usuario || 'aluno').toLowerCase();
                            const badgeClass = 'badge-' + tipoCat;

                            item.innerHTML = `
                                <div class="autocomplete-item-name">
                                    <span style="display: flex; align-items: center; gap: 0.4rem;">
                                        ${aluno.nome}
                                        <span class="badge-tipo ${badgeClass}">${aluno.tipo_rotulo || 'Aluno'}</span>
                                    </span>
                                    <span class="autocomplete-item-saldo ${saldoClass}">${aluno.saldo_formatado}</span>
                                </div>
                                <div class="autocomplete-item-meta">
                                    Matrícula: ${aluno.matricula} · CPF: ${aluno.cpf} · Refeição: ${aluno.preco_refeicao_formatado || 'R$ 5,00'}
                                </div>
                            `;

                            item.addEventListener('click', function() {
                                inputBusca.value = aluno.nome;
                                if (inputHidden) {
                                    inputHidden.value = aluno.id;
                                }
                                fecharDropdown();
                            });

                            dropdown.appendChild(item);
                        });

                        dropdown.classList.add('active');
                    })
                    .catch(() => fecharDropdown());
            }

            inputBusca.addEventListener('input', function() {
                if (inputHidden) inputHidden.value = '';
                const val = this.value.trim();
                buscarAlunos(val);
            });

            inputBusca.addEventListener('focus', function() {
                const val = this.value.trim();
                buscarAlunos(val);
            });

            inputBusca.addEventListener('keydown', function(e) {
                const items = dropdown.querySelectorAll('.autocomplete-item');
                if (!dropdown.classList.contains('active') || items.length === 0) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    selectedIndex = (selectedIndex + 1) % items.length;
                    atualizarSelecao(items);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    selectedIndex = (selectedIndex - 1 + items.length) % items.length;
                    atualizarSelecao(items);
                } else if (e.key === 'Enter') {
                    if (selectedIndex >= 0 && selectedIndex < items.length) {
                        e.preventDefault();
                        const sel = itemsData[selectedIndex];
                        inputBusca.value = sel.nome;
                        if (inputHidden) inputHidden.value = sel.id;
                        fecharDropdown();
                    }
                } else if (e.key === 'Escape') {
                    fecharDropdown();
                }
            });

            function atualizarSelecao(items) {
                items.forEach((it, idx) => {
                    if (idx === selectedIndex) {
                        it.classList.add('selected');
                        it.scrollIntoView({ block: 'nearest' });
                    } else {
                        it.classList.remove('selected');
                    }
                });
            }

            document.addEventListener('click', function(e) {
                if (!inputBusca.contains(e.target) && !dropdown.contains(e.target)) {
                    fecharDropdown();
                }
            });
        }

        setupAutocomplete('busca_aluno', 'autocomplete_dropdown', null);
        setupAutocomplete('busca_aluno_balcao', 'autocomplete_dropdown_balcao', 'aluno_id_balcao');
    });
    </script>
</body>
</html>
