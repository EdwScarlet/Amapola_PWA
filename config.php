<?php
// /Reposteria_PWA/config.php

/**
 * Configuración de Firebase Cloud Messaging (FCM) v1
 */

// El ID de tu proyecto de Firebase.
// Lo obtuviste de tu firebaseConfig.
define('FCM_PROJECT_ID', 'reposteria-pwa-12345');

// La ruta al archivo JSON de credenciales de tu cuenta de servicio.
// (El que ya subiste a la carpeta /api)
define('FCM_SERVICE_ACCOUNT_FILE', __DIR__ . '/api/firebase-creds.json');

?>