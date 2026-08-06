<?php
session_start();
require_once 'config/db.php';
require_once 'config/funcoes.php';

// Garante que apenas administradores logados possam consultar
if (empty($_SESSION['usuario_id']) || empty($_SESSION['is_admin'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Acesso negado']);
    exit();
}

header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');
$precos = obterPrecosRefeicao($pdo);

try {
    if (strlen($q) > 0) {
        $param = "%{$q}%";
        $stmt = $pdo->prepare("
            SELECT id, nome, matricula, cpf, email, saldo, tipo_usuario 
            FROM usuarios 
            WHERE is_admin = 0 
              AND (nome LIKE ? OR matricula LIKE ? OR cpf LIKE ? OR email LIKE ?)
            ORDER BY nome ASC 
            LIMIT 10
        ");
        $stmt->execute([$param, $param, $param, $param]);
    } else {
        $stmt = $pdo->query("
            SELECT id, nome, matricula, cpf, email, saldo, tipo_usuario 
            FROM usuarios 
            WHERE is_admin = 0 
            ORDER BY nome ASC 
            LIMIT 10
        ");
    }

    $alunos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($alunos as &$aluno) {
        $tipo = strtolower(trim($aluno['tipo_usuario'] ?? 'aluno'));
        $preco_refeicao = $precos[$tipo] ?? 5.00;
        
        $aluno['tipo_usuario'] = $tipo;
        $aluno['tipo_rotulo'] = getRotuloTipoUsuario($tipo);
        $aluno['preco_refeicao'] = $preco_refeicao;
        $aluno['preco_refeicao_formatado'] = 'R$ ' . number_format($preco_refeicao, 2, ',', '.');
        $aluno['saldo_formatado'] = 'R$ ' . number_format((float)$aluno['saldo'], 2, ',', '.');
    }

    echo json_encode($alunos);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
exit();
