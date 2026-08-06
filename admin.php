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
            $stmtBusca = $pdo->prepare("SELECT * FROM usuarios WHERE matricula = ? OR cpf = ? OR email = ? OR id = ?");
            $stmtBusca->execute([$busca, $busca, $busca, intval($busca)]);
        }

        $aluno_encontrado = $stmtBusca->fetch();

        if ($aluno_encontrado) {
            $preco_ticket = 5.00;
            if ($aluno_encontrado['saldo'] >= $preco_ticket) {
                try {
                    $pdo->beginTransaction();

                    // Debita o valor do saldo
                    $stmtUpd = $pdo->prepare("UPDATE usuarios SET saldo = saldo - ? WHERE id = ?");
                    $stmtUpd->execute([$preco_ticket, $aluno_encontrado['id']]);

                    // Registra o consumo no histórico
                    $stmtHist = $pdo->prepare("INSERT INTO historico (usuario_id, tipo, valor, descricao, data_hora) VALUES (?, 'consumo', ?, 'Consumo de Refeição no RU (Catraca)', NOW())");
                    $stmtHist->execute([$aluno_encontrado['id'], $preco_ticket]);

                    $pdo->commit();

                    $aluno_encontrado['saldo'] -= $preco_ticket;
                    $msg_sucesso = "Refeição debitada com sucesso! Aluno: " . htmlspecialchars($aluno_encontrado['nome']) . " · Novo Saldo: R$ " . number_format($aluno_encontrado['saldo'], 2, ',', '.');
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $msg_erro = "Erro ao processar débito: " . $e->getMessage();
                }
            } else {
                $msg_erro = "Saldo insuficiente! O aluno " . htmlspecialchars($aluno_encontrado['nome']) . " possui apenas R$ " . number_format($aluno_encontrado['saldo'], 2, ',', '.') . " (Necessário: R$ 5,00).";
            }
        } else {
            $msg_erro = "Nenhum estudante encontrado com o código/matrícula informado.";
        }
    } else {
        $msg_erro = "Por favor, digite a matrícula, CPF, e-mail ou escaneie o QR Code.";
    }
}

// 2. AÇÃO: RECARGA MANUAL DE CRÉDITOS
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action_adicionar_credito'])) {
    $target_user_id = intval($_POST['aluno_id'] ?? 0);
    $valor_recarga = floatval(str_replace(',', '.', $_POST['valor_recarga'] ?? '0'));

    if ($target_user_id > 0 && $valor_recarga > 0) {
        try {
            $pdo->beginTransaction();

            $stmtUpd = $pdo->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id = ?");
            $stmtUpd->execute([$valor_recarga, $target_user_id]);

            $stmtHist = $pdo->prepare("INSERT INTO historico (usuario_id, tipo, valor, descricao, data_hora) VALUES (?, 'compra', ?, 'Recarga Manual (Atendimento Admin)', NOW())");
            $stmtHist->execute([$target_user_id, $valor_recarga]);

            $pdo->commit();
            $msg_sucesso = "Recarga de R$ " . number_format($valor_recarga, 2, ',', '.') . " realizada com sucesso!";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $msg_erro = "Erro ao adicionar crédito: " . $e->getMessage();
        }
    } else {
        $msg_erro = "Selecione um aluno e informe um valor de recarga válido.";
    }
}

// 2.2 AÇÃO: REMOVER CRÉDITO / DÉBITO MANUAL DE CRÉDITOS
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action_remover_credito'])) {
    $target_user_id = intval($_POST['aluno_id'] ?? 0);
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

// Total de Alunos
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

// Busca Lista de Estudantes para aba Alunos
$stmtAlunosList = $pdo->query("SELECT * FROM usuarios WHERE is_admin = 0 ORDER BY nome ASC");
$alunos_lista = $stmtAlunosList->fetchAll();

// Busca Pesquisas de Satisfação Recentes
$stmtPesquisas = $pdo->query("SELECT p.*, u.nome, u.matricula FROM pesquisas_satisfacao p JOIN usuarios u ON p.usuario_id = u.id ORDER BY p.data_envio DESC LIMIT 20");
$pesquisas_lista = $stmtPesquisas->fetchAll();

