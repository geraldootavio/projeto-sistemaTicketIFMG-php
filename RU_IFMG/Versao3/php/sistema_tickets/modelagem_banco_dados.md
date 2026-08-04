# Modelagem do Banco de Dados
## Sistema de Gestão de Tickets de Alimentação
**Dupla:** Alessandro e Geraldo  
**Sprint 2:** Modelagem do Banco de Dados (DER e Modelo Lógico)

---

## 1. Diagrama Entidade-Relacionamento (DER)

O diagrama a seguir representa as entidades do sistema, seus atributos e os relacionamentos com suas respectivas cardinalidades:

```mermaid
erDiagram
    USUARIOS ||--o{ ENTREGAS : "registra (1:N)"
    ALUNOS ||--o{ ENTREGAS : "recebe (1:N)"
    TICKETS ||--o| ENTREGAS : "pertence_a (1:1)"

    USUARIOS {
        int id PK
        string username UK
        string name
        string password
        datetime criado_em
    }

    ALUNOS {
        int id PK
        string matricula UK
        string nome
        string curso
        string turno
        string email
        enum status
        datetime cadastrado_em
    }

    TICKETS {
        int id PK
        string codigo_ticket UK
        enum tipo_refeicao
        decimal valor
        date data_validade
        enum status
        datetime cadastrado_em
    }

    ENTREGAS {
        int id PK
        int aluno_id FK
        int ticket_id FK, UK
        int usuario_id FK
        datetime data_entrega
        string observacao
    }
```

---

## 2. Modelo Lógico (Relacional)

Abaixo está o detalhamento estrutural de cada tabela do banco de dados `sistema_tickets`:

### Tabela `usuarios` (Operadores do Sistema)
Armazena os dados dos operadores e administradores que realizam login no sistema.

| Atributo | Tipo de Dado | Nulo? | Chave | Descrição / Restrições |
| :--- | :--- | :--- | :--- | :--- |
| `id` | INT | NÃO | **PK** | Identificador único autoincrementado |
| `username` | VARCHAR(50) | NÃO | **UK** | Nome de usuário de acesso (Único) |
| `name` | VARCHAR(100) | NÃO | - | Nome completo do operador |
| `password` | VARCHAR(255) | NÃO | - | Hash da senha (`password_hash`) |
| `criado_em` | DATETIME | SIM | - | Data/hora de cadastro (DEFAULT `CURRENT_TIMESTAMP`) |

---

### Tabela `alunos` (Estudantes Elegíveis)
Armazena as informações dos alunos cadastrados para receber os tickets de alimentação.

| Atributo | Tipo de Dado | Nulo? | Chave | Descrição / Restrições |
| :--- | :--- | :--- | :--- | :--- |
| `id` | INT | NÃO | **PK** | Identificador único autoincrementado |
| `matricula` | VARCHAR(20) | NÃO | **UK** | Matrícula acadêmica do aluno (Única) |
| `nome` | VARCHAR(100) | NÃO | - | Nome completo do aluno |
| `curso` | VARCHAR(100) | NÃO | - | Nome do curso do estudante |
| `turno` | VARCHAR(20) | NÃO | - | Turno (Matutino, Vespertino, Noturno, Integral) |
| `email` | VARCHAR(100) | SIM | - | E-mail de contato |
| `status` | ENUM | NÃO | - | Estado do cadastro (`Ativo`, `Inativo`) |
| `cadastrado_em` | DATETIME | SIM | - | Data/hora de inclusão no sistema |

---

### Tabela `tickets` (Tickets de Alimentação)
Armazena os tickets de alimentação cadastrados (individuais ou gerados em lote).

| Atributo | Tipo de Dado | Nulo? | Chave | Descrição / Restrições |
| :--- | :--- | :--- | :--- | :--- |
| `id` | INT | NÃO | **PK** | Identificador único autoincrementado |
| `codigo_ticket` | VARCHAR(30) | NÃO | **UK** | Código identificador único (ex: TCK-2026-001) |
| `tipo_refeicao` | ENUM | NÃO | - | Categoria (`Almoço`, `Jantar`, `Lanche`) |
| `valor` | DECIMAL(10,2)| NÃO | - | Valor monetário em reais (ex: 15.00) |
| `data_validade` | DATE | NÃO | - | Data limite para uso do ticket |
| `status` | ENUM | NÃO | - | Situação (`Disponível`, `Entregue`, `Cancelado`) |
| `cadastrado_em` | DATETIME | SIM | - | Data/hora de criação do ticket |

---

### Tabela `entregas` (Histórico de Transações)
Registra a entrega física do ticket de alimentação para o aluno.

| Atributo | Tipo de Dado | Nulo? | Chave | Descrição / Restrições |
| :--- | :--- | :--- | :--- | :--- |
| `id` | INT | NÃO | **PK** | Identificador único autoincrementado |
| `aluno_id` | INT | NÃO | **FK** | Referência ao aluno (`alunos.id`) |
| `ticket_id` | INT | NÃO | **FK, UK** | Referência única ao ticket (`tickets.id`) |
| `usuario_id` | INT | NÃO | **FK** | Referência ao operador logado (`usuarios.id`) |
| `data_entrega` | DATETIME | SIM | - | Data e hora exatas da entrega |
| `observacao` | VARCHAR(255) | SIM | - | Anotações adicionais do operador |

---

## 3. Integridade Referencial e Cardinalidades

1. **Relacionamento Aluno - Entregas (1 : N)**
   - **Cardinalidade:** Um `Aluno` pode possuir de `0` a `N` registros de `Entregas`.
   - **Regra:** Cada registro de `Entrega` pertence obrigatoriamente a exatamente `1` aluno (`FK aluno_id`). Se um aluno for excluído, suas entregas associadas possuem tratamento `ON DELETE CASCADE` ou inativação lógica para preservar histórico financeiro auditável.

2. **Relacionamento Ticket - Entregas (1 : 1)**
   - **Cardinalidade:** Um `Ticket` pode estar associado a no máximo `1` `Entrega`.
   - **Regra:** A chave estrangeira `ticket_id` possui restrição `UNIQUE` na tabela `entregas`, garantindo que um mesmo ticket jamais possa ser entregue duas vezes.

3. **Relacionamento Usuário Operador - Entregas (1 : N)**
   - **Cardinalidade:** Um `Usuario` operador pode registrar de `0` a `N` `Entregas`.
   - **Regra:** Mantém o rastreamento auditável de qual operador autorizou e efetuou a entrega do ticket.

---

## 4. Comandos DDL de Criação (SQL)

```sql
CREATE DATABASE IF NOT EXISTS `sistema_tickets` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `sistema_tickets`;

CREATE TABLE `usuarios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `criado_em` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `alunos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `matricula` VARCHAR(20) NOT NULL UNIQUE,
  `nome` VARCHAR(100) NOT NULL,
  `curso` VARCHAR(100) NOT NULL,
  `turno` VARCHAR(20) NOT NULL DEFAULT 'Matutino',
  `email` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('Ativo', 'Inativo') NOT NULL DEFAULT 'Ativo',
  `cadastrado_em` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `tickets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo_ticket` VARCHAR(30) NOT NULL UNIQUE,
  `tipo_refeicao` ENUM('Almoço', 'Jantar', 'Lanche') NOT NULL DEFAULT 'Almoço',
  `valor` DECIMAL(10, 2) NOT NULL DEFAULT 15.00,
  `data_validade` DATE NOT NULL,
  `status` ENUM('Disponível', 'Entregue', 'Cancelado') NOT NULL DEFAULT 'Disponível',
  `cadastrado_em` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `entregas` (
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
```
