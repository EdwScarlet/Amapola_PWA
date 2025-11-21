<?php
// /Reposteria_PWA/api/save_token.php

header('Content-Type: application/json');
session_start();
require_once 'conexion.php'; // Nos da $pdo

// 1. Verificar que el usuario esté logueado
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401); // No autorizado
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado.']);
    exit();
}

// 2. Validar Token CSRF
$token_enviado = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (empty($token_enviado) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token_enviado)) {
    http_response_code(403); // Prohibido
    echo json_encode(['success' => false, 'message' => 'Token CSRF inválido.']);
    exit();
}

// 3. Obtener datos
$data = json_decode(file_get_contents('php://input'), true);
$fcm_token = $data['token'] ?? null;
$user_id = $_SESSION['usuario_id'];

if (empty($fcm_token)) {
    http_response_code(400); // Solicitud incorrecta
    echo json_encode(['success' => false, 'message' => 'No se proporcionó token.']);
    exit();
}

try {
    // 4. Guardar en la BBDD
    // Usamos "INSERT ... ON DUPLICATE KEY UPDATE" para manejar tokens existentes
    // Esto aprovecha tu clave única (user_id, token)
    $sql = "INSERT INTO fcm_tokens (user_id, token) VALUES (?, ?) 
            ON DUPLICATE KEY UPDATE timestamp = NOW()";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $fcm_token]);

    echo json_encode(['success' => true, 'message' => 'Token registrado exitosamente.']);

} catch (PDOException $e) {
    error_log('Error al guardar token FCM: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al guardar el token en la base de datos.']);
}

?>