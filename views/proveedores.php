<div class="flex justify-between items-center mb-8">
    <h1 class="font-serif-display text-4xl font-bold text-brand-brown">Gestión de Proveedores</h1>
    <button id="add-provider-btn" class="bg-brand-accent hover:bg-brand-dark-accent text-white font-bold py-2 px-4 rounded-full transition duration-300 transform hover:scale-105 flex items-center">
        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
        Añadir Proveedor
    </button>
</div>

<div class="bg-white p-6 rounded-xl shadow-md overflow-x-auto">
    <table class="w-full text-left">
        <thead class="border-b-2 border-brand-light-brown">
            <tr>
                <th class="py-3 px-4 font-bold">Nombre</th>
                <th class="py-3 px-4 font-bold">Contacto</th>
                <th class="py-3 px-4 font-bold hidden md:table-cell">Teléfono</th>
                <th class="py-3 px-4 font-bold hidden md:table-cell">Email</th>
                <th class="py-3 px-4 font-bold">Acciones</th>
            </tr>
        </thead>
        <tbody id="providers-table-body">
            <tr><td colspan="4" class="text-center py-4">Cargando proveedores...</td></tr>
        </tbody>
    </table>
</div>

<!-- Modal para Añadir/Editar Proveedor -->
<div id="provider-modal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg">
        <div class="flex justify-between items-center p-6 border-b border-gray-200">
            <h2 id="modal-title-provider" class="text-2xl font-bold font-serif-display text-brand-brown">Añadir Proveedor</h2>
            <button id="close-modal-btn-provider" class="text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        
        <form id="provider-form" class="p-6">
            <input type="hidden" id="provider-id" name="id">
            
            <div class="mb-4">
                <label for="nombre-provider" class="block text-brand-brown text-sm font-bold mb-2">Nombre del Proveedor</label>
                <input type="text" id="nombre-provider" name="nombre" class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700" required>
            </div>
            
            <div class="mb-4">
                <label for="contacto_nombre" class="block text-brand-brown text-sm font-bold mb-2">Persona de Contacto</label>
                <input type="text" id="contacto_nombre" name="contacto_nombre" class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700">
            </div>
            
            <div class="mb-4">
                <label for="telefono" class="block text-brand-brown text-sm font-bold mb-2">Teléfono</label>
                <input type="tel" id="telefono" name="telefono" class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700">
            </div>

            <div class="mb-6">
                <label for="email" class="block text-brand-brown text-sm font-bold mb-2">Email</label>
                <input type="email" id="email" name="email" class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700">
            </div>      
            
            <div class="flex justify-end space-x-4">
                <button type="button" id="cancel-btn-provider" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-full">Cancelar</button>
                <button type="submit" class="bg-brand-accent hover:bg-brand-dark-accent text-white font-bold py-2 px-4 rounded-full">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>
