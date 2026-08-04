<?php

session_start();

if (!isset($_SESSION["id"])) {
    header("Location: ../index.php");
    exit;
}

require_once "../includes/conexao.php";

$sql = "SELECT id, name, username FROM usuarios ORDER BY name";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">
    <title>Usuários Cadastrados</title>

    <style>

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:Arial, Helvetica, sans-serif;
        }


        .container{

            width:90%;
            max-width:1000px;
            margin:40px auto;

        }

        h2{

            margin-bottom:20px;

        }

        .topo{

            display:flex;
            justify-content:space-between;
            margin-bottom:20px;

        }

        a{

            text-decoration:none;

        }

        .novo{

            background:#198754;
            color:white;
            padding:10px 18px;
            border-radius:5px;

        }

        table{

            width:100%;
            border-collapse:collapse;
            background:white;

        }

        th{

            background:#0d6efd;
            color:white;
            padding:12px;

        }

        td{

            padding:12px;
            border-bottom:1px solid #ddd;

        }

        tr:hover{

            background:#f8f9fa;

        }

        .editar{

            background:#ffc107;
            color:black;
            padding:6px 10px;
            border-radius:4px;

        }

        .excluir{

            background:#dc3545;
            color:white;
            padding:6px 10px;
            border-radius:4px;

        }

        .voltar{

            display:inline-block;
            margin-top:20px;

        }

    </style>

</head>

<body>

<div class="container">

    <div class="topo">

        <h2>Usuários Cadastrados</h2>

        <a class="novo" href="cadastrar.php">
            Novo Usuário
        </a>

    </div>

    <table>

        <tr>

            <th>ID</th>
            <th>Nome</th>
            <th>Usuário</th>
            <th>Ações</th>

        </tr>

        <?php foreach($usuarios as $usuario): ?>

        <tr>

            <td><?= $usuario["id"] ?></td>

            <td><?= htmlspecialchars($usuario["name"]) ?></td>

            <td><?= htmlspecialchars($usuario["username"]) ?></td>

            <td>

                <a
                    class="editar"
                    href="editar.php?id=<?= $usuario["id"] ?>">
                    Editar
                </a>

                <a
                    class="excluir"
                    href="excluir.php?id=<?= $usuario["id"] ?>"
                    onclick="return confirm('Deseja realmente excluir este usuário?');">
                    Excluir
                </a>

            </td>

        </tr>

        <?php endforeach; ?>

    </table>

    <a class="voltar" href="../dashboard.php">
        ← Voltar ao Dashboard
    </a>

</div>

</body>
</html>