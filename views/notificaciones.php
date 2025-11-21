<!-- views/notificaciones.php -->

<div class="flex justify-between items-center mb-8">
    <h1 class="font-serif-display text-4xl font-bold text-brand-brown">Historial de Actividad</h1>
    
    <button id="btnNotificaciones" class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-4 rounded-full transition duration-300 flex items-center">
        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
        Activar Notificaciones
    </button>
    
    <button id="clear-notifications-btn" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold py-2 px-4 rounded-full transition duration-300 flex items-center">
        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
        Limpiar Historial
    </button>
</div>

<div class="bg-white p-6 rounded-xl shadow-md">
    <div id="notification-list" class="space-y-4">
        <!-- Las notificaciones dinámicas se cargarán aquí -->
        
        <!-- Ejemplo de notificación pendiente -->
        <div class="example-notification flex items-start p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
            <div class="flex-shrink-0">
                <svg class="w-6 h-6 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div class="ml-4 flex-grow">
                <p class="font-bold text-yellow-800">Acción Pendiente</p>
                <p class="text-sm text-gray-600">Creación del producto "Pastel de Fresa" está esperando conexión para sincronizarse.</p>
                <small class="text-gray-400">Hace 2 minutos</small>
            </div>
        </div>

        <!-- Ejemplo de notificación de éxito -->
        <div class="example-notification flex items-start p-4 bg-green-50 border border-green-200 rounded-lg">
            <div class="flex-shrink-0">
                <svg class="w-6 h-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div class="ml-4 flex-grow">
                <p class="font-bold text-green-800">Sincronización Exitosa</p>
                <p class="text-sm text-gray-600">El producto "Tarta de Manzana" se ha guardado correctamente en el servidor.</p>
                <small class="text-gray-400">Hace 10 minutos</small>
            </div>
        </div>

         <!-- Ejemplo de notificación de error -->
        <div class="example-notification flex items-start p-4 bg-red-50 border border-red-200 rounded-lg">
            <div class="flex-shrink-0">
                <svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div class="ml-4 flex-grow">
                <p class="font-bold text-red-800">Error de Sincronización</p>
                <p class="text-sm text-gray-600">No se pudo eliminar el proveedor "Harinas del Norte" (ID: 3). El servidor rechazó la petición.</p>
                <small class="text-gray-400">Hace 1 hora</small>
            </div>
        </div>
        
        <p id="no-notifications-message" class="text-center text-gray-500 py-8 hidden">No hay actividad reciente.</p>

    </div>
</div>

