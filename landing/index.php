<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Amapola Repostería</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Meta Tags -->
    <meta name="author" content="David Rodriguez, Celeste Becerra, Saul Flores y Raymundo Rivera">
    <meta name="description" content="Descubre la exquisitez de la repostería artesanal en Amapola. Pasteles, tartas y dulces elaborados con pasión e ingredientes frescos para endulzar tus momentos especiales.">
    <meta name="keywords" content="repostería, pasteles, tartas, dulces, artesanal, postres, panadería, Amapola, celebraciones, eventos, personalizados">
    
    <!-- Open Graph Tags -->
    <meta name="og:title" content="Amapola Repostería - Alta Repostería Artesanal">
    <meta name="og:type" content="website">
    <meta name="og:url" content="http://localhost/Reposteria_PWA/">
    <meta name="og:image" content="http://localhost/Reposteria_PWA/favicon.png">
    <meta name="og:site_name" content="Amapola Repostería">
    <meta name="og:description" content="Descubre la exquisitez de la repostería artesanal en Amapola. Pasteles, tartas y dulces elaborados con pasión e ingredientes frescos para endulzar tus momentos especiales.">

    <meta name="theme-color" content="#F26522">
    <!-- <link rel="manifest" href="manifest.json"> -->
    <link rel="icon" href="../favicon.ico" sizes="48x48">
    <link rel="shortcut icon" href="../favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="../assets/img/icons/icon-192x192.png">

    <!-- Google Fonts -->
    <link href='http://fonts.googleapis.com/css?family=Open+Sans:400,300,600,700,800' rel='stylesheet' type='text/css'>
    
    <!-- TailwindCSS -->
    <link rel="stylesheet" href="../assets/css/style.css">

