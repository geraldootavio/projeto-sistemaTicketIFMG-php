<?php
/**
 * Pacote: components/sidebar.php
 * Componente Reutilizável da Navegação Lateral do Aluno
 */
$activePage = $activePage ?? 'home';
$user = get_logged_user();

if (!$user) {
    header("Location: ../auth/login.php");
    exit;
}

// Contar tickets ativos
$db = getDB();
$stmtT = $db->prepare("SELECT COUNT(*) FROM tickets WHERE usuario_id = ? AND status = 'ativo'");
$stmtT->execute([$user['id']]);
$ticketsAtivos = $stmtT->fetchColumn() ?: 0;
?>

<aside class="sidebar">
  <!-- Header -->
  <div class="sidebar-header">
    <div class="brand-icon">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M18 8V21M18 8C18 6 15 6 15 6V21M18 8C18 6 21 6 21 6V21M6 2v6c0 1.1.9 2 2 2h1a2 2 0 0 0 2-2V2M8 10v11M14 2v20"/>
      </svg>
    </div>
    <div>
      <div class="brand-title">RU · IFMG</div>
      <div class="brand-sub"><?= htmlspecialchars($user['campus']) ?></div>
    </div>
  </div>

  <!-- Student Info -->
  <div class="student-card">
    <div class="student-avatar"><?= htmlspecialchars($user['avatar']) ?></div>
    <div style="min-width: 0;">
      <div class="student-name"><?= htmlspecialchars($user['nome']) ?></div>
      <div class="student-mat">Matrícula <?= htmlspecialchars($user['matricula']) ?></div>
    </div>
  </div>

  <!-- Nav Items -->
  <nav class="nav-list">
    <a href="../student/index.php" class="nav-item <?= $activePage === 'home' ? 'active' : '' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
      </svg>
      Início
    </a>

    <a href="../student/ticket.php" class="nav-item <?= $activePage === 'ticket' ? 'active' : '' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v2z"/>
      </svg>
      Comprar Ticket
    </a>

    <a href="../student/cardapio.php" class="nav-item <?= $activePage === 'cardapio' ? 'active' : '' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M18 8V21M18 8C18 6 15 6 15 6V21M18 8C18 6 21 6 21 6V21M6 2v6c0 1.1.9 2 2 2h1a2 2 0 0 0 2-2V2M8 10v11M14 2v20"/>
      </svg>
      Cardápio do Dia
    </a>

    <a href="../student/historico.php" class="nav-item <?= $activePage === 'historico' ? 'active' : '' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
      </svg>
      Histórico
    </a>

    <a href="../student/saldo.php" class="nav-item <?= $activePage === 'saldo' ? 'active' : '' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <rect x="2" y="4" width="20" height="16" rx="2"/><path d="M2 10h20"/>
      </svg>
      Meu Saldo
    </a>

    <a href="../student/lotacao.php" class="nav-item <?= $activePage === 'lotacao' ? 'active' : '' ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
        <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
      </svg>
      Lotação em Tempo Real
      <span class="pulse-dot"></span>
    </a>
  </nav>

  <!-- Saldo Box -->
  <div class="sidebar-saldo-box">
    <div style="font-size:11px; color:var(--text-muted);">Saldo disponível</div>
    <div class="saldo-val">R$ <?= number_format($user['saldo'], 2, ',', '.') ?></div>
    <div style="font-size:11px; color:var(--text-muted); margin-top:2px;"><?= $ticketsAtivos ?> tickets ativos</div>
  </div>

  <!-- Logout -->
  <div style="padding: 12px;">
    <a href="../auth/logout.php" class="nav-item" style="color:var(--accent-red);">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
      Sair
    </a>
  </div>
</aside>
