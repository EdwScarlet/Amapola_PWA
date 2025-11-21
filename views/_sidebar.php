<!-- views/_sidebar.php -->
<aside id="sidebar" class="bg-white font-semibold w-64 space-y-6 py-7 px-2 absolute inset-y-0 left-0 transform -translate-x-full md:relative md:translate-x-0 transition duration-200 ease-in-out z-30 flex flex-col shadow-lg/20">
    <div class="text-center pb-4 border-b-2 border-brand-light-brown">
        <h1 class="font-serif-display text-2xl font-bold">Amapola Dashboard</h1>
        <small class="text-stone-700">Panel de Control</small>
    </div>
    
    <nav class="flex-grow">
        <a href="./landing/" class="block py-3 px-4 hover:bg-amber-900/70 hover:text-white rounded transition duration-200 flex items-center">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Ir a la Web
        </a>
        <a href="#" data-view="dashboard" class="module-link block py-3 px-4 hover:bg-amber-900/70 hover:text-white rounded transition duration-200 flex items-center">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            Dashboard
        </a>
        <a href="#" data-view="productos" class="module-link block py-3 px-4 hover:bg-amber-900/70 hover:text-white rounded transition duration-200 flex items-center">
             <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5.98a2 2 0 012 2v14a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2zm0 4h10m-10 4h10m-10 4h10"></path></svg>
            Productos
        </a>
        <a href="#" data-view="proveedores" class="module-link block py-3 px-4 hover:bg-amber-900/70 hover:text-white rounded transition duration-200 flex items-center">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
            Proveedores
        </a>
        <a href="#" data-view="ingredientes" class="module-link block py-3 px-4 hover:bg-amber-900/70 hover:text-white rounded transition duration-200 flex items-center">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h2a2 2 0 002-2V9.897a2 2 0 00-.73-1.57L16.29 4.3a2 2 0 00-2.4-.336L2.333 11.23a2 2 0 00-.01 2.828l7.98 7.98a2 2 0 002.827-.002L17 20z"></path></svg>
            Ingredientes
        </a>
        <a href="#" data-view="recetas" class="module-link block py-3 px-4 hover:bg-amber-900/70 hover:text-white rounded transition duration-200 flex items-center">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M17 17h.01"></path></svg>
            Recetas
        </a>
         <a href="#" data-view="notificaciones" class="module-link block py-3 px-4 hover:bg-amber-900/70 hover:text-white rounded transition duration-200 flex items-center">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
            Notificaciones
        </a>
    </nav>
    <a id="logout-btn" class="block py-3 px-4 text-center bg-red-600 text-white rounded border border-b-4 border-red-800 hover:bg-red-700 transition duration-200 flex items-center justify-center cursor-pointer">
        <svg class="w-5 h-5 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
        Cerrar Sesión
    </a>
</aside>

