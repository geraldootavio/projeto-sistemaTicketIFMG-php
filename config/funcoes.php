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
?>
