<?php
/**
 * ===================================================================
 * Pacote: config/config.php
 * Configuração Geral e Conexão com o Banco de Dados (PDO / MySQL)
 * Restaurante Universitário - IFMG
 * ===================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ru_ifmg');

/**
 * Retorna a instância ativa da conexão PDO com o MySQL.
 * 
 * @return PDO
 */
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            die("<div style='color:red; font-family:sans-serif; padding:20px;'>
                    <h3>Erro de Conexão MySQL:</h3>
                    <p>" . htmlspecialchars($e->getMessage()) . "</p>
                    <p>Certifique-se de que o MySQL está ativo no XAMPP e que o banco <strong>ru_ifmg</strong> foi importado.</p>
                 </div>");
        }
    }
    return $pdo;
}

/**
 * Verifica se o usuário está autenticado na sessão.
 * Redireciona para o login do pacote auth se não estiver logado.
 */
function check_auth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../auth/login.php");
        exit;
    }
}

/**
 * Verifica se o usuário autenticado possui perfil de Administrador.
 */
function check_admin_auth() {
    check_auth();
    $user = get_logged_user();
    if (!$user || ($user['perfil'] ?? 'aluno') !== 'admin') {
        header("Location: ../student/index.php");
        exit;
    }
}

/**
 * Retorna o usuário logado na sessão.
 * 
 * @return array|null
 */
function get_logged_user() {
    if (!isset($_SESSION['user_id'])) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

/**
 * Sanitiza texto contra XSS.
 * 
 * @param string $data
 * @return string
 */
function sanitize($data) {
    return htmlspecialchars(trim($data ?? ''), ENT_QUOTES, 'UTF-8');
}