</head>
<body class="bg-brand-cream text-brand-brown font-sans">

    <!-- Barra de Navegación -->
    <header class="absolute top-0 left-0 w-full z-10 p-6 text-white">
        <div class="container mx-auto flex justify-between items-center">
            <a href="#" class="text-2xl font-serif-display font-bold">Amapola</a>
            <nav class="hidden md:flex space-x-8">
                <a href="#especialidades" class="hover:text-brand-accent transition duration-300">Especialidades</a>
                <a href="#nosotros" class="hover:text-brand-accent transition duration-300">Nosotros</a>
                <a href="#contacto" class="hover:text-brand-accent transition duration-300">Contacto</a>
            </nav>
            <div class="flex items-center space-x-4">
                <!-- <a href="#contacto" class="bg-brand-accent hover:bg-brand-dark-accent text-white font-bold py-2 px-6 rounded-full transition duration-300">
                    Pedir Ahora
                </a> -->
                
                <!-- Botón directo al Dashboard --> 
                <a href="../dashboard.php" class="bg-brand-accent hover:bg-brand-dark-accent text-white font-bold py-2 px-6 rounded-full transition duration-300">
                    Dashboard
                </a>
                
                <!-- Botón de Login--> 
                <a href="../index.php" class="bg-brand-accent hover:bg-brand-dark-accent text-white font-bold p-2  rounded-full transition duration-300">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>                                          
                </a>
                
            </div> 
            
        </div>
    </header>

    <!-- Contenido Principal -->
    <main class="relative min-h-screen flex items-center justify-center text-center text-white overflow-hidden">
        <div class="absolute inset-0 z-0">
            <img src="assets/img/img1.webp" 
                 alt="Pastel de chocolate decorado con flores" 
                 class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-black opacity-40"></div>
        </div>
        <div class="relative z-10 px-4">
            <h1 class="font-serif-display text-5xl md:text-7xl lg:text-8xl font-bold mb-4" style="text-shadow: 2px 2px 8px rgba(0,0,0,0.6);">
                El Arte de Endulzar Momentos
            </h1>
            <p class="text-lg md:text-xl max-w-2xl mx-auto mb-8">
                Ingredientes frescos, recetas con alma y un toque de magia en cada creación.
            </p>
            <a href="#especialidades" class="bg-brand-accent hover:bg-brand-dark-accent text-white font-bold py-3 px-8 rounded-full text-lg transition duration-300 transform hover:scale-105">
                Descubre Nuestras Creaciones
            </a>
        </div>
    </main>

    <!-- Sección de Especialidades -->
    <section id="especialidades" class="py-20 bg-white">
        <div class="container mx-auto px-6 text-center">
            <h2 class="font-serif-display text-4xl font-bold mb-4 text-brand-brown">Nuestras Especialidades</h2>
            <p class="text-gray-600 max-w-2xl mx-auto mb-12">
                Cada postre cuenta una historia. Estos son algunos de nuestros capítulos favoritos.
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10">
                <div class="bg-brand-cream rounded-lg shadow-lg overflow-hidden transform hover:-translate-y-2 transition duration-300">
                    <img src="assets/img/img2.webp" alt="Tarta de frutos rojos" class="w-full h-64 object-cover">
                    <div class="p-6">
                        <h3 class="font-serif-display text-2xl font-bold text-brand-brown mb-2">Tarta de Frutos Rojos</h3>
                        <p class="text-gray-600">Base crocante, crema pastelera suave y una corona de frutos rojos frescos de temporada.</p>
                    </div>
                </div>
                <div class="bg-brand-cream rounded-lg shadow-lg overflow-hidden transform hover:-translate-y-2 transition duration-300">
                    <img src="assets/img/img3.jpeg" alt="Macarons de colores" class="w-full h-64 object-cover">
                    <div class="p-6">
                        <h3 class="font-serif-display text-2xl font-bold text-brand-brown mb-2">Macarons Parisinos</h3>
                        <p class="text-gray-600">Delicados y coloridos, con rellenos que van desde el chocolate belga hasta la frambuesa.</p>
                    </div>
                </div>
                <div class="bg-brand-cream rounded-lg shadow-lg overflow-hidden transform hover:-translate-y-2 transition duration-300">
                    <img src="assets/img/img4.jpeg" alt="Pastel de chocolate" class="w-full h-64 object-cover">
                    <div class="p-6">
                        <h3 class="font-serif-display text-2xl font-bold text-brand-brown mb-2">Pastel Selva Negra</h3>
                        <p class="text-gray-600">Un clásico reinventado con bizcocho de chocolate húmedo, crema y cerezas amarenas.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Sección de Nosotros -->
    <section id="nosotros" class="py-20 bg-brand-cream">
        <div class="container mx-auto px-6 grid md:grid-cols-2 gap-12 items-center">
            <div class="order-2 md:order-1">
                <h2 class="font-serif-display text-4xl font-bold mb-4 text-brand-brown">Pasión en cada Horno</h2>
                <p class="text-gray-600 mb-4">
                    Amapola nació en 2018 como un pequeño sueño familiar: crear repostería que no solo deleitara el paladar, sino que también creara recuerdos. Usamos solo ingredientes de la más alta calidad, apoyando a productores locales siempre que es posible.
                </p>
                <p class="text-gray-600">
                    Nuestra filosofía es simple: la repostería es un acto de amor, y queremos compartir ese amor contigo en cada bocado.
                </p>
            </div>
            <div class="order-1 md:order-2">
                <img src="assets/img/img5.jpeg" 
                     alt="Chef decorando un pastel"
                     class="rounded-lg shadow-xl w-full h-auto">
            </div>
        </div>
    </section>
    
    <!-- Sección de Contacto -->
    <section id="contacto" class="py-20 bg-white">
        <div class="container mx-auto px-6 text-center">
             <h2 class="font-serif-display text-4xl font-bold mb-4 text-brand-brown">¿Tienes un Evento Especial?</h2>
             <p class="text-gray-600 max-w-2xl mx-auto mb-8">
                 Permítenos crear el pastel perfecto para tu celebración. Contáctanos para pedidos personalizados.
             </p>
             <a href="mailto:pedidos@amapolareposteria.com" class="bg-brand-accent hover:bg-brand-dark-accent text-white font-bold py-3 px-8 rounded-full text-lg transition duration-300 transform hover:scale-105">
                Contáctanos
             </a>
        </div>
    </section>

    <!-- Sección de Pie de Página -->
    <footer class="bg-brand-brown text-brand-cream py-10">
        <div class="container mx-auto px-6 text-center">
            <p class="font-serif-display text-2xl mb-4">Amapola Repostería</p>
            <div class="flex justify-center space-x-6 mb-4">
                <a href="#" class="hover:text-brand-accent transition duration-300">Instagram</a>
                <a href="#" class="hover:text-brand-accent transition duration-300">Facebook</a>
                <a href="#" class="hover:text-brand-accent transition duration-300">Pinterest</a>
            </div>
            <p class="text-sm text-gray-400">&copy; 2025 Amapola Repostería. Todos los derechos reservados.</p>
        </div>
    </footer>

    <!-- Smooth Scroll -->
    <script>
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
    </script>

    <!-- <script type="module" src="./firebase-main.js"></script> -->
</body>
</html>
