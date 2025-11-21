<div class="flex justify-between items-center mb-8">
    <h1 class="font-serif-display text-4xl font-bold text-brand-brown">Gestión de Ingredientes</h1>
    <button id="add-ingredient-btn" class="bg-brand-accent hover:bg-brand-dark-accent text-white font-bold py-2 px-4 rounded-full transition duration-300 transform hover:scale-105 flex items-center">
        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
        Añadir Ingrediente
    </button>
</div>

<div class="bg-white p-6 rounded-xl shadow-md overflow-x-auto">
    <table class="w-full text-left">
        <thead class="border-b-2 border-brand-light-brown">
            <tr>
                <th class="py-3 px-4 font-bold">Nombre</th>
                <th class="py-3 px-4 font-bold">Stock</th>
                <th class="py-3 px-4 font-bold hidden sm:table-cell">Unidad</th>
                <th class="py-3 px-4 font-bold hidden md:table-cell">Proveedor</th>
                <th class="py-3 px-4 font-bold">Acciones</th>
            </tr>
        </thead>
        <tbody id="ingredients-table-body">
            <!-- Los datos se cargarán aquí con JavaScript -->
        </tbody>
    </table>
</div>

<!-- Modal para Añadir/Editar Ingrediente -->
<div id="ingredient-modal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg">
        <div class="flex justify-between items-center p-6 border-b border-gray-200">
            <h2 id="modal-title-ingredient" class="text-2xl font-bold font-serif-display text-brand-brown">Añadir Ingrediente</h2>
            <button id="close-modal-btn-ingredient" class="text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        
        <form id="ingredient-form" class="p-6">
            <input type="hidden" id="ingredient-id" name="id">
            
            <div class="mb-4">
                <label for="nombre-ingredient" class="block text-brand-brown text-sm font-bold mb-2">Nombre del Ingrediente</label>
                <input type="text" id="nombre-ingredient" name="nombre" class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700" required>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label for="stock" class="block text-brand-brown text-sm font-bold mb-2">Stock Actual</label>
                    <input type="number" step="0.01" id="stock" name="stock" class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700" required>
                </div>
                <div>
                    <label for="unidad_medida" class="block text-brand-brown text-sm font-bold mb-2">Unidad de Medida</label>
                    <select id="unidad_medida" name="unidad_medida" class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700 bg-white" required>
                        <option value="kg">Kilogramos (kg)</option>
                        <option value="g">Gramos (g)</option>
                        <option value="L">Litros (L)</option>
                        <option value="ml">Mililitros (ml)</option>
                        <option value="unidades">Unidades</option>
                    </select>
                </div>
            </div>
            
            <div class="mb-6">
                <label for="proveedor-id" class="block text-brand-brown text-sm font-bold mb-2">Proveedor (Opcional)</label>
                <select id="proveedor-id" name="proveedor_id" class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700 bg-white">
                    <!-- Opciones de proveedores se cargarán aquí -->
                </select>
            </div>
            
            <div class="flex justify-end space-x-4">
                <button type="button" id="cancel-btn-ingredient" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-full">Cancelar</button>
                <button type="submit" class="bg-brand-accent hover:bg-brand-dark-accent text-white font-bold py-2 px-4 rounded-full">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