// Busca Consumos Recentes da Catraca
$stmtConsumos = $pdo->query("SELECT h.*, u.nome, u.matricula FROM historico h JOIN usuarios u ON h.usuario_id = u.id WHERE h.tipo = 'consumo' ORDER BY h.data_hora DESC LIMIT 15");
$consumos_recentes = $stmtConsumos->fetchAll();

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
                            <div class="card-box-subtitle">Digite a Matrícula, CPF, E-mail ou escaneie o código QR gerado pelo smartphone do aluno</div>
                        </div>
                    </div>

                    <form action="admin.php?page=catraca" method="post" style="display: flex; gap: 1rem; align-items: flex-end;">
                        <div class="form-group" style="flex: 1; margin-bottom: 0;">
                            <label for="busca_aluno" class="form-label">Identificação do Aluno / Payload QR Code</label>
                            <input type="text" id="busca_aluno" name="busca_aluno" class="form-control" placeholder="Ex: 202310045, 123.456.789-00 ou IFMG-RU-ACCESS:1:..." autofocus required />
                        </div>
                        <button type="submit" name="action_debitar_ticket" class="btn-primary" style="width: auto; padding: 0.8rem 2rem;">Debitar Ticket (R$ 5,00)</button>
                    </form>
                </div>

                <!-- ÚLTIMOS CONSUMOS DEBITADOS -->
                <div class="card-box">
                    <div class="card-box-header">
                        <h3 class="card-box-title">Últimos Acessos Debitados na Catraca</h3>
                    </div>

                    <div class="transaction-list">
                        <?php if (count($consumos_recentes) > 0): ?>
                            <?php foreach ($consumos_recentes as $item): ?>
                                <div class="transaction-item">
                                    <div class="trans-left">
                                        <div class="trans-icon out">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="19" x2="12" y2="5"></line><polyline points="5 12 12 5 19 12"></polyline></svg>
                                        </div>
                                        <div>
                                            <div class="trans-title"><?php echo htmlspecialchars($item['nome']); ?> (Matrícula: <?php echo htmlspecialchars($item['matricula']); ?>)</div>
                                            <div class="trans-date"><?php echo date('d/m/Y - H:i:s', strtotime($item['data_hora'])); ?></div>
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
                        <div class="form-group" style="flex: 2; min-width: 250px; margin-bottom: 0;">
                            <label for="aluno_id" class="form-label">Selecione o Estudante</label>
                            <select id="aluno_id" name="aluno_id" class="form-control" required>
                                <option value="">-- Selecione o Aluno --</option>
                                <?php foreach ($alunos_lista as $a): ?>
                                    <option value="<?php echo $a['id']; ?>">
                                        <?php echo htmlspecialchars($a['nome']); ?> (Matrícula: <?php echo htmlspecialchars($a['matricula']); ?>) — Saldo Atual: R$ <?php echo number_format($a['saldo'], 2, ',', '.'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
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
                                    <th style="padding: 0.75rem;">Matrícula</th>
                                    <th style="padding: 0.75rem;">E-mail</th>
                                    <th style="padding: 0.75rem;">CPF</th>
                                    <th style="padding: 0.75rem;">Saldo Disponível</th>
                                    <th style="padding: 0.75rem;">Tickets Ativos</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($alunos_lista as $a): 
                                    $tkts = floor($a['saldo'] / 5.00);
                                ?>
                                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.04);">
                                        <td style="padding: 0.75rem; color: var(--text-white); font-weight: 600;"><?php echo htmlspecialchars($a['nome']); ?></td>
                                        <td style="padding: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($a['matricula']); ?></td>
                                        <td style="padding: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($a['email']); ?></td>
                                        <td style="padding: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($a['cpf']); ?></td>
                                        <td style="padding: 0.75rem; color: var(--accent-green-light); font-weight: 700;">R$ <?php echo number_format($a['saldo'], 2, ',', '.'); ?></td>
                                        <td style="padding: 0.75rem; color: var(--text-white);"><?php echo $tkts; ?> ticket(s)</td>
                                    </tr>
                                <?php endforeach; ?>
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
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
