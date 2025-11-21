<?php
// api/logout.php
session_start();
header('Content-Type: application/json');

// 1. Verificar que la petición sea de tipo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'error' => 'Método no permitido.']);
    exit();
}

// 2. Validar Token CSRF
$token_enviado = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (empty($token_enviado) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token_enviado)) {
    http_response_code(403); // Forbidden
    echo json_encode(['success' => false, 'error' => 'Token CSRF inválido.']);
    exit();
}

// 3. Destruir la sesión (lógica original)
$_SESSION = array();

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// 4. Enviar respuesta JSON exitosa para que JS redirija
echo json_encode(['success' => true, 'redirect' => 'index.php']);
exit();
?>