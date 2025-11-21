<?php
// /Reposteria_PWA/api/notify.php

// Incluimos el autoload de Composer y nuestras configuraciones
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/conexion.php'; // Nos da la variable $pdo

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

/**
 * Envía una notificación a todos los usuarios registrados
 * excepto a uno específico (el que origina la acción).
 *
 * @param string $title El título de la notificación.
 * @param string $body El cuerpo del mensaje.
 * @param int $excludeUserId El ID del usuario que NO debe recibir la notificación.
 */
function sendNotificationToAll($title, $body, $excludeUserId) {
    global $pdo; // Usamos la conexión $pdo de conexion.php

    try {
        // Inicializar Firebase Factory
        $factory = (new Factory)
            ->withServiceAccount(FCM_SERVICE_ACCOUNT_FILE);

        $messaging = $factory->createMessaging();

        // 1. Obtener todos los tokens EXCEPTO el del usuario actual
        // Tu tabla fcm_tokens es perfecta para esto
        $stmt = $pdo->prepare("SELECT token FROM fcm_tokens WHERE user_id != ?");
        $stmt->execute([$excludeUserId]);
        $tokens = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($tokens)) {
            error_log("[FCM] No hay otros tokens a los que notificar.");
            return; // No hay nadie a quien notificar
        }

        // 2. Crear el mensaje
        $message = CloudMessage::new()
            ->withWebPushConfig([
                'notification' => [
                    'title' => $title, // <--- TÍTULO MOVIDO AQUÍ
                    'body' => $body,   // <--- BODY MOVIDO AQUÍ
                    'icon' => '/Reposteria_PWA/favicon.png', 
                    'badge' => '/Reposteria_PWA/assets/img/icons/icon-192x192.png'
                ],
                'fcm_options' => [
                    'link' => '/Reposteria_PWA/dashboard.php' 
                ]
            ])
            ->withData([ // <--- AÑADIMOS ESTO
                'title' => $title,
                'body' => $body
            ]);

        // 3. Enviar el mensaje a múltiples dispositivos (multicast)
        $report = $messaging->sendMulticast($message, $tokens);

        // 4. (Opcional pero recomendado) Limpiar tokens inválidos
        if ($report->hasFailures()) {
            $invalidTokens = $report->invalidTokens();
            if (!empty($invalidTokens)) {
                // Prepara una consulta para eliminar múltiples tokens
                $placeholders = rtrim(str_repeat('?,', count($invalidTokens)), ',');
                $sql_delete = "DELETE FROM fcm_tokens WHERE token IN ($placeholders)";
                $stmt_delete = $pdo->prepare($sql_delete);
                $stmt_delete->execute($invalidTokens);
                error_log("[FCM Cleanup] Se eliminaron " . count($invalidTokens) . " tokens obsoletos.");
            }
        }

    } catch (\Throwable $e) {
        // Captura cualquier error (ej. credenciales mal, etc.)
        error_log("[FCM Send Error] " . $e->getMessage());
    }
}
?>