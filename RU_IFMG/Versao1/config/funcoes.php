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
?>
