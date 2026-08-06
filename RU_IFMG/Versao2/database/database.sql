-- ============================================================
-- Pacote: database/database.sql
-- Banco de Dados: ru_ifmg
-- Sistema de Gestão do Restaurante Universitário IFMG
-- ============================================================

CREATE DATABASE IF NOT EXISTS `ru_ifmg` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ru_ifmg`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `tickets`;
DROP TABLE IF EXISTS `historico`;
DROP TABLE IF EXISTS `avaliacoes`;
DROP TABLE IF EXISTS `sugestoes`;
DROP TABLE IF EXISTS `usuarios`;
DROP TABLE IF EXISTS `cardapio`;
DROP TABLE IF EXISTS `estoque`;
DROP TABLE IF EXISTS `orcamentos`;
DROP TABLE IF EXISTS `desperdicio`;
DROP TABLE IF EXISTS `funcionarios`;
DROP TABLE IF EXISTS `producao`;
DROP TABLE IF EXISTS `admin_lotacao`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `usuarios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nome` VARCHAR(150) NOT NULL,
  `matricula` VARCHAR(20) NOT NULL UNIQUE,
  `cpf` VARCHAR(20) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `curso` VARCHAR(150) NOT NULL,
  `campus` VARCHAR(150) NOT NULL,
  `senha` VARCHAR(255) NOT NULL,
  `saldo` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `avatar` VARCHAR(10) NOT NULL DEFAULT 'MC',
  `perfil` ENUM('aluno', 'admin') NOT NULL DEFAULT 'aluno',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tickets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT NOT NULL,
  `codigo_ticket` VARCHAR(30) NOT NULL UNIQUE,
  `tipo` VARCHAR(50) NOT NULL DEFAULT 'Almoço/Jantar',
  `status` ENUM('ativo', 'utilizado', 'expirado') NOT NULL DEFAULT 'ativo',
  `validade` DATE NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `historico` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT NOT NULL,
  `tipo` ENUM('compra', 'uso') NOT NULL,
  `descricao` VARCHAR(255) NOT NULL,
  `valor` DECIMAL(10,2) NOT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'aprovado',
  `metodo` VARCHAR(50) NOT NULL DEFAULT 'Pix',
  `data_hora` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cardapio` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `data_ref` DATE NOT NULL,
  `dia_semana` VARCHAR(50) NOT NULL,
  `refeicao` ENUM('almoco', 'jantar') NOT NULL,
  `prato_principal` VARCHAR(255) NOT NULL,
  `guarnicao` VARCHAR(255) NOT NULL,
  `salada` VARCHAR(255) NOT NULL,
  `arroz` VARCHAR(255) NOT NULL,
  `feijao` VARCHAR(255) NOT NULL,
  `sobremesa` VARCHAR(255) NOT NULL,
  `suco` VARCHAR(255) NOT NULL,
  `vegano` VARCHAR(255) NOT NULL,
  `kcal` INT NOT NULL,
  `proteinas` VARCHAR(20) NOT NULL,
  `carboidratos` VARCHAR(20) NOT NULL,
  `gorduras` VARCHAR(20) NOT NULL,
  `fibras` VARCHAR(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `avaliacoes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT NOT NULL,
  `refeicao` ENUM('almoco', 'jantar') NOT NULL,
  `estrelas` INT NOT NULL CHECK (`estrelas` BETWEEN 1 AND 5),
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sugestoes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT NOT NULL,
  `texto` TEXT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `estoque` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `produto` VARCHAR(150) NOT NULL,
  `categoria` VARCHAR(100) NOT NULL DEFAULT 'Geral',
  `quantidade` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `unidade` VARCHAR(20) NOT NULL DEFAULT 'kg',
  `data_validade` DATE NOT NULL,
  `alerta_dias` INT NOT NULL DEFAULT 15,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orcamentos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `fornecedor` VARCHAR(150) NOT NULL,
  `item` VARCHAR(150) NOT NULL,
  `quantidade` DECIMAL(10,2) NOT NULL,
  `unidade` VARCHAR(20) NOT NULL DEFAULT 'kg',
  `valor_total` DECIMAL(10,2) NOT NULL,
  `status` ENUM('pendente', 'aprovado', 'rejeitado') NOT NULL DEFAULT 'pendente',
  `data_solicitacao` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `desperdicio` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `data_registro` DATE NOT NULL,
  `refeicao` ENUM('almoco', 'jantar') NOT NULL,
  `peso_sobra_limpa_kg` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `peso_resto_prato_kg` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `observacao` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `funcionarios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nome` VARCHAR(150) NOT NULL,
  `cargo` VARCHAR(100) NOT NULL,
  `status` ENUM('atuando', 'faltante', 'folga') NOT NULL DEFAULT 'atuando',
  `data_registro` DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `producao` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `data_ref` DATE NOT NULL,
  `refeicao` ENUM('almoco', 'jantar') NOT NULL,
  `meta_refeicoes` INT NOT NULL DEFAULT 500,
  `produzido` INT NOT NULL DEFAULT 0,
  `servido` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `admin_lotacao` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ocupacao_porcentagem` INT NOT NULL DEFAULT 67,
  `status_ru` ENUM('aberto', 'lotado', 'fechado') NOT NULL DEFAULT 'aberto',
  `mensagem_alerta` VARCHAR(255) DEFAULT 'Movimento normal no restaurante.',
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hash bcrypt válido para senha '123456'
-- $2y$10$nw/k0DKkRfX2H86.PxtL4OIG6GFuHzIBV/ybjdghfTTY3W.R0kWOG

INSERT INTO `usuarios` (`id`, `nome`, `matricula`, `cpf`, `email`, `curso`, `campus`, `senha`, `saldo`, `avatar`, `perfil`) 
VALUES (1, 'Matheus Carvalho Ribeiro', '202310045', '123.456.789-00', 'matheus.ribeiro@aluno.ifmg.edu.br', 'Engenharia de Computação', 'Campus Ouro Preto', '$2y$10$nw/k0DKkRfX2H86.PxtL4OIG6GFuHzIBV/ybjdghfTTY3W.R0kWOG', 42.50, 'MC', 'aluno');

INSERT INTO `usuarios` (`id`, `nome`, `matricula`, `cpf`, `email`, `curso`, `campus`, `senha`, `saldo`, `avatar`, `perfil`) 
VALUES (2, 'Administração RU IFMG', 'admin', '000.000.000-00', 'admin@ifmg.edu.br', 'Gestão Universitária', 'Campus Ouro Preto', '$2y$10$nw/k0DKkRfX2H86.PxtL4OIG6GFuHzIBV/ybjdghfTTY3W.R0kWOG', 0.00, 'AD', 'admin');

INSERT INTO `tickets` (`usuario_id`, `codigo_ticket`, `tipo`, `status`, `validade`) VALUES
(1, 'T-2026-0041', 'Almoço/Jantar', 'ativo', '2026-08-31'),
(1, 'T-2026-0042', 'Almoço/Jantar', 'ativo', '2026-08-31'),
(1, 'T-2026-0043', 'Almoço/Jantar', 'ativo', '2026-08-31');

INSERT INTO `historico` (`usuario_id`, `tipo`, `descricao`, `valor`, `status`, `metodo`, `data_hora`) VALUES
(1, 'compra', 'Compra de 3 tickets', 15.00, 'aprovado', 'Pix', '2026-07-22 10:32:00'),
(1, 'uso', 'Almoço utilizado', -5.00, 'utilizado', 'Ticket', '2026-07-22 12:05:00'),
(1, 'uso', 'Jantar utilizado', -5.00, 'utilizado', 'Ticket', '2026-07-21 18:48:00'),
(1, 'compra', 'Compra de 5 tickets', 25.00, 'aprovado', 'Cartão', '2026-07-19 09:15:00');

INSERT INTO `cardapio` (`data_ref`, `dia_semana`, `refeicao`, `prato_principal`, `guarnicao`, `salada`, `arroz`, `feijao`, `sobremesa`, `suco`, `vegano`, `kcal`, `proteinas`, `carboidratos`, `gorduras`, `fibras`) VALUES
('2026-07-23', 'Quinta-feira', 'almoco', 'Frango Grelhado ao Molho de Ervas', 'Batata Assada com Alecrim', 'Alface, Tomate e Cenoura Ralada', 'Arroz Integral e Branco', 'Feijão Carioca', 'Mousse de Maracujá', 'Laranja', 'Berinjela Grelhada com Tahine', 780, '38g', '95g', '22g', '12g'),
('2026-07-23', 'Quinta-feira', 'jantar', 'Peixe Assado ao Limão', 'Macarrão ao Alho e Óleo', 'Rúcula e Tomate Cereja', 'Arroz Branco', 'Feijão Preto', 'Banana', 'Manga', 'Tofu Grelhado com Legumes', 650, '34g', '80g', '18g', '9g');

INSERT INTO `estoque` (`produto`, `categoria`, `quantidade`, `unidade`, `data_validade`, `alerta_dias`) VALUES
('Arroz Tipo 1 (Saco 5kg)', 'Grãos e Cereais', 120.00, 'unidades', '2026-11-20', 30),
('Feijão Carioca (Saco 1kg)', 'Grãos e Cereais', 85.00, 'unidades', '2026-10-15', 30),
('Peito de Frango Congelado', 'Carnes e Proteínas', 45.00, 'kg', '2026-08-04', 7),
('Óleo de Soja (900ml)', 'Óleos e Condimentos', 60.00, 'unidades', '2026-12-30', 30),
('Leite Integral 1L', 'Laticínios', 12.00, 'Litros', '2026-07-28', 5),
('Tomate Fresco', 'Hortifruti', 25.00, 'kg', '2026-08-01', 3);

INSERT INTO `orcamentos` (`fornecedor`, `item`, `quantidade`, `unidade`, `valor_total`, `status`) VALUES
('Distribuidora Vale do Ouro', 'Peito de Frango (100kg)', 100.00, 'kg', 1850.00, 'aprovado'),
('Hortifruti Central Ouro Preto', 'Verduras e Legumes Variados', 1.00, 'lote', 640.00, 'pendente'),
('Laticínios Minas', 'Queijo Minas e Leite', 50.00, 'kg', 980.00, 'pendente');

INSERT INTO `desperdicio` (`data_registro`, `refeicao`, `peso_sobra_limpa_kg`, `peso_resto_prato_kg`, `observacao`) VALUES
('2026-07-22', 'almoco', 4.50, 8.20, 'Atendidos 480 alunos. Sobras dentro da meta.'),
('2026-07-22', 'jantar', 2.10, 3.40, 'Jantar com bom aproveitamento.');

INSERT INTO `funcionarios` (`nome`, `cargo`, `status`, `data_registro`) VALUES
('Dona Maria das Graças', 'Cozinheira Chefe', 'atuando', '2026-07-23'),
('Carlos Eduardo Silva', 'Auxiliar de Cozinha', 'atuando', '2026-07-23'),
('Ana Paula Santos', 'Atendimento / Catraca', 'atuando', '2026-07-23'),
('Roberto de Oliveira', 'Almoxarife', 'faltante', '2026-07-23');

INSERT INTO `producao` (`data_ref`, `refeicao`, `meta_refeicoes`, `produzido`, `servido`) VALUES
('2026-07-23', 'almoco', 500, 500, 420),
('2026-07-23', 'jantar', 350, 350, 290);

INSERT INTO `admin_lotacao` (`id`, `ocupacao_porcentagem`, `status_ru`, `mensagem_alerta`) VALUES
(1, 67, 'aberto', 'Movimento normal no restaurante.');
