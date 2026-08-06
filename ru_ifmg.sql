-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 06/08/2026 às 03:16
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `ru_ifmg`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `cardapio`
--

CREATE TABLE `cardapio` (
  `id` int(11) NOT NULL,
  `data_cardapio` date NOT NULL,
  `prato_principal` varchar(100) NOT NULL,
  `opcao_vegetariana` varchar(100) NOT NULL,
  `guarnicao` varchar(100) NOT NULL,
  `salada` varchar(100) NOT NULL,
  `sobremesa` varchar(100) NOT NULL,
  `suco` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `cardapio`
--

INSERT INTO `cardapio` (`id`, `data_cardapio`, `prato_principal`, `opcao_vegetariana`, `guarnicao`, `salada`, `sobremesa`, `suco`) VALUES
(1, '2026-07-17', 'Strogonoff de Frango', 'Grão de Bico ao Curry', 'Batata Palha e Arroz Branco', 'Alface, Tomate e Cenoura Ralada', 'Gelatina de Morango', 'Suco de Laranja'),
(2, '2026-08-05', 'Carne', 'Soja', 'Batata Cozida', 'Tomate', 'Gelatina', 'Maracuja');

-- --------------------------------------------------------

--
-- Estrutura para tabela `config_precos`
--

CREATE TABLE `config_precos` (
  `tipo_usuario` enum('aluno','servidor','visitante') NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `atualizado_em` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `config_precos`
--

INSERT INTO `config_precos` (`tipo_usuario`, `valor`, `atualizado_em`) VALUES
('aluno', 5.00, '2026-08-06 00:50:39'),
('servidor', 16.00, '2026-08-06 00:50:39'),
('visitante', 30.00, '2026-08-06 00:53:55');

-- --------------------------------------------------------

--
-- Estrutura para tabela `historico`
--

CREATE TABLE `historico` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `tipo` enum('compra','consumo') NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `descricao` varchar(255) NOT NULL,
  `data_hora` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `historico`
--

INSERT INTO `historico` (`id`, `usuario_id`, `tipo`, `valor`, `descricao`, `data_hora`) VALUES
(1, 1, 'compra', 3.50, 'Compra Online de Crédito (PIX/Cartão)', '2026-07-23 20:02:42'),
(2, 4, 'compra', 25.00, 'Recarga Manual (Atendimento Admin)', '2026-08-05 21:22:31'),
(3, 4, 'consumo', 5.00, 'Consumo de Refeição no RU (Catraca)', '2026-08-05 21:23:49'),
(4, 4, 'consumo', 5.00, 'Consumo de Refeição no RU (Catraca)', '2026-08-05 21:32:03'),
(5, 6, 'compra', 15.00, 'Compra de 3 tickets', '2026-08-05 21:36:02'),
(6, 4, 'consumo', 5.00, 'Consumo de Refeição no RU (Catraca)', '2026-08-05 21:40:52');

-- --------------------------------------------------------

--
-- Estrutura para tabela `pesquisas_satisfacao`
--

CREATE TABLE `pesquisas_satisfacao` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `nota` int(11) NOT NULL CHECK (`nota` >= 1 and `nota` <= 5),
  `sugestao` text DEFAULT NULL,
  `data_envio` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `matricula` varchar(20) NOT NULL,
  `cpf` varchar(14) NOT NULL,
  `email` varchar(150) NOT NULL,
  `data_nascimento` date NOT NULL,
  `senha` varchar(255) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `telefone` varchar(20) NOT NULL,
  `saldo` decimal(10,2) DEFAULT 0.00,
  `qrcode_token` varchar(64) NOT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_admin` tinyint(1) DEFAULT 0,
  `tipo_usuario` enum('aluno','servidor','visitante') DEFAULT 'aluno'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `usuarios`
--

INSERT INTO `usuarios` (`id`, `matricula`, `cpf`, `email`, `data_nascimento`, `senha`, `nome`, `telefone`, `saldo`, `qrcode_token`, `criado_em`, `is_admin`, `tipo_usuario`) VALUES
(1, '20231010', '123.456.789-00', 'aluno@ifmg.edu.br', '2000-01-01', '123456', 'Estudante IFMG Ouro Preto', '+5531999999999', 18.50, '766f370893b7d6f0a129a6b48679dfac98d6fa9b3a6d545687f05ce9e6072698', '2026-07-17 22:23:08', 0, 'aluno'),
(4, '0115269', '136458765498', 'geraotavio@hotmail.com', '1997-08-04', '$2y$10$n8UtkhE6H77vPvHhHsi3ZeV1OCOwwMDy6AfHYLIowUMDngl1EFVUG', 'Geraldo', '', 10.00, '96ad7b7830eb737863265826402f56d91fbbfb8186e592765b2389b129fbe274', '2026-08-06 00:13:06', 0, 'aluno'),
(5, 'ADMIN001', '000.000.000-00', 'admin@ifmg.edu.br', '1990-01-01', '$2y$10$P8u7SW9D4ohbb43OaHmAF.Q0oLDmtC62JScEIVNykcRU2UIe63P22', 'Administrador do RU', '+5531988888888', 0.00, '76bd2ac4c0953b724b8447ca1263002d', '2026-08-06 00:18:33', 1, 'aluno'),
(6, '0115267', '13654878596', 'alessandro@email.com', '1997-08-04', '$2y$10$INymqfY/ZUvKXFxhXs6WNeNw0LJ8hZTAonJr1lB8O8HAi91cYYjPu', 'Alessandro', '', 15.00, '1b72c33041dee9e1f23e8bc5e1c87e5c20537972624767c1b1bdfb3b56c84436', '2026-08-06 00:35:39', 0, 'aluno');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `cardapio`
--
ALTER TABLE `cardapio`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `data_cardapio` (`data_cardapio`);

--
-- Índices de tabela `config_precos`
--
ALTER TABLE `config_precos`
  ADD PRIMARY KEY (`tipo_usuario`);

--
-- Índices de tabela `historico`
--
ALTER TABLE `historico`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Índices de tabela `pesquisas_satisfacao`
--
ALTER TABLE `pesquisas_satisfacao`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Índices de tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `matricula` (`matricula`),
  ADD UNIQUE KEY `cpf` (`cpf`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `cardapio`
--
ALTER TABLE `cardapio`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de tabela `historico`
--
ALTER TABLE `historico`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `pesquisas_satisfacao`
--
ALTER TABLE `pesquisas_satisfacao`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `historico`
--
ALTER TABLE `historico`
  ADD CONSTRAINT `historico_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Restrições para tabelas `pesquisas_satisfacao`
--
ALTER TABLE `pesquisas_satisfacao`
  ADD CONSTRAINT `pesquisas_satisfacao_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
