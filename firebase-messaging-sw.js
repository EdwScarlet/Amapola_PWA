// /Reposteria_PWA/firebase-messaging-sw.js

// Importar los scripts de Firebase (versión compat)
importScripts("https://www.gstatic.com/firebasejs/12.3.0/firebase-app-compat.js");
importScripts("https://www.gstatic.com/firebasejs/12.3.0/firebase-messaging-compat.js");

// --- 1. CONFIGURACIÓN DE FIREBASE ---
const firebaseConfig = {
    apiKey: "AIzaSyDpuh-Um5bw9H13L_t9ksllbnVg1Rl2LSw",
    authDomain: "reposteria-pwa-12345.firebaseapp.com",
    projectId: "reposteria-pwa-12345",
    storageBucket: "reposteria-pwa-12345.firebasestorage.app",
    messagingSenderId: "83560933210",
    appId: "1:83560933210:web:2f2e1f5a4723d38262b563"
};

firebase.initializeApp(firebaseConfig);
const messaging = firebase.messaging();


// --- 2. MANEJO DE NOTIFICACIONES (SEGUNDO PLANO) ---
//
// ¡HEMOS ELIMINADO EL LISTENER 'onBackgroundMessage'!
// 
// ¿Por qué? Porque el payload que enviamos desde 'api/notify.php'
// ya incluye la sección 'withWebPushConfig.notification'.
// El navegador leerá eso y mostrará la notificación AUTOMÁTICAMENTE.
// Si dejamos este bloque, se duplicaba la notificación.
//


// --- 3. MANEJAR EL CLIC EN LA NOTIFICACIÓN ---
// ESTO SÍ SE QUEDA. Maneja lo que pasa cuando el usuario TOCA la notificación.
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    
    // Obtenemos el link que pusimos en 'api/notify.php'
    const urlToOpen = event.notification.data.click_action || '/Reposteria_PWA/dashboard.php';

    event.waitUntil(
        clients.matchAll({ type: 'window' }).then((clientList) => {
            for (const client of clientList) {
                // Si la pestaña ya está abierta, la enfoca
                if (client.url.includes(urlToOpen) && 'focus' in client) {
                    return client.focus();
                }
            }
            // Si no, abre una nueva pestaña
            if (clients.openWindow) {
                return clients.openWindow(urlToOpen);
            }
        })
    );
});


// --- 4. LÓGICA DE CACHÉ (de tu pwa-sw.js original) ---

const CACHE_NAME = 'amapola-gestor-v-final-debug7'; // Versión incrementada

const ASSETS_TO_CACHE = [
    '/Reposteria_PWA/dashboard.php',
    '/Reposteria_PWA/index.php',
    '/Reposteria_PWA/manifest.json',
    '/Reposteria_PWA/offline.html',
    '/Reposteria_PWA/assets/css/style.css',
    '/Reposteria_PWA/assets/js/app.js',
    '/Reposteria_PWA/assets/js/db.js',
    'https://cdn.jsdelivr.net/npm/idb@7/build/index.js',
    'https://cdn.jsdelivr.net/npm/sweetalert2@11',
    '/Reposteria_PWA/assets/img/icons/icon-192x192.png',
    '/Reposteria_PWA/assets/img/icons/icon-512x512.png',
    '/Reposteria_PWA/favicon.ico',
    '/Reposteria_PWA/views/dashboard.php',
    '/Reposteria_PWA/views/productos.php',
    '/Reposteria_PWA/views/proveedores.php',
    '/Reposteria_PWA/views/ingredientes.php',
    '/Reposteria_PWA/views/recetas.php',
    '/Reposteria_PWA/views/notificaciones.php',
    '/Reposteria_PWA/views/_sidebar.php',
    '/Reposteria_PWA/landing/index.php'
];

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => {
            console.log('SW (Install): Cacheando assets principales.');
            return cache.addAll(ASSETS_TO_CACHE);
        }).catch(err => {
            console.error('SW (Install): Falló el cacheo inicial:', err);
        })
    );
    self.skipWaiting(); 
});

self.addEventListener('activate', event => {
    console.log('SW (Activate): Activando y limpiando cachés antiguas...');
    event.waitUntil(
        caches.keys().then(cacheNames => {
            return Promise.all(
                cacheNames.map(cache => {
                    if (cache !== CACHE_NAME) {
                        console.log('SW (Activate): Limpiando caché antigua:', cache);
                        return caches.delete(cache);
                    }
                })
            );
        }).then(() => {
            console.log('SW (Activate): Tomando control...');
            return self.clients.claim(); 
        })
    );
});

self.addEventListener('fetch', event => {
    const url = new URL(event.request.url);

    if (!url.protocol.startsWith('http')) {
        return; 
    }
    
    if (url.pathname.includes('/api/')) {
        return; 
    }

    // El arreglo de la consola que hicimos antes
    if (event.request.method !== 'GET') {
        return; 
    }

    // Estrategia: Network First (Red primero, luego caché)
    event.respondWith(
        fetch(event.request)
            .then(networkResponse => {
                return caches.open(CACHE_NAME).then(cache => {
                    if (networkResponse.ok) { 
                        cache.put(event.request, networkResponse.clone());
                    }
                    return networkResponse;
                });
            })
            .catch(() => {
                return caches.match(event.request).then(cachedResponse => {
                    if (cachedResponse) {
                        return cachedResponse;
                    }
                    return caches.match('/Reposteria_PWA/offline.html'); 
                });
            })
    );
});