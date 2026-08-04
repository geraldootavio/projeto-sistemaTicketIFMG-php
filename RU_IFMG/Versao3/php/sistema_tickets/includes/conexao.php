<?php
/**
 * Conexão com o Banco de Dados utilizando PDO (PHP Data Objects)
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

$host = "localhost";
$dbname = "sistema_tickets";
$user = "root";
$password = "";

try {
    // Instancia a conexão PDO com suporte a UTF-8
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $password
    );

    // Configura o PDO para lançar exceções em caso de erros SQL
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Se falhar a conexão com 'sistema_tickets', tenta conectar ao MySQL sem DB para instruir o usuário
    die("
        <div style='font-family: Arial; padding: 20px; background: #f8d7da; color: #721c24; border-radius: 8px; margin: 30px auto; max-width: 600px;'>
            <h2>Erro de Conexão com o Banco de Dados!</h2>
            <p><strong>Mensagem:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
            <hr>
            <p>Certifique-se de importar o arquivo <code>sistema_tickets.sql</code> no seu MySQL/phpMyAdmin antes de acessar o sistema.</p>
        </div>
    ");
}
