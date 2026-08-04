<?php

require_once "includes/verifica_login.php";

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">
    <title>Dashboard</title>

    <style>

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
        }

        body{
            font-family:Arial, Helvetica, sans-serif;
            background:#f4f4f4;
        }

        header{

            background:#0d6efd;
            color:white;
            padding:20px;

            display:flex;
            justify-content:space-between;
            align-items:center;

        }

        header a{

            color:white;
            text-decoration:none;
            background:#dc3545;
            padding:10px 18px;
            border-radius:5px;

        }

        .container{

            width:90%;
            max-width:1000px;
            margin:40px auto;

        }

        .cards{

            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
            gap:20px;

        }

        .card{

            background:white;
            padding:25px;
            border-radius:8px;
            box-shadow:0 0 10px rgba(0,0,0,.1);
            text-align:center;

        }

        .card h3{

            margin-bottom:15px;

        }

        .card a{

            display:inline-block;
            margin-top:10px;
            padding:10px 20px;
            background:#198754;
            color:white;
            text-decoration:none;
            border-radius:5px;

        }

    </style>

</head>

<body>

<header>

    <div>

        <h2>Sistema de Usuários</h2>

        <p>
            Bem-vindo,
            <strong><?= htmlspecialchars($_SESSION["name"]) ?></strong>
        </p>

    </div>

    <a href="logout.php">
        Sair
    </a>

</header>

<div class="container">

    <div class="cards">

        <div class="card">

            <h3>Cadastrar Usuário</h3>

            <p>Novo cadastro de usuário.</p>

            <a href="usuarios/cadastrar.php">
                Acessar
            </a>

        </div>

        <div class="card">

            <h3>Listar Usuários</h3>

            <p>Visualizar usuários cadastrados.</p>

            <a href="usuarios/listar.php">
                Acessar
            </a>

        </div>

        <div class="card">

            <h3>Editar Usuários</h3>

            <p>Alterar informações dos usuários.</p>

            <a href="usuarios/listar.php">
                Acessar
            </a>

        </div>

    </div>

</div>

</body>
</html>