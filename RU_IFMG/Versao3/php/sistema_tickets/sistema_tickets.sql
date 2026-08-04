-- ============================================================
-- Banco de Dados: sistema_tickets
-- Projeto: Sistema de Gestão de Tickets de Alimentação
-- Dupla: Alessandro e Geraldo
-- ============================================================

CREATE DATABASE IF NOT EXISTS `sistema_tickets` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `sistema_tickets`;

-- ------------------------------------------------------------
-- Tabela: usuarios (Operadores/Administradores do sistema)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `criado_em` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: alunos (Estudantes cadastrados para receber tickets)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `alunos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `matricula` VARCHAR(20) NOT NULL UNIQUE,
  `nome` VARCHAR(100) NOT NULL,
  `curso` VARCHAR(100) NOT NULL,
  `turno` VARCHAR(20) NOT NULL DEFAULT 'Matutino',
  `email` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('Ativo', 'Inativo') NOT NULL DEFAULT 'Ativo',
  `cadastrado_em` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: tickets (Tickets de alimentação cadastrados)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tickets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo_ticket` VARCHAR(30) NOT NULL UNIQUE,
  `tipo_refeicao` ENUM('Almoço', 'Jantar', 'Lanche') NOT NULL DEFAULT 'Almoço',
  `valor` DECIMAL(10, 2) NOT NULL DEFAULT 12.00,
  `data_validade` DATE NOT NULL,
  `status` ENUM('Disponível', 'Entregue', 'Cancelado') NOT NULL DEFAULT 'Disponível',
  `cadastrado_em` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabela: entregas (Registro do histórico de entrega de tickets)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `entregas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `aluno_id` INT NOT NULL,
  `ticket_id` INT NOT NULL UNIQUE,
  `usuario_id` INT NOT NULL,
  `data_entrega` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `observacao` VARCHAR(255) DEFAULT NULL,
  FOREIGN KEY (`aluno_id`) REFERENCES `alunos`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Inserção de Dados Iniciais de Teste (Seeds)
-- ============================================================

-- Usuários padrão (Senha para ambos é '123' em hash password_hash)
INSERT INTO `usuarios` (`id`, `username`, `name`, `password`) VALUES
(1, 'alessandro', 'Alessandro Silva', '$2y$10$5bM8E1W6g6yeNUTsqQrypeSLWjnxdt/OJquqtuY8kwYYG4112W/xm'),
(2, 'geraldo', 'Geraldo Oliveira', '$2y$10$5bM8E1W6g6yeNUTsqQrypeSLWjnxdt/OJquqtuY8kwYYG4112W/xm'),
(3, 'admin', 'Administrador', '$2y$10$5bM8E1W6g6yeNUTsqQrypeSLWjnxdt/OJquqtuY8kwYYG4112W/xm');

-- Alunos de teste
INSERT INTO `alunos` (`id`, `matricula`, `nome`, `curso`, `turno`, `email`, `status`) VALUES
(1, '2024001', 'Carlos Eduardo Santos', 'Análise e Desenvolvimento de Sistemas', 'Noturno', 'carlos@estudante.edu.br', 'Ativo'),
(2, '2024002', 'Mariana Alcantara', 'Engenharia de Software', 'Matutino', 'mariana@estudante.edu.br', 'Ativo'),
(3, '2024003', 'Beatriz Lima', 'Sistemas de Informação', 'Vespertino', 'beatriz@estudante.edu.br', 'Ativo'),
(4, '2024004', 'Lucas Rodrigues', 'Redes de Computadores', 'Noturno', 'lucas@estudante.edu.br', 'Inativo');

-- Tickets de teste
INSERT INTO `tickets` (`id`, `codigo_ticket`, `tipo_refeicao`, `valor`, `data_validade`, `status`) VALUES
(1, 'TCK-2026-001', 'Almoço', 15.00, '2026-12-31', 'Entregue'),
(2, 'TCK-2026-002', 'Jantar', 15.00, '2026-12-31', 'Entregue'),
(3, 'TCK-2026-003', 'Almoço', 15.00, '2026-12-31', 'Disponível'),
(4, 'TCK-2026-004', 'Almoço', 15.00, '2026-12-31', 'Disponível'),
(5, 'TCK-2026-005', 'Jantar', 15.00, '2026-12-31', 'Disponível');

-- Histórico de entregas de teste
INSERT INTO `entregas` (`id`, `aluno_id`, `ticket_id`, `usuario_id`, `data_entrega`, `observacao`) VALUES
(1, 1, 1, 1, CURRENT_TIMESTAMP - INTERVAL 2 DAY, 'Entrega realizada no refeitório central'),
(2, 2, 2, 2, CURRENT_TIMESTAMP - INTERVAL 1 DAY, 'Entrega turno noturno');
