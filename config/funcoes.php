<?php
// Função para gerar ou renovar token do QR Code (Evita fraudes e prints de tela)
function renovarQrCode($pdo, $usuario_id) {
    $novo_token = hash('sha256', $usuario_id . time() . bin2hex(random_bytes(10)));
    $stmt = $pdo->prepare("UPDATE usuarios SET qrcode_token = ? WHERE id = ?");
    $stmt->execute([$novo_token, $usuario_id]);
    return $novo_token;
}

// Simulação de Integração com Gateway SMS (Ex: Twilio, Z-API ou TotalVoice)
function dispararSmsPesquisa($telefone, $nome, $usuario_id) {
    // Link único para a pesquisa de satisfação
    $link = "http://localhost/ru-ifmg/pesquisa.php?u=" . urlencode(base64_encode($usuario_id));
    
    $mensagem = "Olá, {$nome}! Você acabou de utilizar o RU IFMG - Ouro Preto. Avalie sua refeição e deixe sugestões em: {$link}";
    
    // REGISTRO DE LOG DO SMS (Simulando o envio real pela API)
    $logFile = __DIR__ . '/../sms_enviados.log';
    file_put_contents($logFile, "[" . date('Y-m-d H:i:s') . "] PARA: {$telefone} | MSG: {$mensagem}" . PHP_EOL, FILE_APPEND);
    
    return true;
}

// Retorna a data e hora formatadas em português (ex: Sábado, 01 de agosto de 2026 às 12:50)
function getDataHoraFormatadaPTBR() {
    date_default_timezone_set('America/Sao_Paulo');
    $dias_semana = [
        'Sunday'    => 'Domingo',
        'Monday'    => 'Segunda-feira',
        'Tuesday'   => 'Terça-feira',
        'Wednesday' => 'Quarta-feira',
        'Thursday'  => 'Quinta-feira',
        'Friday'    => 'Sexta-feira',
        'Saturday'  => 'Sábado'
    ];
    $meses = [
        1  => 'janeiro',
        2  => 'fevereiro',
        3  => 'março',
        4  => 'abril',
        5  => 'maio',
        6  => 'junho',
        7  => 'julho',
        8  => 'agosto',
        9  => 'setembro',
        10 => 'outubro',
        11 => 'novembro',
        12 => 'dezembro'
    ];

    $dia_semana = $dias_semana[date('l')];
    $dia = date('d');
    $mes = $meses[(int)date('n')];
    $ano = date('Y');
    $hora = date('H:i');

    return "{$dia_semana}, {$dia} de {$mes} de {$ano} às {$hora}";
}

// Retorna saudação adequada com base no horário atual
function getSaudacaoAtual() {
    date_default_timezone_set('America/Sao_Paulo');
    $hora = (int)date('H');
    if ($hora >= 5 && $hora < 12) {
        return 'Bom dia';
    } elseif ($hora >= 12 && $hora < 18) {
        return 'Boa tarde';
    } else {
        return 'Boa noite';
    }
}

// Retorna os preços de refeição parametrizados por categoria
function obterPrecosRefeicao($pdo) {
    $precos = [
        'aluno'     => 5.00,
        'servidor'  => 16.00,
        'visitante' => 25.00
    ];

    try {
        $stmt = $pdo->query("SELECT tipo_usuario, valor FROM config_precos");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $precos[$row['tipo_usuario']] = floatval($row['valor']);
        }
    } catch (PDOException $e) {
        // Usa valores padrão em caso de exceção de tabela
    }

    return $precos;
}

// Retorna o valor cobrado para um tipo específico de usuário
function obterPrecoPorTipo($pdo, $tipo) {
    $precos = obterPrecosRefeicao($pdo);
    $tipo = strtolower(trim($tipo));
    return $precos[$tipo] ?? 5.00;
}

// Salva e atualiza os preços das categorias no banco de dados
function atualizarPrecosRefeicao($pdo, $preco_aluno, $preco_servidor, $preco_visitante) {
    $stmt = $pdo->prepare("
        INSERT INTO config_precos (tipo_usuario, valor) VALUES 
        ('aluno', ?),
        ('servidor', ?),
        ('visitante', ?)
        ON DUPLICATE KEY UPDATE valor = VALUES(valor)
    ");
    return $stmt->execute([
        floatval($preco_aluno),
        floatval($preco_servidor),
        floatval($preco_visitante)
    ]);
}

// Retorna o rótulo amigável do tipo de usuário
function getRotuloTipoUsuario($tipo) {
    switch (strtolower(trim($tipo))) {
        case 'servidor':
            return 'Servidor / Docente';
        case 'visitante':
            return 'Visitante';
        case 'aluno':
        default:
            return 'Estudante (Aluno)';
    }
}
?>
