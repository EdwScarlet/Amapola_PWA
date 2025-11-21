# 🍰 Gestor de Repostería Amapola (PWA)

Sistema de gestión de inventario, producción y proveedores para la repostería "Amapola". Desarrollado como una **Aplicación Web Progresiva (PWA)** con capacidades *offline-first* y notificaciones push en tiempo real.

## 🚀 Características Principales

* **PWA Completa:** Instalable en dispositivos móviles y de escritorio.
* **Soporte Offline:** Gestión de inventario y productos sin conexión a internet mediante `IndexedDB` y sincronización automática al recuperar la red.
* **Notificaciones Push:** Alertas en tiempo real (vía Firebase Cloud Messaging v1) para todo el equipo cuando se realizan cambios importantes (CRUD).
* **Gestión de Recetas:** Control detallado de ingredientes por producto.
* **Interfaz Reactiva:** Diseño adaptable construido con **TailwindCSS**.

## 🛠️ Tecnologías Utilizadas

**Backend:**
* PHP 8.x (API RESTful)
* MySQL / MariaDB
* [kreait/firebase-php](https://github.com/kreait/firebase-php) (Integración con FCM)
* Composer (Gestor de dependencias)

**Frontend:**
* JavaScript (Vanilla ES6+)
* Service Workers & Web App Manifest
* IndexedDB (con librería `idb`)
* Firebase JS SDK (Cliente)
* TailwindCSS
* SweetAlert2

## ⚙️ Instalación y Despliegue

Sigue estos pasos para levantar el proyecto en un entorno local (XAMPP/WAMP/LAMP):

### 1. Base de Datos
1.  Crea una base de datos llamada `reposteria_db`.
2.  Importa el archivo `reposteria_db.sql` incluido en la raíz del proyecto.
3.  Verifica la configuración de conexión en `api/conexion.php`.

### 2. Backend y Dependencias
1.  Asegúrate de tener [Composer](https://getcomposer.org/) instalado.
2.  Ejecuta el siguiente comando en la raíz del proyecto para instalar las librerías de PHP:
    ```bash
    composer install
    ```
3.  **Configuración de Firebase:**
    * Coloca tu archivo de credenciales de servicio (`firebase-creds.json`) en la carpeta `/api/`.
    * Verifica que la ruta en `config.php` apunte correctamente a este archivo.

### 3. Frontend
1.  Asegúrate de que el archivo `firebase-messaging-sw.js` y `dashboard.php` tengan la configuración correcta de tu proyecto de Firebase (`apiKey`, `projectId`, etc.).

### 4. Ejecución
Para que las características de PWA (Service Workers y Notificaciones) funcionen correctamente, el proyecto debe servirse a través de **HTTPS** o **localhost**.

* Abre tu navegador en: `http://localhost/Reposteria_PWA/`
* **Credenciales de Acceso (Demo):**
    * **Usuario:** `admin@amapola.com`
    * **Contraseña:** `admin123`

## 🔔 Notificaciones Push

El sistema implementa un flujo híbrido para garantizar la entrega de notificaciones:
1.  **En Segundo Plano:** El Service Worker maneja la notificación nativa del sistema.
2.  **En Primer Plano:** La aplicación intercepta el mensaje y muestra un "Toast" no intrusivo para evitar duplicidad.

## 👥 Equipo de Desarrollo (IDyGS 10º)

Proyecto desarrollado para la asignatura de **Aplicaciones Web Progresivas** en la UTNC.

* **David Eduardo Rodríguez Dávila** - *Backend, Integración FCM y Módulo de Recetas.*
* **Celeste Yazmín Becerra Saucedo** - *Módulo de Proveedores y Lógica Offline.*
* **Saúl Flores Ramírez** - *Módulo de Productos y UX/UI.*
* **José Raymundo Rivera Carrillo** - *Módulo de Ingredientes y Service Workers.*

---
© 2025 Amapola Repostería