<?php
session_start();

// Si no hay una sesión de usuario, redirigir al login
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestor Amapola</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#F26522">
    
    <!-- Favicon -->
    <link rel="icon" href="favicon.ico" sizes="48x48">
    <link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="assets/img/icons/icon-192x192.png">

    <!-- Token CSRF -->
    <meta name="csrf-token" content="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
    
    <!-- SweetAlert -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Firebase -->
    <script src="https://www.gstatic.com/firebasejs/12.3.0/firebase-app-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/12.3.0/firebase-messaging-compat.js"></script>
    
    <script>
        // Configuración de Firebase (la que me proporcionaste)
        const firebaseConfig = {
            apiKey: "AIzaSyDpuh-Um5bw9H13L_t9ksllbnVg1Rl2LSw",
            authDomain: "reposteria-pwa-12345.firebaseapp.com",
            projectId: "reposteria-pwa-12345",
            storageBucket: "reposteria-pwa-12345.firebasestorage.app",
            messagingSenderId: "83560933210",
            appId: "1:83560933210:web:2f2e1f5a4723d38262b563"
        };

        // Inicializa Firebase
        if (!firebase.apps.length) {
            firebase.initializeApp(firebaseConfig);
        }
        
        // Exponemos los servicios globalmente para que app.js los use
        window.firebaseMessaging = firebase.messaging();
    </script>

    <!-- App.js -->
    <script type="module" src="assets/js/app.js"></script>
</head>

<body class="bg-gray-100">
    <div class="flex h-screen bg-brand-light-cream font-sans">
        
        <?php include 'views/_sidebar.php'; ?>

        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- INICIO: Cabecera Móvil -->
            <header class="md:hidden bg-white shadow-md p-4 flex justify-between items-center">
                <h1 class="font-serif-display text-xl font-bold text-brand-brown">Gestor Amapola</h1>
                <button id="mobile-menu-button" class="text-brand-brown focus:outline-none">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
                </button>
            </header>
            <!-- FIN: Cabecera Móvil -->

            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-brand-light-cream p-4 sm:p-8">
                <div id="content-area">
                    <!-- El contenido dinámico se cargará aquí -->
                </div>
            </main>
        </div>
    </div>

    <!-- Capa oscura para el fondo cuando el menú esté abierto -->
    <div id="sidebar-overlay" class="fixed inset-0 bg-black/50 z-20 hidden md:hidden"></div>

</body>
</html>

