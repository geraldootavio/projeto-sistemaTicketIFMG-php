<?php
session_start();
require_once 'config/db.php';
require_once 'config/funcoes.php';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <meta name="theme-color" content="#04140d" />
    <title>RU IFMG — App Mobile Estudante (React + TypeScript)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <link rel="stylesheet" href="src/css/estilo_mobile.css" />
</head>
<body>
    <div id="root"></div>

    <!-- React App Engine -->
    <script type="module" src="src/main.tsx"></script>
</body>
</html>