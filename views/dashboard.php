<!-- views/dashboard.php -->
 
<div class="p-8 rounded-xl">
    <h1 class="font-serif-display text-4xl font-bold text-brand-brown mb-4">¡Bienvenido a Amapola!</h1>
    <p class="text-gray-600 text-lg mb-8">
        Este es tu panel de control. Desde aquí puedes gestionar todos los aspectos de tu repostería.
    </p>

    <!-- Aquí podrías añadir tarjetas con estadísticas o accesos directos en el futuro -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        
        <div class="bg-white p-6 rounded-xl shadow-md border-b-4 border-blue-600 flex items-center space-x-4">
            <div class="bg-blue-200 p-3 rounded-full">
                <!-- Icono de Productos -->
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5.98a2 2 0 012 2v14a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2zm0 4h10m-10 4h10m-10 4h10"></path></svg>
            </div>
            <div>
                <p class="text-gray-500">Productos</p>
                <p id="stats-productos" class="text-2xl font-bold text-brand-brown">Cargando...</p>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-sm border-b-4 border-green-600 flex items-center space-x-4">
            <div class="bg-green-100 p-3 rounded-full">
                 <!-- Icono de Ingredientes -->
                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
            </div>
            <div>
                <p class="text-gray-500">Ingredientes</p>
                <p id="stats-ingredientes" class="text-2xl font-bold text-brand-brown">Cargando...</p>
            </div>
        </div>

    </div>
</div>
