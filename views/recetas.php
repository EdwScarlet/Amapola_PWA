<div class="mb-8">
    <h1 class="font-serif-display text-4xl font-bold text-brand-brown">Gestión de Recetas</h1>
    <p class="text-gray-600 mt-2">Selecciona un producto para ver, añadir o modificar los ingredientes de su receta.</p>
</div>

<div class="bg-white p-6 rounded-xl shadow-md mb-8">
    <label for="product-recipe-select" class="block text-brand-brown text-sm font-bold mb-2">Seleccionar Producto</label>
    <select id="product-recipe-select" class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700 bg-white">
        <option value="">Cargando productos...</option>
    </select>
</div>

<!-- Contenedor para los detalles de la receta -->
<div id="recipe-details-container" class="hidden">
    
    <div class="flex justify-between items-center mb-6">
        <h2 class="font-serif-display text-3xl font-bold text-brand-brown">Receta de: <span id="recipe-product-name"></span></h2>
    </div>

    <!-- Lista de ingredientes en la receta -->
    <div class="bg-white p-6 rounded-xl shadow-md mb-8">
        <h3 class="text-xl font-bold text-brand-brown mb-4 border-b pb-2">Ingredientes Actuales</h3>
        <div id="recipe-ingredient-list" class="space-y-3">
            <!-- Los ingredientes se cargarán aquí -->
        </div>
    </div>

    <!-- Formulario para añadir un nuevo ingrediente a la receta -->
    <div class="bg-white p-6 rounded-xl shadow-md">
         <h3 class="text-xl font-bold text-brand-brown mb-4 border-b pb-2">Añadir Nuevo Ingrediente</h3>
        <form id="add-ingredient-to-recipe-form" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label for="ingredient-to-add-select" class="block text-brand-brown text-sm font-bold mb-2">Ingrediente</label>
                <select id="ingredient-to-add-select" class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700 bg-white" required>
                    <option value="">Cargando...</option>
                </select>
            </div>
            <div>
                <label for="ingredient-quantity" class="block text-brand-brown text-sm font-bold mb-2">Cantidad</label>
                <input type="number" step="0.01" id="ingredient-quantity" class="shadow-sm appearance-none border rounded-lg w-full py-3 px-4 text-gray-700" placeholder="Ej: 0.5" required>
            </div>
            <button type="submit" class="bg-brand-accent hover:bg-brand-dark-accent text-white font-bold py-3 px-4 rounded-lg transition h-full">
                Añadir a la Receta
            </button>
        </form>
    </div>
</div>
