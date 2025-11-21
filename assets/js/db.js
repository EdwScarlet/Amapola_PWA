// assets/js/db.js

// Importamos la librería idb para facilitar el uso de IndexedDB
import { openDB } from 'https://cdn.jsdelivr.net/npm/idb@7/build/index.js';

const DB_NAME = 'amapola-gestor-db';
const DB_VERSION = 3; // <-- VERSIÓN INCREMENTADA A 3
const SYNC_STORE_NAME = 'sync-queue';
const NOTIFICATION_STORE_NAME = 'notifications-log';

// Almacenes de datos para caché
const DATA_STORES = ['productos', 'proveedores', 'ingredientes'];

let db;

async function initDB() {
    if (db) return db;

    db = await openDB(DB_NAME, DB_VERSION, {
        upgrade(db, oldVersion, newVersion, transaction) {
            
            // Creación inicial (si oldVersion < 1)
            if (oldVersion < 1) {
                if (!db.objectStoreNames.contains(SYNC_STORE_NAME)) {
                    db.createObjectStore(SYNC_STORE_NAME, {
                        keyPath: 'id',
                        autoIncrement: true,
                    });
                }
                if (!db.objectStoreNames.contains(NOTIFICATION_STORE_NAME)) {
                    db.createObjectStore(NOTIFICATION_STORE_NAME, {
                        keyPath: 'id',
                        autoIncrement: true,
                    });
                }
            }

            // Añadimos los almacenes para los datos de la API (v2)
            if (oldVersion < 2) {
                DATA_STORES.forEach(storeName => {
                    if (!db.objectStoreNames.contains(storeName)) {
                        db.createObjectStore(storeName, { keyPath: 'id' });
                    }
                });
            }

            // --- AÑADIDO PARA v3 ---
            // Añadimos el almacén para las recetas
            if (oldVersion < 3) {
                console.log('Actualizando DB a v3: Creando almacén de recetas');
                if (!db.objectStoreNames.contains('recetas')) {
                    // 'id' será el 'id' de la receta (tabla intermedia)
                    // 'producto_id' será un índice para buscar recetas por producto
                    const store = db.createObjectStore('recetas', { keyPath: 'id' });
                    store.createIndex('by_producto_id', 'producto_id');
                }
            }
        },
    });
    return db;
}

// --- Funciones para la Cola de Sincronización ---

async function addSyncAction(action) {
    const db = await initDB();
    await db.add(SYNC_STORE_NAME, action);
}

async function getSyncActions() {
    const db = await initDB();
    return await db.getAll(SYNC_STORE_NAME);
}

async function deleteSyncAction(id) {
    const db = await initDB();
    await db.delete(SYNC_STORE_NAME, id);
}


// --- Funciones para el Log de Notificaciones ---

async function addNotification(notification) {
    const db = await initDB();
    await db.add(NOTIFICATION_STORE_NAME, notification);
    window.dispatchEvent(new CustomEvent('notificationsUpdated'));
}

async function getNotifications() {
    const db = await initDB();
    const allNotifications = await db.getAll(NOTIFICATION_STORE_NAME);
    return allNotifications.reverse();
}

async function clearNotifications() {
    const db = await initDB();
    await db.clear(NOTIFICATION_STORE_NAME);
    window.dispatchEvent(new CustomEvent('notificationsUpdated'));
}

// --- Funciones para Caché de Datos ---

async function getAllData(storeName) {
    const db = await initDB();
    return await db.getAll(storeName);
}

async function setAllData(storeName, data) {
    const db = await initDB();
    const tx = db.transaction(storeName, 'readwrite');
    await tx.store.clear();
    await Promise.all(data.map(item => tx.store.put(item)));
    await tx.done;
    console.log(`Cache de '${storeName}' actualizada con ${data.length} registros.`);
}

// --- FUNCIONES ESPECÍFICAS PARA RECETAS (AÑADIDAS) ---

async function getRecipeData(productoId) {
    const db = await initDB();
    return await db.getAllFromIndex('recetas', 'by_producto_id', Number(productoId));
}

async function setRecipeData(productoId, data) {
    const db = await initDB();
    const tx = db.transaction('recetas', 'readwrite');
    
    const index = tx.store.index('by_producto_id');
    let cursor = await index.openCursor(Number(productoId));
    while (cursor) {
        await cursor.delete();
        cursor = await cursor.continue();
    }

    const processedData = data.map(item => ({...item, producto_id: Number(item.producto_id)}));
    await Promise.all(processedData.map(item => tx.store.put(item)));
    
    await tx.done;
    console.log(`Cache de 'recetas' actualizada para producto ${productoId}.`);
}


// --- Exportar todo ---
export { 
    initDB,
    addSyncAction, 
    getSyncActions, 
    deleteSyncAction,
    addNotification,
    getNotifications,
    clearNotifications,
    getAllData,
    setAllData,
    getRecipeData,
    setRecipeData
};