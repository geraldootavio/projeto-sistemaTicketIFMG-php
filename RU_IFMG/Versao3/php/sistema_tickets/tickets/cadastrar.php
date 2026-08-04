<?php
/**
 * Cadastro de Tickets (CRUD - Create)
 * Permite cadastrar ticket individual ou lote de tickets.
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

$page_title = "Cadastrar Tickets";
require_once "../includes/verifica_login.php";
require_once "../includes/conexao.php";

$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $modo = $_POST["modo"] ?? "individual"; // "individual" ou "lote"
    $tipo_refeicao = $_POST["tipo_refeicao"] ?? "Almoço";
    $valor = filter_input(INPUT_POST, 'valor', FILTER_VALIDATE_FLOAT) ?: 15.00;
    $data_validade = $_POST["data_validade"] ?? "";

    if (empty($data_validade)) {
        $erro = "Por favor, informe a data de validade dos tickets.";
    } else {
        try {
            if ($modo === "individual") {
                $codigo_ticket = trim($_POST["codigo_ticket"] ?? "");
                
                if (empty($codigo_ticket)) {
                    // Se estiver vazio, gera um código automático sequencial
                    $codigo_ticket = "TCK-" . date('Y') . "-" . str_pad(rand(100, 999), 3, "0", STR_PAD_LEFT);
                }

                // Verifica duplicidade
                $stmt_check = $pdo->prepare("SELECT id FROM tickets WHERE codigo_ticket = :codigo LIMIT 1");
                $stmt_check->bindValue(":codigo", $codigo_ticket);
                $stmt_check->execute();

                if ($stmt_check->rowCount() > 0) {
                    $erro = "O código de ticket <strong>" . htmlspecialchars($codigo_ticket) . "</strong> já foi cadastrado.";
                } else {
                    $sql = "INSERT INTO tickets (codigo_ticket, tipo_refeicao, valor, data_validade, status)
                            VALUES (:codigo, :tipo, :valor, :validade, 'Disponível')";
                    
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindValue(":codigo", $codigo_ticket);
                    $stmt->bindValue(":tipo", $tipo_refeicao);
                    $stmt->bindValue(":valor", $valor);
                    $stmt->bindValue(":validade", $data_validade);

                    if ($stmt->execute()) {
                        header("Location: listar.php?sucesso=1");
                        exit;
                    }
                }
            } elseif ($modo === "lote") {
                $quantidade = filter_input(INPUT_POST, 'quantidade', FILTER_VALIDATE_INT) ?: 5;
                $prefixo = trim($_POST["prefixo"] ?? "TCK-" . date('Y'));

                $inseridos = 0;
                $stmt = $pdo->prepare("INSERT INTO tickets (codigo_ticket, tipo_refeicao, valor, data_validade, status)
                                       VALUES (:codigo, :tipo, :valor, :validade, 'Disponível')");

                // Descobre a última sequência cadastrada para o lote
                $stmt_seq = $pdo->query("SELECT MAX(id) FROM tickets");
                $ultimo_id = (int)$stmt_seq->fetchColumn();

                for ($i = 1; $i <= $quantidade; $i++) {
                    $num_seq = str_pad($ultimo_id + $i, 3, "0", STR_PAD_LEFT);
                    $cod_gerado = "{$prefixo}-{$num_seq}";

                    $stmt->bindValue(":codigo", $cod_gerado);
                    $stmt->bindValue(":tipo", $tipo_refeicao);
                    $stmt->bindValue(":valor", $valor);
                    $stmt->bindValue(":validade", $data_validade);

                    if ($stmt->execute()) {
                        $inseridos++;
                    }
                }

                header("Location: listar.php?sucesso=1&msg=" . urlencode("Lote de {$inseridos} tickets criado com sucesso!"));
                exit;
            }
        } catch (PDOException $e) {
            $erro = "Erro no banco de dados: " . $e->getMessage();
        }
    }
}

require_once "../includes/header.php";
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-7">
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="fw-bold mb-0"><i class="bi bi-plus-square text-warning me-2"></i>Cadastrar Tickets</h3>
            <a href="listar.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
        </div>

        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $erro ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card form-card p-4">
            
            <!-- Seleção de Modo (Individual vs Lote) -->
            <ul class="nav nav-pills nav-justified mb-4" id="ticketTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold" id="ind-tab" data-bs-toggle="pill" data-bs-target="#ind-tab-pane" type="button" role="tab">
                        <i class="bi bi-ticket me-1"></i> Ticket Individual
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold" id="lote-tab" data-bs-toggle="pill" data-bs-target="#lote-tab-pane" type="button" role="tab">
                        <i class="bi bi-stack me-1"></i> Gerar em Lote
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="ticketTabContent">
                
                <!-- Formulário Individual -->
                <div class="tab-pane fade show active" id="ind-tab-pane" role="tabpanel">
                    <form method="POST" action="cadastrar.php">
                        <input type="hidden" name="modo" value="individual">

                        <div class="mb-3">
                            <label for="codigo_ticket" class="form-label">Código do Ticket</label>
                            <input type="text" name="codigo_ticket" id="codigo_ticket" class="form-control" 
                                   placeholder="Ex: TCK-2026-099 (deixe vazio para gerar automaticamente)">
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="tipo_refeicao" class="form-label">Tipo de Refeição <span class="text-danger">*</span></label>
                                <select name="tipo_refeicao" class="form-select" required>
                                    <option value="Almoço" selected>Almoço</option>
                                    <option value="Jantar">Jantar</option>
                                    <option value="Lanche">Lanche</option>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="valor" class="form-label">Valor (R$) <span class="text-danger">*</span></label>
                                <input type="number" step="0.50" name="valor" class="form-control" value="15.00" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="data_validade" class="form-label">Data de Validade <span class="text-danger">*</span></label>
                            <input type="date" name="data_validade" class="form-control" value="<?= date('Y-12-31') ?>" required>
                        </div>

                        <button type="submit" class="btn btn-warning fw-bold px-4 py-2 text-dark">
                            <i class="bi bi-save me-1"></i> Cadastrar Ticket
                        </button>
                    </form>
                </div>

                <!-- Formulário em Lote -->
                <div class="tab-pane fade" id="lote-tab-pane" role="tabpanel">
                    <form method="POST" action="cadastrar.php">
                        <input type="hidden" name="modo" value="lote">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="prefixo" class="form-label">Prefixo dos Códigos</label>
                                <input type="text" name="prefixo" class="form-control" value="TCK-<?= date('Y') ?>" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="quantidade" class="form-label">Quantidade de Tickets <span class="text-danger">*</span></label>
                                <input type="number" name="quantidade" class="form-control" min="1" max="100" value="10" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="tipo_refeicao_lote" class="form-label">Tipo de Refeição <span class="text-danger">*</span></label>
                                <select name="tipo_refeicao" id="tipo_refeicao_lote" class="form-select" required>
                                    <option value="Almoço" selected>Almoço</option>
                                    <option value="Jantar">Jantar</option>
                                    <option value="Lanche">Lanche</option>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="valor_lote" class="form-label">Valor Cada Ticket (R$)</label>
                                <input type="number" step="0.50" name="valor" id="valor_lote" class="form-control" value="15.00" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="data_validade_lote" class="form-label">Data de Validade para Todo o Lote <span class="text-danger">*</span></label>
                            <input type="date" name="data_validade" id="data_validade_lote" class="form-control" value="<?= date('Y-12-31') ?>" required>
                        </div>

                        <button type="submit" class="btn btn-warning fw-bold px-4 py-2 text-dark">
                            <i class="bi bi-stack me-1"></i> Gerar Lote de Tickets
                        </button>
                    </form>
                </div>

            </div>

        </div>

    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
