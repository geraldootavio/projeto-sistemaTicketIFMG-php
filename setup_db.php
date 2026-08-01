<?php
$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Conecta ao MySQL sem selecionar o BD primeiro
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // Cria o banco de dados ru_ifmg se não existir
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `ru_ifmg` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    $pdo->exec("USE `ru_ifmg`;");

    // Tabela usuarios
    $pdo->exec("CREATE TABLE IF NOT EXISTS `usuarios` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `matricula` varchar(20) NOT NULL,
      `cpf` varchar(14) NOT NULL,
      `email` varchar(150) NOT NULL,
      `data_nascimento` date DEFAULT '2000-01-01',
      `senha` varchar(255) NOT NULL,
      `nome` varchar(100) NOT NULL,
      `telefone` varchar(20) DEFAULT '',
      `saldo` decimal(10,2) DEFAULT 42.50,
      `qrcode_token` varchar(64) DEFAULT '',
      `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id`),
      UNIQUE KEY `matricula` (`matricula`),
      UNIQUE KEY `cpf` (`cpf`),
      UNIQUE KEY `email` (`email`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Tabela cardapio
    $pdo->exec("CREATE TABLE IF NOT EXISTS `cardapio` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `data_cardapio` date NOT NULL,
      `prato_principal` varchar(100) NOT NULL,
      `opcao_vegetariana` varchar(100) NOT NULL,
      `guarnicao` varchar(100) NOT NULL,
      `salada` varchar(100) NOT NULL,
      `sobremesa` varchar(100) NOT NULL,
      `suco` varchar(50) NOT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `data_cardapio` (`data_cardapio`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Tabela historico
    $pdo->exec("CREATE TABLE IF NOT EXISTS `historico` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `usuario_id` int(11) NOT NULL,
      `tipo` enum('compra','consumo') NOT NULL,
      `valor` decimal(10,2) NOT NULL,
      `descricao` varchar(255) NOT NULL,
      `data_hora` datetime DEFAULT current_timestamp(),
      PRIMARY KEY (`id`),
      KEY `usuario_id` (`usuario_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Tabela pesquisas_satisfacao
    $pdo->exec("CREATE TABLE IF NOT EXISTS `pesquisas_satisfacao` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `usuario_id` int(11) NOT NULL,
      `nota` int(11) NOT NULL,
      `sugestao` text DEFAULT NULL,
      `data_envio` datetime DEFAULT current_timestamp(),
      PRIMARY KEY (`id`),
      KEY `usuario_id` (`usuario_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Inserir usuário de teste "Matheus" se não existir
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE matricula = ? OR email = ?");
    $stmt->execute(['202310045', 'matheus@aluno.ifmg.edu.br']);
    if (!$stmt->fetch()) {
        $senhaHash = password_hash('123456', PASSWORD_DEFAULT);
        $stmtInsert = $pdo->prepare("INSERT INTO usuarios (matricula, cpf, email, data_nascimento, senha, nome, telefone, saldo, qrcode_token) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmtInsert->execute([
            '202310045',
            '123.456.789-00',
            'matheus@aluno.ifmg.edu.br',
            '2001-05-15',
            $senhaHash,
            'Matheus Carvalho Ribeiro',
            '+5531999999999',
            42.50,
            bin2hex(random_bytes(16))
        ]);
        echo "Usuário Matheus criado com sucesso!<br>";
    }

    echo "Banco de dados ru_ifmg configurado com sucesso!";

} catch (PDOException $e) {
    echo "Erro na configuracao do BD: " . $e->getMessage();
}
?>
