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
      `is_admin` tinyint(1) DEFAULT 0,
      `tipo_usuario` enum('aluno','servidor','visitante') DEFAULT 'aluno',
      `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id`),
      UNIQUE KEY `matricula` (`matricula`),
      UNIQUE KEY `cpf` (`cpf`),
      UNIQUE KEY `email` (`email`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Tenta adicionar colunas caso a tabela já existisse previamente
    try {
        $pdo->exec("ALTER TABLE `usuarios` ADD COLUMN `is_admin` tinyint(1) DEFAULT 0;");
    } catch (PDOException $ex) {}

    try {
        $pdo->exec("ALTER TABLE `usuarios` ADD COLUMN `tipo_usuario` enum('aluno','servidor','visitante') DEFAULT 'aluno';");
    } catch (PDOException $ex) {}

    // Tabela config_precos (Configuração Financeira)
    $pdo->exec("CREATE TABLE IF NOT EXISTS `config_precos` (
      `tipo_usuario` enum('aluno','servidor','visitante') NOT NULL,
      `valor` decimal(10,2) NOT NULL,
      `atualizado_em` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
      PRIMARY KEY (`tipo_usuario`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Popula preços iniciais se a tabela estiver vazia
    $stmtPrecosCount = $pdo->query("SELECT COUNT(*) FROM config_precos");
    if ($stmtPrecosCount->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO `config_precos` (`tipo_usuario`, `valor`) VALUES 
            ('aluno', 5.00),
            ('servidor', 16.00),
            ('visitante', 25.00);");
    }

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
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE matricula = ? OR email = ? OR cpf = ?");
    $stmt->execute(['202310045', 'matheus@aluno.ifmg.edu.br', '123.456.789-00']);
    if (!$stmt->fetch()) {
        $senhaHash = password_hash('123456', PASSWORD_DEFAULT);
        $stmtInsert = $pdo->prepare("INSERT INTO usuarios (matricula, cpf, email, data_nascimento, senha, nome, telefone, saldo, qrcode_token, is_admin) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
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
        echo "Usuário Aluno (Matheus) criado com sucesso!<br>";
    }

    // Inserir usuário Administrador se não existir
    $stmtAdmin = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? OR matricula = ? OR cpf = ?");
    $stmtAdmin->execute(['admin@ifmg.edu.br', 'ADMIN001', '000.000.000-00']);
    if (!$stmtAdmin->fetch()) {
        $senhaAdminHash = password_hash('admin123', PASSWORD_DEFAULT);
        $stmtInsertAdmin = $pdo->prepare("INSERT INTO usuarios (matricula, cpf, email, data_nascimento, senha, nome, telefone, saldo, qrcode_token, is_admin) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
        $stmtInsertAdmin->execute([
            'ADMIN001',
            '000.000.000-00',
            'admin@ifmg.edu.br',
            '1990-01-01',
            $senhaAdminHash,
            'Administrador do RU',
            '+5531988888888',
            0.00,
            bin2hex(random_bytes(16))
        ]);
        echo "Usuário Administrador (admin@ifmg.edu.br) criado com sucesso!<br>";
    }

    echo "Banco de dados ru_ifmg configurado com sucesso!";

} catch (PDOException $e) {
    echo "Erro na configuracao do BD: " . $e->getMessage();
}
?>
