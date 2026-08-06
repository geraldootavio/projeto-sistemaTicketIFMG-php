<?php
/**
 * Pacote: components/admin_sidebar.php
 * Componente Reutilizável da Navegação Lateral do Administrador
 */
$adminActive = $adminActive ?? 'dashboard';
$user = get_logged_user();

if (!$user || ($user['perfil'] ?? 'aluno') !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

// Alertas de estoque vencido ou prestes a vencer
$db = getDB();
$stmtAlerts = $db->query("SELECT COUNT(*) FROM estoque WHERE DATEDIFF(data_validade, CURDATE()) <= alerta_dias");
$alertasEstoque = $stmtAlerts->fetchColumn() ?: 0;
?>

<aside class="sidebar" style="background-color: #08140a; border-right-color: #1a4221;">
  <!-- Header Admin -->
  <div class="sidebar-header" style="border-bottom-color: #1a4221;">
    <div class="brand-icon" style="background: rgba(239, 83, 80, 0.2); border-color: rgba(239, 83, 80, 0.4); color: #ef5350;">
      👑
    </div>
    <div>
      <div class="brand-title" style="color:#ef5350;">RU Admin · IFMG</div>
      <div class="brand-sub">Painel de Gestão</div>
    </div>
  </div>

  <!-- Admin Info -->
  <div class="student-card" style="border-bottom-color: #1a4221;">
    <div class="student-avatar" style="background-color: #c62828;">AD</div>
    <div style="min-width: 0;">
      <div class="student-name"><?= htmlspecialchars($user['nome']) ?></div>
      <div class="student-mat">Administrador RU</div>
    </div>
  </div>

  <!-- Nav Items Admin -->
  <nav class="nav-list">
    <a href="../admin/dashboard.php" class="nav-item <?= $adminActive === 'dashboard' ? 'active' : '' ?>">
      📊 Dashboard Geral
    </a>

    <a href="../admin/tickets.php" class="nav-item <?= $adminActive === 'tickets' ? 'active' : '' ?>">
      🎟️ Vendas & Tickets
    </a>

    <a href="../admin/estoque.php" class="nav-item <?= $adminActive === 'estoque' ? 'active' : '' ?>">
      📦 Almoxarifado / Validade
      <?php if ($alertasEstoque > 0): ?>
        <span class="badge badge-red" style="margin-left:auto; padding:2px 6px; font-size:10px;"><?= $alertasEstoque ?></span>
      <?php endif; ?>
    </a>

    <a href="../admin/orcamentos.php" class="nav-item <?= $adminActive === 'orcamentos' ? 'active' : '' ?>">
      📝 Orçamentos & Insumos
    </a>

    <a href="../admin/desperdicio.php" class="nav-item <?= $adminActive === 'desperdicio' ? 'active' : '' ?>">
      ⚖️ Registro de Sobras
    </a>

    <a href="../admin/funcionarios.php" class="nav-item <?= $adminActive === 'funcionarios' ? 'active' : '' ?>">
      👥 Equipe & Frequência
    </a>

    <a href="../admin/producao.php" class="nav-item <?= $adminActive === 'producao' ? 'active' : '' ?>">
      🍳 Produção de Refeições
    </a>

    <a href="../admin/lotacao.php" class="nav-item <?= $adminActive === 'lotacao' ? 'active' : '' ?>">
      🪑 Controle de Lotação
    </a>
  </nav>

  <!-- Logout Admin -->
  <div style="padding: 12px; margin-top:auto;">
    <a href="../auth/logout.php" class="nav-item" style="color:var(--accent-red);">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
      Sair do Admin
    </a>
  </div>
</aside>
