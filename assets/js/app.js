// assets/js/app.js

// Importamos las funciones de IndexedDB
import { 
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
} from './db.js';

// --- VARIABLES GLOBALES ---
let isOnline = navigator.onLine;
window.swRegistration = null; // Guardará el registro del Service Worker
const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

// --- TOAST (Notificación en primer plano) ---
const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer);
        toast.addEventListener('mouseleave', Swal.resumeTimer);
    }
});


// --- INICIALIZACIÓN PRINCIPAL ---
document.addEventListener('DOMContentLoaded', () => {
    const contentArea = document.getElementById('content-area');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    
    // --- MANEJO DE ESTADO ONLINE/OFFLINE ---
    function updateOnlineStatus() {
        isOnline = navigator.onLine;
        
        document.querySelectorAll('.status-indicator').forEach(el => el.remove());

        const statusIndicator = document.createElement('div');
        statusIndicator.className = `status-indicator fixed bottom-4 right-4 px-4 py-2 rounded-full text-white font-bold shadow-lg transition-opacity duration-300 ${isOnline ? 'bg-green-500' : 'bg-red-500'}`;
        statusIndicator.textContent = isOnline ? 'En línea' : 'Sin conexión';
        
        document.body.appendChild(statusIndicator);
        
        if (isOnline) {
            console.log('Conexión recuperada. Intentando sincronizar...');
            addNotification({
                type: 'info',
                message: 'Se recuperó la conexión a internet.',
                timestamp: new Date().toISOString()
            });
            syncOfflineActions();
            setTimeout(() => statusIndicator.remove(), 3000);
        } else {
             addNotification({
                type: 'warning',
                message: 'Se perdió la conexión a internet. Las acciones se guardarán localmente.',
                timestamp: new Date().toISOString()
            });
        }
    }

    // --- LÓGICA DE SINCRONIZACIÓN ---
    async function syncOfflineActions() {
        const actions = await getSyncActions();
        if (actions.length === 0) {
            console.log('No hay acciones pendientes para sincronizar.');
            return;
        }

        console.log(`Sincronizando ${actions.length} acciones pendientes...`);
        
        let requiresReload = false; 

        for (const action of actions) {
            try {
                let url = action.url;
                
                // Añadimos el token CSRF al body de la acción
                const bodyWithToken = { ...action.body, csrf_token: csrfToken };
                let fetchOptions = {
                    method: action.method,
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken // También en header por si acaso
                    },
                    body: JSON.stringify(bodyWithToken),
                    credentials: 'include'
                };
                
                // Ajuste para método DELETE que pasa ID en URL
                if (action.method === 'DELETE') {
                    url = `${action.url}?id=${action.body.id}`; 
                    fetchOptions.body = null; // El cuerpo ya no es necesario
                }
                
                const response = await fetch(url, fetchOptions);

                if (response.ok) {
                    console.log(`Acción ${action.id} (${action.type}) sincronizada exitosamente.`);
                    await deleteSyncAction(action.id);
                    await addNotification({
                        type: 'success',
                        message: `La acción "${action.description}" se sincronizó correctamente.`,
                        timestamp: new Date().toISOString()
                    });
                    requiresReload = true;
                } else {
                     const errorData = await response.json();
                     throw new Error(errorData.error || `El servidor respondió con estado ${response.status}`);
                }
            } catch (error) {
                console.error(`Error al sincronizar la acción ${action.id}:`, error);
                await addNotification({
                    type: 'error',
                    message: `Falló la sincronización de "${action.description}". Error: ${error.message}`,
                    timestamp: new Date().toISOString()
                });
            }
        }
        
        if (requiresReload) {
            const currentView = contentArea.dataset.currentView || 'dashboard';
            loadView(currentView);
        }
    }

    // --- NAVEGACIÓN Y CARGA DE VISTAS ---
    document.querySelectorAll('.module-link').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const view = e.currentTarget.dataset.view;
            loadView(view);
            if (window.innerWidth < 768) {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            }
        });
    });

    async function loadView(view) {
        contentArea.dataset.currentView = view;
        try {
            contentArea.innerHTML = `<p class="text-center py-10">Cargando...</p>`;
            const response = await fetch(`views/${view}.php`, { credentials: 'include' });
            if (!response.ok) throw new Error('Failed to fetch view file'); 
            contentArea.innerHTML = await response.text();

            switch (view) {
                case 'dashboard': initDashboard(); break;
                case 'productos': initProductos(); break;
                case 'proveedores': initProveedores(); break;
                case 'ingredientes': initIngredientes(); break;
                case 'recetas': initRecetas(); break;
                case 'notificaciones': initNotificaciones(); break; 
            }
        } catch (error) {
            console.error("Error en loadView:", error);
            contentArea.innerHTML = `<p class="text-red-500 text-center py-10">Error al cargar el contenido: ${error.message}.</p>`;
        }
    }

    // --- FUNCIÓN initDashboard ---
    async function initDashboard() {
        try {
            const productos = await getAllData('productos');
            const ingredientes = await getAllData('ingredientes');
            
            const pCount = document.getElementById('stats-productos');
            const iCount = document.getElementById('stats-ingredientes');

            if (pCount) pCount.textContent = productos.length || 0;
            if (iCount) iCount.textContent = ingredientes.length || 0;

        } catch (e) {
            console.error("Error al iniciar dashboard", e);
            const pCount = document.getElementById('stats-productos');
            const iCount = document.getElementById('stats-ingredientes');
            if (pCount) pCount.textContent = 'N/A';
            if (iCount) iCount.textContent = 'N/A';
        }
    }

    // --- MÓDULO DE NOTIFICACIONES / HISTORIAL ---
    async function initNotificaciones() {
        const list = document.getElementById('notification-list');
        const clearBtn = document.getElementById('clear-notifications-btn');
        const noNotifMsg = document.getElementById('no-notifications-message');
        
        // --- INICIO DE MODIFICACIÓN ---
        // Asignar evento al botón de activar notificaciones
        const activateBtn = document.getElementById('btnNotificaciones');
        if (activateBtn) {
            activateBtn.addEventListener('click', requestNotificationPermission);
        }
        // --- FIN DE MODIFICACIÓN ---

        async function renderNotifications() {
            if (!list) return; 
            const notifications = await getNotifications();
            
            list.querySelectorAll('.notification-item').forEach(el => el.remove());
            const examples = list.querySelectorAll('.example-notification');
            
            if (notifications.length === 0) {
                noNotifMsg.classList.remove('hidden');
                examples.forEach(el => el.classList.remove('hidden'));
                return;
            }

            noNotifMsg.classList.add('hidden');
            examples.forEach(el => el.classList.add('hidden'));

            notifications.forEach(n => {
                const iconMap = {
                    success: `<svg class="w-6 h-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`,
                    error: `<svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`,
                    warning: `<svg class="w-6 h-6 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`,
                    info: `<svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>`
                };
                const colorMap = { success: 'green', error: 'red', warning: 'yellow', info: 'blue' };
                const titleMap = { success: 'Sincronización Exitosa', error: 'Error de Sincronización', warning: 'Acción Pendiente', info: 'Información' };
                const color = colorMap[n.type] || 'gray';
                const title = titleMap[n.type] || 'Evento';

                const div = document.createElement('div');
                div.className = `notification-item flex items-start p-4 bg-${color}-50 border border-${color}-200 rounded-lg`;
                div.innerHTML = `
                    <div class="flex-shrink-0">${iconMap[n.type]}</div>
                    <div class="ml-4 flex-grow">
                        <p class="font-bold text-${color}-800">${title}</p>
                        <p class="text-sm text-gray-600">${escapeHTML(n.message)}</p>
                        <small class="text-gray-400">${new Date(n.timestamp).toLocaleString()}</small>
                    </div>
                `;
                list.appendChild(div);
            });
        }
        
        clearBtn.addEventListener('click', () => {
            Swal.fire({
                title: '¿Estás seguro?',
                text: "Esta acción limpiará todo el historial de actividad y no se puede deshacer.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#aaa',
                confirmButtonText: 'Sí, ¡limpiar!',
                cancelButtonText: 'Cancelar'
            }).then(async (result) => {
                if (result.isConfirmed) {
                    await clearNotifications();
                    renderNotifications(); 
                    Swal.fire(
                        '¡Limpiado!',
                        'El historial de actividad ha sido borrado.',
                        'success'
                    );
                }
            });
        });
        
        renderNotifications();
        window.addEventListener('notificationsUpdated', renderNotifications);
    }

    // --- MÓDULO DE PRODUCTOS ---
    function initProductos() {
        loadProductos(); 
        
        const modal = document.getElementById('product-modal');
        const addBtn = document.getElementById('add-product-btn');
        const closeModalBtn = document.getElementById('close-modal-btn');
        const cancelBtn = document.getElementById('cancel-btn');
        const productForm = document.getElementById('product-form');

        if (!modal || !addBtn || !closeModalBtn || !cancelBtn || !productForm) {
            console.error("No se encontraron los elementos del modal de productos.");
            return;
        }

        const openModal = () => {
            productForm.reset();
            document.getElementById('product-id').value = '';
            document.getElementById('modal-title').textContent = 'Añadir Nuevo Producto';
            modal.classList.remove('hidden');
        };
        const closeModal = () => modal.classList.add('hidden');

        addBtn.addEventListener('click', openModal);
        closeModalBtn.addEventListener('click', closeModal);
        cancelBtn.addEventListener('click', closeModal);

        productForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(productForm);
            const data = Object.fromEntries(formData.entries());
            const id = data.id;

            const tempId = !id && !isOnline ? `temp-${Date.now()}` : null;
            if (tempId) data.tempId = tempId; 

            const action = {
                type: id ? 'update-product' : 'create-product',
                url: `api/productos.php`,
                method: id ? 'PUT' : 'POST',
                body: data,
                timestamp: new Date().toISOString(),
                description: id ? `Actualizar producto "${data.nombre}"` : `Crear producto "${data.nombre}"`
            };
            
            closeModal(); 

            if (isOnline) {
                try {
                    // --- MODIFICACIÓN: Usar fetchAPI con CSRF ---
                    const bodyWithToken = { ...action.body, csrf_token: csrfToken };
                    const response = await fetch(action.url, { 
                        method: action.method, 
                        headers: { 
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': csrfToken
                        }, 
                        body: JSON.stringify(bodyWithToken), 
                        credentials: 'include' 
                    });
                    
                    const resJson = await response.json();
                    if (!response.ok) throw new Error(resJson.error || 'La respuesta del servidor no fue exitosa.');
                    // --- FIN MODIFICACIÓN ---

                    await addNotification({ type: 'success', message: `El producto "${data.nombre}" se guardó en el servidor.`, timestamp: new Date().toISOString() });
                    
                    const productos = await getAllData('productos');
                    if(id) { 
                        const index = productos.findIndex(p => p.id == id);
                        if(index > -1) productos[index] = data;
                    } else { 
                        // Es una creación, añadimos el nuevo ID de la respuesta
                        data.id = resJson.id;
                        productos.push(data);
                    }
                    // Actualizamos la caché
                    await setAllData('productos', productos);
                    loadProductos(); 

                } catch (error) {
                    await addSyncAction(action);
                    await addNotification({ type: 'warning', message: `No se pudo guardar producto. La acción '${action.description}' se guardó localmente.`, timestamp: new Date().toISOString() });
                    if (!id) {
                        addProductRowOptimistic(data, tempId); 
                    } else {
                        updateTableRowOptimistic('productos', data);
                    }
                }
            } else {
                await addSyncAction(action);
                await addNotification({ type: 'warning', message: `Sin conexión. La acción '${action.description}' se guardó localmente.`, timestamp: new Date().toISOString() });
                 if (!id) {
                    addProductRowOptimistic(data, tempId); 
                 } else {
                    updateTableRowOptimistic('productos', data);
                 }
            }
        });
    }

    // ... (addProductRowOptimistic se mantiene igual) ...
    function addProductRowOptimistic(producto, tempId) {
        const tableBody = document.getElementById('productos-table-body');
        if (!tableBody) return;
        
        const noDataRow = tableBody.querySelector('#no-data-row');
        if (noDataRow) noDataRow.remove();

        const row = document.createElement('tr');
        row.className = 'border-b border-gray-200 hover:bg-brand-light-cream pending-sync opacity-70'; 
        row.dataset.tempId = tempId;
        row.dataset.rowId = tempId;
        row.innerHTML = `
            <td class="py-3 px-4">${escapeHTML(producto.nombre)}</td>
            <td class="py-3 px-4">$${parseFloat(producto.precio).toFixed(2)}</td>
            <td class="py-3 px-4 hidden md:table-cell">${escapeHTML(producto.descripcion || '')}</td>
            <td class="py-3 px-4">
                <span class="text-gray-400 italic text-sm">Pendiente</span> 
            </td>
        `;
        tableBody.appendChild(row);
    }

    async function loadProductos() {
        const tableBody = document.getElementById('productos-table-body');
        if (!tableBody) return;
        tableBody.innerHTML = '<tr><td colspan="4" class="text-center py-4">Cargando productos...</td></tr>';
        
        let productos = [];
        let loadedFromCache = false;
        
        const actions = await getSyncActions();
        const updateMap = new Map();
        actions.filter(a => a.type === 'update-product')
               .forEach(a => updateMap.set(String(a.body.id), a.body)); 

        try {
            if (!isOnline) throw new Error('Offline mode');
            const response = await fetch('api/productos.php', { credentials: 'include' });
            if (!response.ok) throw new Error(`Error de red: ${response.statusText}`);
            productos = await response.json();
            await setAllData('productos', productos);
            
        } catch (error) {
            console.warn("Error al cargar productos (red):", error.message, "Intentando desde caché...");
            productos = await getAllData('productos');
            loadedFromCache = true;
        }

        tableBody.innerHTML = ''; 
        
        if (loadedFromCache && productos.length > 0) {
             const offlineRow = document.createElement('tr');
             offlineRow.innerHTML = `
                <td colspan="4" class="text-center py-2 px-4 bg-yellow-50 border-b border-yellow-200">
                    <p class="text-sm text-yellow-800">Mostrando datos sin conexión. Podrían no estar actualizados.</p>
                </td>`;
            tableBody.appendChild(offlineRow);
        }

        if (productos.length === 0) {
            if (actions.filter(a => a.type === 'create-product').length === 0) {
                const message = loadedFromCache ? 'No hay productos en caché. Conéctate para sincronizar.' : 'No hay productos registrados.';
                tableBody.innerHTML += `<tr id="no-data-row"><td colspan="4" class="text-center py-4">${message}</td></tr>`;
            }
        } else {
            productos.forEach(producto => {
                const row = document.createElement('tr');
                row.dataset.rowId = producto.id;

                const pendingData = updateMap.get(String(producto.id));
                
                if (pendingData) {
                    row.className = 'border-b border-gray-200 hover:bg-brand-light-cream pending-sync opacity-70';
                    row.innerHTML = `
                        <td class="py-3 px-4">${escapeHTML(pendingData.nombre)}</td>
                        <td class="py-3 px-4">$${parseFloat(pendingData.precio).toFixed(2)}</td>
                        <td class="py-3 px-4 hidden md:table-cell">${escapeHTML(pendingData.descripcion || '')}</td>
                        <td class="py-3 px-4">
                            <span class="text-gray-400 italic text-sm">Edición pendiente</span> 
                        </td>
                    `;
                } else {
                    row.className = 'border-b border-gray-200 hover:bg-brand-light-cream';
                    row.innerHTML = `
                        <td class="py-3 px-4">${escapeHTML(producto.nombre)}</td>
                        <td class="py-3 px-4">$${parseFloat(producto.precio).toFixed(2)}</td>
                        <td class="py-3 px-4 hidden md:table-cell">${escapeHTML(producto.descripcion || '')}</td>
                        <td class="py-3 px-4">
                            <button class="edit-btn text-blue-500 hover:underline mr-4" data-id="${producto.id}">Editar</button>
                            <button class="delete-btn text-red-500 hover:underline" data-id="${producto.id}">Eliminar</button>
                        </td>
                    `;
                }
                tableBody.appendChild(row);
            });
        }
        
        addPendingRowsOptimistic('productos');
        addTableActionListeners('productos');
    }
    
    async function addPendingRowsOptimistic(module) {
       const actions = await getSyncActions();
       const createType = `create-${module.slice(0,-1)}`;
       const pendingCreates = actions.filter(a => a.type === createType); 
       
       let tableBody;
       if (module === 'productos') tableBody = document.getElementById('productos-table-body');
       else if (module === 'proveedores') tableBody = document.getElementById('providers-table-body');
       else if (module === 'ingredientes') tableBody = document.getElementById('ingredients-table-body');
       
       if (!tableBody) return;

        const noDataRow = tableBody.querySelector('#no-data-row');
        if (noDataRow && pendingCreates.length > 0) {
            noDataRow.remove();
        }
       
       pendingCreates.forEach(action => {
           if (tableBody.querySelector(`[data-temp-id="${action.body.tempId}"]`)) return;

           if (module === 'productos') addProductRowOptimistic(action.body, action.body.tempId);
           else if (module === 'proveedores') addProviderRowOptimistic(action.body, action.body.tempId);
           else if (module === 'ingredientes') addIngredientRowOptimistic(action.body, action.body.tempId);
       });
    }

    // --- MÓDULO DE PROVEEDORES ---
    function initProveedores() {
        loadProveedores(); 
        
        const modal = document.getElementById('provider-modal');
        const addBtn = document.getElementById('add-provider-btn');
        const closeModalBtn = document.getElementById('close-modal-btn-provider');
        const cancelBtn = document.getElementById('cancel-btn-provider');
        const providerForm = document.getElementById('provider-form');
        
        if (!modal || !addBtn || !closeModalBtn || !cancelBtn || !providerForm) {
            console.error("No se encontraron los elementos del modal de proveedores.");
            return;
        }

        const openModal = () => {
            providerForm.reset();
            document.getElementById('provider-id').value = '';
            document.getElementById('modal-title-provider').textContent = 'Añadir Nuevo Proveedor';
            modal.classList.remove('hidden');
        };
        const closeModal = () => modal.classList.add('hidden');

        addBtn.addEventListener('click', openModal);
        closeModalBtn.addEventListener('click', closeModal);
        cancelBtn.addEventListener('click', closeModal);

        providerForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(providerForm);
            const data = Object.fromEntries(formData.entries());
            const id = data.id;

            const tempId = !id && !isOnline ? `temp-${Date.now()}` : null;
            if (tempId) data.tempId = tempId;

            const action = {
                type: id ? 'update-proveedor' : 'create-proveedor',
                url: `api/proveedores.php`,
                method: id ? 'PUT' : 'POST',
                body: data,
                timestamp: new Date().toISOString(),
                description: id ? `Actualizar proveedor "${data.nombre}"` : `Crear proveedor "${data.nombre}"`
            };

            closeModal();
            if (isOnline) {
                try {
                    // --- MODIFICACIÓN: Usar fetchAPI con CSRF ---
                    const bodyWithToken = { ...action.body, csrf_token: csrfToken };
                    const response = await fetch(action.url, { 
                        method: action.method, 
                        headers: { 
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': csrfToken
                        }, 
                        body: JSON.stringify(bodyWithToken), 
                        credentials: 'include' 
                    });
                    
                    const resJson = await response.json();
                    if (!response.ok) throw new Error(resJson.error || 'La respuesta del servidor no fue exitosa.');
                    // --- FIN MODIFICACIÓN ---

                    await addNotification({ type: 'success', message: `El proveedor "${data.nombre}" se guardó en el servidor.`, timestamp: new Date().toISOString() });
                    
                    const proveedores = await getAllData('proveedores');
                    if(id) { 
                        const index = proveedores.findIndex(p => p.id == id);
                        if(index > -1) proveedores[index] = data;
                    } else {
                        data.id = resJson.id;
                        proveedores.push(data);
                    }
                    await setAllData('proveedores', proveedores);
                    loadProveedores(); 

                } catch (error) {
                    await addSyncAction(action);
                    await addNotification({ type: 'warning', message: `No se pudo guardar proveedor. La acción '${action.description}' se guardó localmente.`, timestamp: new Date().toISOString() });
                    if (!id) {
                        addProviderRowOptimistic(data, tempId); 
                    } else {
                        updateTableRowOptimistic('proveedores', data);
                    }
                }
            } else {
                await addSyncAction(action);
                await addNotification({ type: 'warning', message: `Sin conexión. La acción '${action.description}' se guardó localmente.`, timestamp: new Date().toISOString() });
                 if (!id) {
                    addProviderRowOptimistic(data, tempId); 
                 } else {
                    updateTableRowOptimistic('proveedores', data);
                 }
            }
        });
    }
    
    // ... (addProviderRowOptimistic se mantiene igual) ...
    function addProviderRowOptimistic(provider, tempId) {
        const tableBody = document.getElementById('providers-table-body');
        if (!tableBody) return;

        const noDataRow = tableBody.querySelector('#no-data-row');
        if (noDataRow) noDataRow.remove();
        
        const row = document.createElement('tr');
        row.className = 'border-b border-gray-200 hover:bg-brand-light-cream pending-sync opacity-70';
        row.dataset.tempId = tempId;
        row.dataset.rowId = tempId; 
        row.innerHTML = `
            <td class="py-3 px-4">${escapeHTML(provider.nombre)}</td>
            <td class="py-3 px-4">${escapeHTML(provider.contacto_nombre || '')}</td>
            <td class="py-3 px-4 hidden md:table-cell">${escapeHTML(provider.telefono || '')}</td>
            <td class="py-3 px-4 hidden md:table-cell">${escapeHTML(provider.email || '')}</td>
            <td class="py-3 px-4"><span class="text-gray-400 italic text-sm">Pendiente</span></td>
        `;
        tableBody.appendChild(row);
    }

    async function loadProveedores() {
        const tableBody = document.getElementById('providers-table-body');
        if (!tableBody) return;
        tableBody.innerHTML = '<tr><td colspan="5" class="text-center py-4">Cargando proveedores...</td></tr>';
        
        let proveedores = [];
        let loadedFromCache = false;

        const actions = await getSyncActions();
        const updateMap = new Map();
        actions.filter(a => a.type === 'update-proveedor')
               .forEach(a => updateMap.set(String(a.body.id), a.body));

        try {
            if (!isOnline) throw new Error('Offline mode');
            const response = await fetch('api/proveedores.php', { credentials: 'include' });
            if(!response.ok) throw new Error(`Error de red: ${response.statusText}`);
            proveedores = await response.json();
            
            await setAllData('proveedores', proveedores);

        } catch (error) {
            console.warn("Error al cargar proveedores (red):", error.message, "Intentando desde caché...");
            proveedores = await getAllData('proveedores');
            loadedFromCache = true;
        }

        tableBody.innerHTML = '';
        
        if (loadedFromCache && proveedores.length > 0) {
             const offlineRow = document.createElement('tr');
             offlineRow.innerHTML = `
                <td colspan="5" class="text-center py-2 px-4 bg-yellow-50 border-b border-yellow-200">
                    <p class="text-sm text-yellow-800">Mostrando datos sin conexión. Podrían no estar actualizados.</p>
                </td>`;
            tableBody.appendChild(offlineRow);
        }

        if (proveedores.length === 0) {
             if (actions.filter(a => a.type === 'create-proveedor').length === 0) {
                const message = loadedFromCache ? 'No hay proveedores en caché. Conéctate para sincronizar.' : 'No hay proveedores registrados.';
                tableBody.innerHTML += `<tr id="no-data-row"><td colspan="5" class="text-center py-4">${message}</td></tr>`;
            }
        } else {
            proveedores.forEach(p => {
                const row = document.createElement('tr');
                row.dataset.rowId = p.id;

                const pendingData = updateMap.get(String(p.id));

                if (pendingData) {
                    row.className = 'border-b border-gray-200 hover:bg-brand-light-cream pending-sync opacity-70';
                    row.innerHTML = `
                        <td class="py-3 px-4">${escapeHTML(pendingData.nombre)}</td>
                        <td class="py-3 px-4">${escapeHTML(pendingData.contacto_nombre || '')}</td>
                        <td class="py-3 px-4 hidden md:table-cell">${escapeHTML(pendingData.telefono || '')}</td>
                        <td class="py-3 px-4 hidden md:table-cell">${escapeHTML(pendingData.email || '')}</td>
                        <td class="py-3 px-4"><span class="text-gray-400 italic text-sm">Edición pendiente</span></td>
                    `;
                } else {
                    row.className = 'border-b border-gray-200 hover:bg-brand-light-cream';
                    row.innerHTML = `
                        <td class="py-3 px-4">${escapeHTML(p.nombre)}</td>
                        <td class="py-3 px-4">${escapeHTML(p.contacto_nombre || '')}</td>
                        <td class="py-3 px-4 hidden md:table-cell">${escapeHTML(p.telefono || '')}</td>
                        <td class="py-3 px-4 hidden md:table-cell">${escapeHTML(p.email || '')}</td>
                        <td class="py-3 px-4">
                            <button class="edit-btn text-blue-500 hover:underline mr-4" data-id="${p.id}">Editar</button>
                            <button class="delete-btn text-red-500 hover:underline" data-id="${p.id}">Eliminar</button>
                        </td>
                    `;
                }
                tableBody.appendChild(row);
            });
        }
        
        addPendingRowsOptimistic('proveedores');
        addTableActionListeners('proveedores');
    }

    // --- MÓDULO DE INGREDIENTES ---
    function initIngredientes() {
        loadIngredientes();
        
        const modal = document.getElementById('ingredient-modal');
        const addBtn = document.getElementById('add-ingredient-btn');
        const closeModalBtn = document.getElementById('close-modal-btn-ingredient');
        const cancelBtn = document.getElementById('cancel-btn-ingredient');
        const ingredientForm = document.getElementById('ingredient-form');

        if (!modal || !addBtn || !closeModalBtn || !cancelBtn || !ingredientForm) {
            console.error("No se encontraron los elementos del modal de ingredientes.");
            return;
        }

        const openModal = () => {
            ingredientForm.reset();
            document.getElementById('ingredient-id').value = '';
            document.getElementById('modal-title-ingredient').textContent = 'Añadir Nuevo Ingrediente';
            
            populateDropdown('api/proveedores.php', document.getElementById('proveedor-id'), 'Sin proveedor', 'proveedores').then(() => {
                modal.classList.remove('hidden');
            });
        };
        const closeModal = () => modal.classList.add('hidden');

        addBtn.addEventListener('click', openModal);
        closeModalBtn.addEventListener('click', closeModal);
        cancelBtn.addEventListener('click', closeModal);

        ingredientForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(ingredientForm);
            const data = Object.fromEntries(formData.entries());
            const id = data.id;

            const tempId = !id && !isOnline ? `temp-${Date.now()}` : null;
            if (tempId) data.tempId = tempId;

            const action = {
                type: id ? 'update-ingrediente' : 'create-ingrediente',
                url: `api/ingredientes.php`,
                method: id ? 'PUT' : 'POST',
                body: data,
                timestamp: new Date().toISOString(),
                description: id ? `Actualizar ingrediente "${data.nombre}"` : `Crear ingrediente "${data.nombre}"`
            };

            closeModal();
            if (isOnline) {
                try {
                    // --- MODIFICACIÓN: Usar fetchAPI con CSRF ---
                    const bodyWithToken = { ...action.body, csrf_token: csrfToken };
                    const response = await fetch(action.url, { 
                        method: action.method, 
                        headers: { 
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': csrfToken
                        }, 
                        body: JSON.stringify(bodyWithToken), 
                        credentials: 'include' 
                    });
                    
                    const resJson = await response.json();
                    if (!response.ok) throw new Error(resJson.error || 'La respuesta del servidor no fue exitosa.');
                    // --- FIN MODIFICACIÓN ---

                    await addNotification({ type: 'success', message: `El ingrediente "${data.nombre}" se guardó en el servidor.`, timestamp: new Date().toISOString() });
                    
                    // Recargar es lo más fácil aquí para obtener el 'proveedor_nombre' actualizado
                    loadIngredientes(); 

                } catch (error) {
                    await addSyncAction(action);
                    await addNotification({ type: 'warning', message: `No se pudo guardar ingrediente. La acción '${action.description}' se guardó localmente.`, timestamp: new Date().toISOString() });
                    if (!id) {
                        addIngredientRowOptimistic(data, tempId); 
                    } else {
                        updateTableRowOptimistic('ingredientes', data);
                    }
                }
            } else {
                await addSyncAction(action);
                await addNotification({ type: 'warning', message: `Sin conexión. La acción '${action.description}' se guardó localmente.`, timestamp: new Date().toISOString() });
                 if (!id) {
                    addIngredientRowOptimistic(data, tempId); 
                 } else {
                    updateTableRowOptimistic('ingredientes', data);
                 }
            }
        });
    }
    
    // ... (addIngredientRowOptimistic se mantiene igual) ...
    function addIngredientRowOptimistic(ingredient, tempId) {
        const tableBody = document.getElementById('ingredients-table-body');
        if (!tableBody) return;

        const noDataRow = tableBody.querySelector('#no-data-row');
        if (noDataRow) noDataRow.remove();

        const row = document.createElement('tr');
        row.className = 'border-b border-gray-200 hover:bg-brand-light-cream pending-sync opacity-70';
        row.dataset.tempId = tempId;
        row.dataset.rowId = tempId; 
        row.innerHTML = `
            <td class="py-3 px-4">${escapeHTML(ingredient.nombre)}</td>
            <td class="py-3 px-4">${ingredient.stock}</td>
            <td class="py-3 px-4 hidden sm:table-cell">${escapeHTML(ingredient.unidad_medida)}</td>
            <td class="py-3 px-4 hidden md:table-cell">N/A (Pendiente)</td> 
            <td class="py-3 px-4"><span class="text-gray-400 italic text-sm">Pendiente</span></td>
        `;
        tableBody.appendChild(row);
    }

    async function loadIngredientes() {
        const tableBody = document.getElementById('ingredients-table-body');
        if (!tableBody) return;
        tableBody.innerHTML = '<tr><td colspan="5" class="text-center py-4">Cargando ingredientes...</td></tr>';
        
        let ingredientes = [];
        let loadedFromCache = false;

        const actions = await getSyncActions();
        const updateMap = new Map();
        actions.filter(a => a.type === 'update-ingrediente')
               .forEach(a => updateMap.set(String(a.body.id), a.body));
        
        const proveedores = await getAllData('proveedores');
        const proveedorMap = new Map();
        proveedores.forEach(p => proveedorMap.set(String(p.id), p.nombre));

        try {
            if (!isOnline) throw new Error('Offline mode');
            
            const response = await fetch('api/ingredientes.php', { credentials: 'include' });
            if (!response.ok) throw new Error(`Error de red: ${response.statusText}`);
            ingredientes = await response.json();
            
            await setAllData('ingredientes', ingredientes);

        } catch (error) {
            console.warn("Error al cargar ingredientes (red):", error.message, "Intentando desde caché...");
            ingredientes = await getAllData('ingredientes');
            loadedFromCache = true;
        }
        
        tableBody.innerHTML = '';
        
        if (loadedFromCache && ingredientes.length > 0) {
             const offlineRow = document.createElement('tr');
             offlineRow.innerHTML = `
                <td colspan="5" class="text-center py-2 px-4 bg-yellow-50 border-b border-yellow-200">
                    <p class="text-sm text-yellow-800">Mostrando datos sin conexión. Podrían no estar actualizados.</p>
                </td>`;
            tableBody.appendChild(offlineRow);
        }

        if (ingredientes.length === 0) {
            if (actions.filter(a => a.type === 'create-ingrediente').length === 0) {
                const message = loadedFromCache ? 'No hay ingredientes en caché. Conéctate para sincronizar.' : 'No hay ingredientes registrados.';
                tableBody.innerHTML += `<tr id="no-data-row"><td colspan="5" class="text-center py-4">${message}</td></tr>`;
            }
        } else {
            ingredientes.forEach(ing => {
                const row = document.createElement('tr');
                row.dataset.rowId = ing.id;

                const pendingData = updateMap.get(String(ing.id));
                
                if (pendingData) {
                    row.className = 'border-b border-gray-200 hover:bg-brand-light-cream pending-sync opacity-70';
                    const provNombre = proveedorMap.get(String(pendingData.proveedor_id)) || 'N/A';
                    
                    row.innerHTML = `
                        <td class="py-3 px-4">${escapeHTML(pendingData.nombre)}</td>
                        <td class="py-3 px-4">${pendingData.stock}</td>
                        <td class="py-3 px-4 hidden sm:table-cell">${escapeHTML(pendingData.unidad_medida)}</td>
                        <td class="py-3 px-4 hidden md:table-cell">${escapeHTML(provNombre)}</td> 
                        <td class="py-3 px-4"><span class="text-gray-400 italic text-sm">Edición pendiente</span></td>
                    `;
                } else {
                    row.className = 'border-b border-gray-200 hover:bg-brand-light-cream';
                    row.innerHTML = `
                        <td class="py-3 px-4">${escapeHTML(ing.nombre)}</td>
                        <td class="py-3 px-4">${ing.stock}</td>
                        <td class="py-3 px-4 hidden sm:table-cell">${escapeHTML(ing.unidad_medida)}</td>
                        <td class="py-3 px-4 hidden md:table-cell">${escapeHTML(ing.proveedor_nombre || 'N/A')}</td>
                        <td class="py-3 px-4">
                            <button class="edit-btn text-blue-500 hover:underline mr-4" data-id="${ing.id}">Editar</button>
                            <button class="delete-btn text-red-500 hover:underline" data-id="${ing.id}">Eliminar</button>
                        </td>
                    `;
                }
                tableBody.appendChild(row);
            });
        }
        
        addPendingRowsOptimistic('ingredientes');
        addTableActionListeners('ingredientes');
    }
    
    // --- LÓGICA DEL MÓDULO DE RECETAS ---
    function initRecetas() {
        const productSelect = document.getElementById('product-recipe-select');
        const recipeDetailsContainer = document.getElementById('recipe-details-container');
        const addIngredientForm = document.getElementById('add-ingredient-to-recipe-form');
        const ingredientList = document.getElementById('recipe-ingredient-list'); 

        populateDropdown('api/productos.php', productSelect, 'Selecciona un producto', 'productos');
        populateDropdown('api/ingredientes.php', document.getElementById('ingredient-to-add-select'), 'Selecciona un ingrediente', 'ingredientes');

        productSelect.addEventListener('change', () => {
            const productoId = productSelect.value;
            const productoNombre = productSelect.options[productSelect.selectedIndex].text;
            if (productoId) {
                document.getElementById('recipe-product-name').textContent = productoNombre;
                recipeDetailsContainer.classList.remove('hidden');
                loadRecipeDetails(productoId);
            } else {
                recipeDetailsContainer.classList.add('hidden');
                ingredientList.innerHTML = ''; 
            }
        });

        addIngredientForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const productoId = productSelect.value;
            const ingredienteId = document.getElementById('ingredient-to-add-select').value;
            const cantidad = document.getElementById('ingredient-quantity').value;
            
            if (!productoId || !ingredienteId || !cantidad) {
                Swal.fire({
                    icon: 'error',
                    title: 'Campos incompletos',
                    text: 'Por favor, selecciona un producto, un ingrediente y una cantidad.',
                });
                return;
            }

            const ingredienteNombre = document.getElementById('ingredient-to-add-select').options[document.getElementById('ingredient-to-add-select').selectedIndex].text;
            const productoNombre = productSelect.options[productSelect.selectedIndex].text;
            
            const ingredientes = await getAllData('ingredientes');
            const ingrediente = ingredientes.find(i => i.id == ingredienteId);
            const unidadMedida = ingrediente ? ingrediente.unidad_medida : '??';

            const action = {
                type: 'add-recipe-item',
                url: 'api/recetas.php',
                method: 'POST',
                body: { producto_id: productoId, ingrediente_id: ingredienteId, cantidad: cantidad },
                timestamp: new Date().toISOString(),
                description: `Añadir ${cantidad} ${unidadMedida} de "${ingredienteNombre}" a "${productoNombre}"`
            };
            
            const tempId = `temp-${Date.now()}`;
            addIngredientForm.reset(); 

            if (isOnline) {
                try {
                    // --- MODIFICACIÓN: Usar fetchAPI con CSRF ---
                    const bodyWithToken = { ...action.body, csrf_token: csrfToken };
                    const response = await fetch(action.url, { 
                        method: action.method, 
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': csrfToken
                        }, 
                        body: JSON.stringify(bodyWithToken), 
                        credentials: 'include' 
                    });
                    
                    const resJson = await response.json();
                    if (!response.ok) throw new Error(resJson.error || 'Error del servidor.');
                    // --- FIN MODIFICACIÓN ---

                    await addNotification({ type: 'success', message: `Ingrediente añadido a la receta.`, timestamp: new Date().toISOString() });
                    
                    const newItem = {
                        id: resJson.id, 
                        ingrediente_nombre: ingredienteNombre,
                        cantidad: cantidad,
                        unidad_medida: unidadMedida,
                        producto_id: Number(productoId)
                    };

                    addRecipeItemOptimistic(newItem, false);
                    
                    const cachedItems = await getRecipeData(productoId);
                    cachedItems.push(newItem);
                    await setRecipeData(productoId, cachedItems);
                    console.log('Cache de recetas actualizada (AÑADIR)');
                    
                } catch (error) {
                    if (String(error.message).includes('Este ingrediente ya existe')) { // Error 409
                         Swal.fire('Error', 'Este ingrediente ya existe en la receta.', 'error');
                    } else {
                        await addSyncAction(action);
                        await addNotification({ type: 'warning', message: `No se pudo añadir. La acción '${action.description}' se guardó localmente.`, timestamp: new Date().toISOString() });
                        addRecipeItemOptimistic({
                            id: tempId,
                            ingrediente_nombre: ingredienteNombre,
                            cantidad: cantidad,
                            unidad_medida: unidadMedida,
                            producto_id: productoId
                        }, true); 
                    }
                }
            } else {
                await addSyncAction(action);
                await addNotification({ type: 'warning', message: `Sin conexión. La acción '${action.description}' se guardó localmente.`, timestamp: new Date().toISOString() });
                addRecipeItemOptimistic({
                    id: tempId,
                    ingrediente_nombre: ingredienteNombre,
                    cantidad: cantidad,
                    unidad_medida: unidadMedida,
                    producto_id: productoId
                }, true);
            }
        });
        
        ingredientList.addEventListener('click', async (e) => {
             if (e.target.classList.contains('delete-recipe-item-btn')) {
                const id = e.target.getAttribute('data-id');
                const productoId = e.target.getAttribute('data-product-id');
                const parentDiv = e.target.closest('.recipe-item');
                const ingredientNameElement = parentDiv?.querySelector('span.font-bold');
                const ingredientName = ingredientNameElement ? ingredientNameElement.textContent : `item con ID ${id}`;
                
                if (String(id).startsWith('temp-')) {
                    Swal.fire('Acción no permitida', 'No puedes eliminar un ingrediente que aún no se ha sincronizado.', 'info');
                    return;
                }

                Swal.fire({
                    title: '¿Estás seguro?',
                    text: `¿Realmente quieres quitar "${ingredientName}" de la receta?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#aaa',
                    confirmButtonText: 'Sí, ¡quitar!',
                    cancelButtonText: 'Cancelar'
                }).then(async (result) => {
                    if (result.isConfirmed) {
                        const action = {
                            type: `delete-recipe-item`,
                            url: `api/recetas.php`, 
                            method: 'DELETE',
                            body: { id: id }, 
                            timestamp: new Date().toISOString(),
                            description: `Quitar "${ingredientName}" de la receta (ID: ${id})`
                        };
                        
                        if(parentDiv) {
                            parentDiv.classList.add('opacity-40', 'italic', 'pending-delete');
                            e.target.disabled = true;
                            e.target.classList.add('cursor-not-allowed');
                        }

                        if (isOnline) {
                            try {
                                // --- MODIFICACIÓN: Usar fetchAPI con CSRF ---
                                const response = await fetch(`${action.url}?id=${id}`, { 
                                    method: 'DELETE', 
                                    credentials: 'include',
                                    headers: { 'X-CSRF-Token': csrfToken }
                                });
                                if (!response.ok) throw new Error('Error al eliminar.');
                                // --- FIN MODIFICACIÓN ---

                                await addNotification({ type: 'success', message: `El ingrediente se quitó de la receta.`, timestamp: new Date().toISOString() });
                                if(parentDiv) parentDiv.remove();
                            
                                const cachedItems = await getRecipeData(productoId);
                                const itemsFiltrados = cachedItems.filter(item => item.id != id);
                                await setRecipeData(productoId, itemsFiltrados);
                                console.log('Cache de recetas actualizada (BORRAR)');

                            } catch (error) {
                               await addSyncAction(action);
                               await addNotification({ type: 'warning', message: `No se pudo quitar. La acción '${action.description}' se guardó localmente.`, timestamp: new Date().toISOString() });
                            }
                        } else {
                            await addSyncAction(action);
                            await addNotification({ type: 'warning', message: `Sin conexión. La acción '${action.description}' se guardó localmente.`, timestamp: new Date().toISOString() });
                        }
                    }
                });
             }
        });
    }
    
    // ... (loadRecipeDetails, renderRecipeList, addRecipeItemOptimistic, addPendingRecipeItemsOptimistic, markPendingDeletionsOptimistic se mantienen igual) ...
    async function loadRecipeDetails(productoId) {
        const ingredientList = document.getElementById('recipe-ingredient-list');
        if (!ingredientList) return;
        
        ingredientList.innerHTML = `<p id="loading-msg" class="text-gray-500 p-4">Cargando ingredientes de la receta...</p>`;
        
        try {
            if (!isOnline) throw new Error('Offline mode');

            const response = await fetch(`api/recetas.php?producto_id=${productoId}`, { credentials: 'include' });
            if (!response.ok) throw new Error(`Error de red: ${response.statusText}`);
            
            let recipeItems = await response.json();

            recipeItems = recipeItems.map(item => ({ 
                ...item, 
                producto_id: Number(productoId) 
            }));

            await setRecipeData(productoId, recipeItems);
            
            ingredientList.innerHTML = '';
            renderRecipeList(recipeItems, productoId);

        } catch (error) {
             console.warn(`Error al cargar detalles de receta (red): ${error.message}. Intentando desde caché...`);
             
             const recipeItems = await getRecipeData(productoId);
             
             ingredientList.innerHTML = '';
             const offlineMsg = document.createElement('div');
             offlineMsg.className = "p-4 bg-yellow-50 border border-yellow-200 rounded-lg";
             offlineMsg.innerHTML = `<p class="text-sm text-yellow-800">Mostrando datos guardados (sin conexión).</p>`;
             ingredientList.appendChild(offlineMsg);

             renderRecipeList(recipeItems, productoId);
             
             addPendingRecipeItemsOptimistic(productoId);
             markPendingDeletionsOptimistic('delete-recipe-item', ingredientList);
        }
    }

    function renderRecipeList(recipeItems, productoId) {
        const ingredientList = document.getElementById('recipe-ingredient-list');
        if (!ingredientList) return;

        ingredientList.querySelectorAll('.recipe-item').forEach(el => el.remove());
        const noItemsMsg = ingredientList.querySelector('.no-items-msg');
        if (noItemsMsg) noItemsMsg.remove();

        if (!recipeItems || recipeItems.length === 0) {
            if (ingredientList.querySelectorAll('.pending-sync').length === 0) {
                ingredientList.insertAdjacentHTML('beforeend', `<p class="text-gray-500 p-4 no-items-msg">Esta receta aún no tiene ingredientes.</p>`);
            }
            return;
        }
        
        recipeItems.forEach(item => {
            const itemEl = document.createElement('div');
            itemEl.className = 'recipe-item flex justify-between items-center bg-gray-50 p-3 rounded-lg border border-gray-200';
            itemEl.dataset.itemId = item.id;
            itemEl.innerHTML = `
                <div><span class="font-bold">${escapeHTML(item.ingrediente_nombre)}</span> - <span class="text-gray-600">${item.cantidad} ${escapeHTML(item.unidad_medida)}</span></div>
                <div><button class="delete-recipe-item-btn text-red-500 hover:underline" data-id="${item.id}" data-product-id="${productoId}">Eliminar</button></div>
            `;
            ingredientList.appendChild(itemEl);
        });
    }
    
    function addRecipeItemOptimistic(item, isPending = false) {
        const ingredientList = document.getElementById('recipe-ingredient-list');
        if (!ingredientList) return;

        const noItemsMsg = ingredientList.querySelector('.no-items-msg');
        if (noItemsMsg) noItemsMsg.remove();
        
        const itemEl = document.createElement('div');
        itemEl.className = 'recipe-item flex justify-between items-center bg-gray-50 p-3 rounded-lg border border-gray-200';
        itemEl.dataset.itemId = item.id;

        if (isPending) {
            itemEl.classList.add('pending-sync', 'opacity-70');
            itemEl.innerHTML = `
                <div>
                    <span class="font-bold">${escapeHTML(item.ingrediente_nombre)}</span> - <span class="text-gray-600">${item.cantidad} ${escapeHTML(item.unidad_medida)}</span>
                    <span class="text-gray-400 italic text-sm ml-2">(Pendiente)</span>
                </div>
                <div><button class="delete-recipe-item-btn text-gray-400 cursor-not-allowed" data-id="${item.id}" data-product-id="${item.producto_id}" disabled>Eliminar</button></div>
            `;
        } else {
             itemEl.innerHTML = `
                <div><span class="font-bold">${escapeHTML(item.ingrediente_nombre)}</span> - <span class="text-gray-600">${item.cantidad} ${escapeHTML(item.unidad_medida)}</span></div>
                <div><button class="delete-recipe-item-btn text-red-500 hover:underline" data-id="${item.id}" data-product-id="${item.producto_id}">Eliminar</button></div>
            `;
        }
        ingredientList.appendChild(itemEl);
    }
    
    async function addPendingRecipeItemsOptimistic(productoId) {
        const actions = await getSyncActions();
        const pendingAdds = actions.filter(a => 
            a.type === 'add-recipe-item' && a.body.producto_id == productoId
        );
        
        if (pendingAdds.length === 0) return;

        const ingredientList = document.getElementById('recipe-ingredient-list');
        if (!ingredientList) return;
        
        const noItemsMsg = ingredientList.querySelector('.no-items-msg');
        if (noItemsMsg) noItemsMsg.remove();

        const ingredientes = await getAllData('ingredientes');

        for (const action of pendingAdds) {
            const data = action.body;
            
            if (document.querySelector(`[data-action-id="${action.id}"]`)) continue;

            const ingrediente = ingredientes.find(i => i.id == data.ingrediente_id);
            const nombreIngrediente = ingrediente ? ingrediente.nombre : `Ingrediente ID ${data.ingrediente_id}`;
            const unidadMedida = ingrediente ? ingrediente.unidad_medida : '??';

            const itemEl = document.createElement('div');
            itemEl.className = 'recipe-item flex justify-between items-center bg-gray-50 p-3 rounded-lg border border-gray-200 pending-sync opacity-70';
            itemEl.dataset.actionId = action.id;
            itemEl.innerHTML = `
                <div>
                    <span class="font-bold">${escapeHTML(nombreIngrediente)}</span> - <span class="text-gray-600">${data.cantidad} ${escapeHTML(unidadMedida)}</span>
                    <span class="text-gray-400 italic text-sm ml-2">(Pendiente)</span>
                </div>
                <div><button class="delete-recipe-item-btn text-gray-400 cursor-not-allowed" data-id="temp" disabled>Eliminar</button></div>
            `;
            ingredientList.appendChild(itemEl);
        }
    }
    
    async function markPendingDeletionsOptimistic(actionType, containerElement) {
        const actions = await getSyncActions();
        const pendingDeletes = actions.filter(a => a.type === actionType);
        
        const idSelector = (actionType === 'delete-recipe-item') ? 'data-item-id' : 'data-row-id';

        pendingDeletes.forEach(action => {
            const id = action.body.id;
            const itemElement = containerElement.querySelector(`[${idSelector}="${id}"]`);
            if (itemElement) {
                itemElement.classList.add('opacity-40', 'italic', 'pending-delete');
                const deleteBtn = itemElement.querySelector('.delete-btn, .delete-recipe-item-btn');
                if (deleteBtn) {
                    deleteBtn.disabled = true;
                    deleteBtn.classList.add('cursor-not-allowed');
                }
            }
        });
    }

    // ... (updateTableRowOptimistic se mantiene igual) ...
    async function updateTableRowOptimistic(module, data) {
        let tableBody;
        if (module === 'productos') tableBody = document.getElementById('productos-table-body');
        else if (module === 'proveedores') tableBody = document.getElementById('providers-table-body');
        else if (module === 'ingredientes') tableBody = document.getElementById('ingredients-table-body');
        
        if (!tableBody) return;
        
        const row = tableBody.querySelector(`[data-row-id="${data.id}"]`);
        if (!row) {
            console.warn('No se encontró la fila para actualizar optimísticamente:', data.id);
            return;
        }

        row.className = 'border-b border-gray-200 hover:bg-brand-light-cream pending-sync opacity-70';
        
        if (module === 'productos') {
            row.innerHTML = `
                <td class="py-3 px-4">${escapeHTML(data.nombre)}</td>
                <td class="py-3 px-4">$${parseFloat(data.precio).toFixed(2)}</td>
                <td class="py-3 px-4 hidden md:table-cell">${escapeHTML(data.descripcion || '')}</td>
                <td class="py-3 px-4">
                    <span class="text-gray-400 italic text-sm">Edición pendiente</span> 
                </td>
            `;
        } else if (module === 'proveedores') {
            row.innerHTML = `
                <td class="py-3 px-4">${escapeHTML(data.nombre)}</td>
                <td class="py-3 px-4">${escapeHTML(data.contacto_nombre || '')}</td>
                <td class="py-3 px-4 hidden md:table-cell">${escapeHTML(data.telefono || '')}</td>
                <td class="py-3 px-4 hidden md:table-cell">${escapeHTML(data.email || '')}</td>
                <td class="py-3 px-4"><span class="text-gray-400 italic text-sm">Edición pendiente</span></td>
            `;
        } else if (module === 'ingredientes') {
            let proveedorNombre = 'N/A';
            if (data.proveedor_id) {
                 try {
                    const proveedores = await getAllData('proveedores');
                    const prov = proveedores.find(p => p.id == data.proveedor_id);
                    if (prov) proveedorNombre = prov.nombre;
                 } catch (e) {}
            }

            row.innerHTML = `
                <td class="py-3 px-4">${escapeHTML(data.nombre)}</td>
                <td class="py-3 px-4">${data.stock}</td>
                <td class="py-3 px-4 hidden sm:table-cell">${escapeHTML(data.unidad_medida)}</td>
                <td class="py-3 px-4 hidden md:table-cell">${escapeHTML(proveedorNombre)}</td> 
                <td class="py-3 px-4"><span class="text-gray-400 italic text-sm">Edición pendiente</span></td>
            `;
        }
    }


    // --- FUNCIONES GENÉRICAS Y DE UTILIDAD ---
    
    function addTableActionListeners(module) {
        const idMap = {
            productos: 'productos-table-body',
            proveedores: 'providers-table-body',
            ingredientes: 'ingredients-table-body'
        };
        const tableBodySelector = idMap[module];
        const tableBody = document.getElementById(tableBodySelector);
        if (!tableBody) return;

        markPendingDeletionsOptimistic(`delete-${module.slice(0, -1)}`, tableBody);

        tableBody.addEventListener('click', async (e) => {
            const target = e.target.closest('button'); // Mejorar el click target
            if (!target) return; // No se hizo clic en un botón

            const id = target.dataset.id;
            const row = target.closest('tr');
            
            if (target.classList.contains('edit-btn')) {
                let data;
                try {
                    if (!isOnline) throw new Error('Offline, usando caché.');
                    const response = await fetch(`api/${module}.php?id=${id}`, { credentials: 'include' });
                    if (!response.ok) throw new Error('No se pudieron cargar los datos de la red');
                    data = await response.json();
                } catch (error) {
                    console.warn(error.message);
                    const allItems = await getAllData(module);
                    data = allItems.find(item => item.id == id); 
                }

                if (!data) {
                    Swal.fire('Error', 'No se pudieron cargar los datos para editar, ni desde la red ni desde la caché.', 'error');
                    return;
                }

                if (module === 'productos') {
                    document.getElementById('product-id').value = data.id;
                    document.getElementById('nombre').value = data.nombre;
                    document.getElementById('descripcion').value = data.descripcion;
                    document.getElementById('precio').value = data.precio;
                    document.getElementById('modal-title').textContent = 'Editar Producto';
                    document.getElementById('product-modal').classList.remove('hidden');
                } else if (module === 'proveedores') {
                    document.getElementById('provider-id').value = data.id;
                    document.getElementById('nombre-provider').value = data.nombre;
                    document.getElementById('contacto_nombre').value = data.contacto_nombre;
                    document.getElementById('telefono').value = data.telefono;
                    document.getElementById('email').value = data.email;
                    document.getElementById('modal-title-provider').textContent = 'Editar Proveedor';
                    document.getElementById('provider-modal').classList.remove('hidden');
                } else if (module === 'ingredientes') {
                    document.getElementById('ingredient-id').value = data.id;
                    document.getElementById('nombre-ingredient').value = data.nombre;
                    document.getElementById('stock').value = data.stock;
                    document.getElementById('unidad_medida').value = data.unidad_medida;
                    const providerSelect = document.getElementById('proveedor-id');
                    await populateDropdown('api/proveedores.php', providerSelect, 'Sin proveedor', 'proveedores');
                    providerSelect.value = data.proveedor_id || '';
                    document.getElementById('modal-title-ingredient').textContent = 'Editar Ingrediente';
                    document.getElementById('ingredient-modal').classList.remove('hidden');
                }
            }

            if (target.classList.contains('delete-btn')) {
                const moduleName = module.slice(0, -1);
                Swal.fire({
                    title: '¿Estás seguro?',
                    text: `¿Realmente quieres eliminar este ${moduleName}?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#aaa',
                    confirmButtonText: 'Sí, ¡eliminar!',
                    cancelButtonText: 'Cancelar'
                }).then(async (result) => {
                    if (result.isConfirmed) {
                        const action = {
                            type: `delete-${moduleName}`,
                            url: `api/${module}.php`,
                            method: 'DELETE',
                            body: { id: id },
                            timestamp: new Date().toISOString(),
                            description: `Eliminar ${moduleName} (ID: ${id})`
                        };
                        
                        if(row) {
                            row.classList.add('opacity-40', 'italic', 'pending-delete');
                            row.querySelectorAll('button').forEach(btn => btn.disabled = true);
                        }
                        
                        if (isOnline) {
                            try {
                                // --- MODIFICACIÓN: Usar fetchAPI con CSRF ---
                                const response = await fetch(`${action.url}?id=${id}`, { 
                                    method: 'DELETE', 
                                    credentials: 'include',
                                    headers: { 'X-CSRF-Token': csrfToken }
                                });
                                
                                const resJson = await response.json();
                                if (!response.ok) throw new Error(resJson.error || 'Error al eliminar.');
                                // --- FIN MODIFICACIÓN ---
                                
                                await addNotification({ type: 'success', message: `El ${moduleName} se eliminó del servidor.`, timestamp: new Date().toISOString() });
                                if(row) row.remove();
                                
                                // Actualizar caché
                                const items = await getAllData(module);
                                const newItems = items.filter(item => item.id != id);
                                await setAllData(module, newItems);
                            
                            } catch (error) {
                               await addSyncAction(action);
                               await addNotification({ type: 'warning', message: `No se pudo eliminar. La acción '${action.description}' se guardó localmente.`, timestamp: new Date().toISOString() });
                            }
                        } else {
                            await addSyncAction(action);
                            await addNotification({ type: 'warning', message: `Sin conexión. La acción '${action.description}' se guardó localmente.`, timestamp: new Date().toISOString() });
                        }
                    }
                });
            }
        });
    }

    // ... (populateDropdown se mantiene igual) ...
    async function populateDropdown(apiUrl, selectElement, defaultOptionText, cacheStoreName) {
        if (!selectElement) return;
        
        selectElement.innerHTML = `<option value="">Cargando...</option>`;
        let items = [];

        try {
            if (!isOnline) throw new Error('Offline mode');
            const response = await fetch(apiUrl, { credentials: 'include' });
            if (!response.ok) throw new Error('Error de red');
            items = await response.json();
            
            if (cacheStoreName) {
                await setAllData(cacheStoreName, items);
            }

        } catch (error) {
            console.warn(`Error al cargar dropdown desde ${apiUrl}, usando caché...`, error.message);
            if (cacheStoreName) {
                items = await getAllData(cacheStoreName);
            }
        }
        
        selectElement.innerHTML = `<option value="">${defaultOptionText}</option>`;
        
        if (items.length > 0) {
            items.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.nombre;
                selectElement.appendChild(option);
            });
        } else {
            selectElement.innerHTML = `<option value="">No hay datos disponibles</option>`;
        }
    }


    function escapeHTML(str) {
        if (str === null || str === undefined) return '';
        const p = document.createElement('p');
        p.appendChild(document.createTextNode(String(str)));
        return p.innerHTML;
    }

    // --- LÓGICA DEL MENÚ MÓVIL ---
    // ... (setupMobileMenu se mantiene igual) ...
    function setupMobileMenu() {
        const mobileMenuButton = document.getElementById('mobile-menu-button');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        if (mobileMenuButton && sidebar && overlay) {
            mobileMenuButton.addEventListener('click', () => {
                sidebar.classList.toggle('-translate-x-full');
                overlay.classList.toggle('hidden');
            });
            overlay.addEventListener('click', () => {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            });
        }
    }

    // --- LÓGICA DE CERRAR SESIÓN SEGURA ---
    // ... (initLogout se mantiene igual) ...
    function initLogout() {
        const logoutBtn = document.getElementById('logout-btn');

        if (logoutBtn && csrfToken) {
            logoutBtn.addEventListener('click', async (e) => {
                e.preventDefault(); 

                Swal.fire({
                    title: '¿Quieres cerrar la sesión?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, salir',
                    cancelButtonText: 'No'
                }).then(async (result) => {
                    if (result.isConfirmed) {
                        try {
                            const response = await fetch('api/logout.php', {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-Token': csrfToken
                                },
                                credentials: 'include'
                            });

                            const resData = await response.json();

                            if (resData.success) {
                                window.location.href = resData.redirect;
                            } else {
                                throw new Error(resData.error || 'Error al cerrar sesión');
                            }
                        } catch (error) {
                            console.error('Error al cerrar sesión:', error);
                            Swal.fire('Error', 'No se pudo cerrar la sesión.', 'error');
                        }
                    }
                });
            });
        }
    }

    // --- REGISTRO DEL SERVICE WORKER (¡MODIFICADO!) ---
    function registerServiceWorker() {
        if ('serviceWorker' in navigator && window.firebaseMessaging) {
            navigator.serviceWorker
                .register('./firebase-messaging-sw.js', { scope: '/Reposteria_PWA/' })
                .then(registration => {
                    console.log('Service Worker (FCM) registrado con éxito:', registration.scope);
                    // Guardamos el registro para usarlo con getToken
                    window.swRegistration = registration;
                    
                    // Manejar Notificaciones en PRIMER PLANO
                    window.firebaseMessaging.onMessage((payload) => {
                        console.log('Mensaje recibido en primer plano:', payload);
                        Toast.fire({
                            icon: 'info',
                            title: payload.data.title, // <--- CORREGIDO
                            text: payload.data.body,  // <--- CORREGIDO
                        });
                        
                        // Recargar la vista actual para reflejar los cambios
                        const currentView = contentArea.dataset.currentView || 'dashboard';
                        loadView(currentView);
                    });

                })
                .catch(error => console.error('Error al registrar el Service Worker:', error));
        }
    }

    // --- NUEVAS FUNCIONES DE NOTIFICACIÓN ---
    
    /**
     * Pide permiso al usuario para mostrar notificaciones.
     */
    async function requestNotificationPermission() {
        try {
            const permission = await Notification.requestPermission();
            if (permission === 'granted') {
                Toast.fire({ icon: 'success', title: '¡Permiso de notificaciones concedido!' });
                await getAndSaveToken(window.firebaseMessaging);
            } else {
                Toast.fire({ icon: 'warning', title: 'No has concedido el permiso' });
            }
        } catch (error) {
            console.error('Error al solicitar permiso:', error);
            Toast.fire({ icon: 'error', title: 'Error al solicitar permiso' });
        }
    }

    /**
     * Obtiene el token de FCM y lo envía al backend (api/save_token.php)
     */
    async function getAndSaveToken(messaging) {
        try {
            if (!window.swRegistration) {
                console.warn('El Service Worker aún no está listo, esperando...');
                await new Promise(resolve => setTimeout(resolve, 1000));
            }

            const token = await messaging.getToken({ 
                vapidKey: 'BIUZ-ayDmbpIb0XQ5LaYkF791CxucyglYJutA1qgGd3Ebp19LrtbycYYlwbFxN5uJYV0klaK5spG_nZOpskjZLY', // Tu VAPID Key
                serviceWorkerRegistration: window.swRegistration 
            });

            console.log('Token FCM Obtenido:', token);

            // Enviar el token a nuestro servidor PHP para guardarlo
            const response = await fetch('api/save_token.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken // Usamos el token CSRF de la sesión
                },
                body: JSON.stringify({ token: token }),
                credentials: 'include'
            });

            const resData = await response.json();
            
            if (resData.success) {
                Toast.fire({ icon: 'info', title: '¡Este dispositivo recibirá notificaciones!' });
            } else {
                throw new Error(resData.message || 'No se pudo guardar el token en el servidor');
            }

        } catch (error) {
            console.error('Error al obtener el token o guardarlo:', error);
            Swal.fire({ 
                icon: 'error', 
                title: 'Error al activar notificaciones',
                text: error.message
            });
        }
    }


    // --- INICIALIZACIÓN (¡REVERTIDA!) ---
    loadView('dashboard');
    setupMobileMenu();
    initLogout();
    registerServiceWorker(); // Llama a la versión modificada que registra el SW de Firebase
    window.addEventListener('online', updateOnlineStatus);
    window.addEventListener('offline', updateOnlineStatus);
    updateOnlineStatus(); 
});