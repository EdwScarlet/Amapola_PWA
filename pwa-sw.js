// pwa-sw.js

// Incrementa la versión para forzar la actualización
const CACHE_NAME = 'amapola-gestor-v-final-debug5'; // <-- Nuevo nombre de caché

const ASSETS_TO_CACHE = [
    // --- Archivos Raíz ---
    './dashboard.php',
    './index.php',
    './manifest.json',
    './offline.html',

    // --- Assets Principales ---
    './assets/css/style.css',
    './assets/js/app.js',
    './assets/js/db.js',
    'https://cdn.jsdelivr.net/npm/idb@7/build/index.js',
    'https://cdn.jsdelivr.net/npm/sweetalert2@11', // Mantenemos SweetAlert

    // --- Iconos ---
    './assets/img/icons/icon-192x192.png',
    './assets/img/icons/icon-512x512.png',
    './favicon.ico',
    
    // --- Vistas de la Aplicación ---
    './views/dashboard.php',
    './views/productos.php',
    './views/proveedores.php',
    './views/ingredientes.php',
    './views/recetas.php',
    './views/notificaciones.php',
    './views/_sidebar.php',
    
    // --- Landing Page ---
    './landing/index.php',
    './landing/assets/img/img1.webp',
    './landing/assets/img/img2.webp',
    './landing/assets/img/img3.jpeg',
    './landing/assets/img/img4.jpeg',
    './landing/assets/img/img5.jpeg'
];

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => {
            console.log('SW (Install): Cacheando assets principales:', ASSETS_TO_CACHE);
            return cache.addAll(ASSETS_TO_CACHE);
        }).catch(err => {
            console.error('SW (Install): Falló el cacheo inicial de archivos:', err);
        })
    );
    self.skipWaiting(); 
});

self.addEventListener('activate', event => {
    console.log('SW (Activate): Activando nueva versión y limpiando cachés antiguas...');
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
            console.log('SW (Activate): Cachés limpiadas. Tomando control...');
            return self.clients.claim(); 
        })
    );
});

// Lógica de FETCH original (Network First)
self.addEventListener('fetch', event => {
    const url = event.request.url;
    // console.log('SW (Fetch): Interceptando petición para:', url); // Descomentar para depurar

    // Ignorar peticiones que no son http/https
    if (!url.startsWith('http')) {
        // console.log('SW (Fetch): Ignorando petición no HTTP(S).');
        return; 
    }
    
    // Ignorar peticiones a la API
    if (url.includes('/api/')) {
        // console.log('SW (Fetch): Ignorando petición a API.');
        return; 
    }

    // Estrategia: Network First (Red primero, luego caché)
    event.respondWith(
        fetch(event.request)
            .then(networkResponse => {
                // console.log('SW (Fetch): Obtenido de la red:', url);
                return caches.open(CACHE_NAME).then(cache => {
                    if (networkResponse.ok) { 
                        // console.log('SW (Fetch): Guardando en caché respuesta de red para:', url);
                        cache.put(event.request, networkResponse.clone());
                    } else {
                         // console.warn('SW (Fetch): Respuesta de red no OK, no se guardará en caché:', networkResponse.status, url);
                    }
                    return networkResponse;
                });
            })
            .catch((error) => {
                console.warn('SW (Fetch): Falló la petición de red para:', url, 'Error:', error.message, 'Intentando desde caché...');
                return caches.match(event.request).then(cachedResponse => {
                    if (cachedResponse) {
                        console.log('SW (Fetch): Encontrado en caché:', url);
                        return cachedResponse; // Devuelve la respuesta cacheada
                    } else {
                        console.warn('SW (Fetch): No encontrado en caché:', url, 'Devolviendo fallback offline.html');
                        return caches.match('./offline.html'); 
                    }
                });
            })
    );
});