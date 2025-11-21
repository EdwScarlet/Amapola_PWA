<!-- Encabezado y botón para añadir -->
<div class="flex justify-between items-center mb-8">
    
    <h1 class="font-serif-display text-2xl sm:text-4xl font-bold text-brand-brown">Gestión de Productos</h1>
    
    <button id="add-product-btn" class="bg-brand-accent hover:bg-brand-dark-accent text-white font-bold py-2 px-4 rounded-full transition duration-300 transform hover:scale-105 flex items-center">
        <svg class="w-5 h-5 sm:mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
        <span class="hidden sm:inline">Añadir Producto</span>
    </button>
</div>

<!-- Contenedor de la tabla -->
<div class="bg-white p-6 rounded-xl overflow-x-auto">
    <table class="w-full text-left">
        <thead class="border-b-2 border-brand-light-brown">
            <tr>
                <th class="py-3 px-4 font-bold">Nombre</th>
                <th class="py-3 px-4 font-bold">Precio</th>
                <th class="py-3 px-4 font-bold hidden md:table-cell">Descripción</th>
                <th class="py-3 px-4 font-bold">Acciones</th>
            </tr>
        </thead>
        <!-- El cuerpo de la tabla se llenará dinámicamente con JavaScript -->
        <tbody id="productos-table-body">
            <!-- Fila de ejemplo de carga -->
            <tr>
                <td colspan="4" class="text-center py-4">Cargando productos...</td>
            </tr>
        </tbody>
    </table>
</div>

<!-- =============================================================== -->
<!-- MODAL PARA AÑADIR/EDITAR PRODUCTO (inicialmente oculto) -->
<!-- =============================================================== -->
<div id="product-modal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg">
        <!-- Encabezado del Modal -->
        <div class="flex justify-between items-center p-6 border-b border-gray-200">
            <h2 id="modal-title" class="text-2xl font-bold font-serif-display text-brand-brown">Añadir Nuevo Producto</h2>
            <button id="close-modal-btn" class="text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        
        <!-- Formulario del Modal -->
        <form id="product-form" class="p-6">
            <!-- Campo oculto para guardar el ID del producto al editar -->
            <input type="hidden" id="product-id" name="id">
            
            <!-- Nombre del Producto -->
            <div class="mb-4">
                <label for="nombre" class="block text-brand-brown text-sm font-bold mb-2">Nombre del Producto</label>
                <input type="text" id="nombre" name="nombre" class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-brand-accent-light" required>
            </div>
            
            <!-- Descripción -->
            <div class="mb-4">
                <label for="descripcion" class="block text-brand-brown text-sm font-bold mb-2">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="3" class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-brand-accent-light"></textarea>
            </div>
            
            <!-- Precio -->
            <div class="mb-6">
                <label for="precio" class="block text-brand-brown text-sm font-bold mb-2">Precio</label>
                <input type="number" id="precio" name="precio" step="0.01" min="0" class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-brand-accent-light" required>
            </div>
            
            <!-- Botones de Acción -->
            <div class="flex justify-end space-x-4">
                <button type="button" id="cancel-btn" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-full transition duration-300">
                    Cancelar
                </button>
                <button type="submit" class="bg-brand-accent hover:bg-brand-dark-accent text-white font-bold py-2 px-4 rounded-full transition duration-300">
                    Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>
