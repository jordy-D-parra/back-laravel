
```markdown
# SIGIET — Sistema de Gestión de Inventario de Equipos Tecnológicos

Plataforma web en producción desarrollada para centralizar el control de activos tecnológicos, la gestión de préstamos de equipos y la atención de soporte técnico en la **Dirección de Informática de la Gobernación del Estado Yaracuy**.

Reemplaza el seguimiento manual y disperso por un flujo auditado con control de acceso por roles, ingesta automatizada de incidencias por correo electrónico y generación de documentación institucional.

🔗 **Demo en producción:** [sigiet.alwaysdata.net](https://sigiet.alwaysdata.net)  
👤 **Credenciales de prueba:** Usuario `prueba` · Contraseña `prueba`

---

## Características Principales

### 1. Inventario y Trazabilidad de Activos
- Registro detallado de equipos tecnológicos (hardware, periféricos, componentes y estado operativo).
- Historial completo de asignaciones, ubicaciones, cambios de estado y mantenimientos realizados.
- Control de disponibilidad en tiempo real para evitar conflictos en préstamos.

### 2. Gestión de Préstamos y Soporte Técnico
- Flujo estructurado para solicitudes de préstamo de equipos y órdenes de servicio técnico.
- **Ingesta automatizada vía IMAP:** Lectura periódica de correos electrónicos institucionales para convertir incidencias entrantes en tickets de soporte de forma automática.
- Seguimiento de estados desde la recepción hasta el cierre y entrega del equipo.

### 3. Seguridad, Roles y Auditoría
- **Alta controlada:** Sin registro público abierto; los administradores crean y gestionan las cuentas y credenciales del personal conforme a las políticas de seguridad institucional.
- **Control de Acceso Basado en Roles (RBAC):** Permisos granulares según el perfil operativo dentro de la dirección.
- **Auditoría de acciones:** Registro histórico de operaciones críticas (creación, edición, cambios de estado y movimientos de inventario).

### 4. Reportería Institucional y Actas Automatizadas
- **13 reportes descargables (PDF y Excel):** Estadísticas operativas, listados de inventario por estado/ubicación, historial de soporte técnico, métricas de préstamos y consolidados administrativos.
- **3 actas transaccionales vía correo electrónico:** Generación y envío automático en PDF de actas de entrega, recepción y conformidad directamente al correo del solicitante al aprobarse préstamos o cerrarse servicios técnicos.

---

## Stack Tecnológico

| Capa | Tecnologías |
| :--- | :--- |
| **Backend** | PHP 8.x · Laravel |
| **Base de Datos** | PostgreSQL (34 migraciones, integridad referencial y trazabilidad) |
| **Frontend** | Blade · Bootstrap · JavaScript |
| **Integraciones** | Cliente IMAP (ingesta de tickets) · Generación de PDF y hojas de cálculo Excel · SMTP transaccional |
| **Despliegue** | Entorno Linux en AlwaysData |

---

## Vistas del Sistema

> *Nota: Para visualizar las capturas en GitHub, guarda tus imágenes en la ruta `docs/screenshots/` con los nombres indicados o actualiza los enlaces.*

| Panel Principal | Gestión de Inventario y Soporte |
| :---: | :---: |
| ![Dashboard](docs/screenshots/dashboard.png) | ![Inventario](docs/screenshots/inventario.png) |

---

## Instalación y Despliegue Local

### Requisitos previos
- PHP >= 8.2 con extensiones `pdo_pgsql`, `pgsql`, `imap`, `gd`, `mbstring`, `xml`, `zip`
- Composer
- PostgreSQL >= 14
- Node.js y NPM (para compilación de assets)

### Pasos de configuración

1. **Clonar el repositorio e instalar dependencias:**
   ```bash
   git clone [https://github.com/jordy-D-parra/NOMBRE-DEL-REPO.git](https://github.com/jordy-D-parra/NOMBRE-DEL-REPO.git)
   cd NOMBRE-DEL-REPO
   composer install
   npm install && npm run build

```

2. **Configurar variables de entorno:**
```bash
cp .env.example .env
php artisan key:generate

```


3. **Ajustar credenciales en el archivo `.env`:**
Configura la conexión a PostgreSQL, el servidor SMTP para el envío de actas y las credenciales IMAP para la ingesta de tickets:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sigiet
DB_USERNAME=tu_usuario
DB_PASSWORD=tu_contraseña

MAIL_MAILER=smtp
# ... configuración SMTP

IMAP_HOST=imap.tudominio.com
IMAP_PORT=993
IMAP_USERNAME=soporte@tudominio.com
IMAP_PASSWORD=tu_clave_imap

```


4. **Ejecutar migraciones y seeders:**
```bash
php artisan migrate --seed

```


5. **Iniciar el servidor local y el planificador de tareas (para la ingesta IMAP):**
```bash
php artisan serve
php artisan schedule:work

```



---

## Contexto y Autoría

Proyecto sociotecnológico desarrollado en el marco del **Programa Nacional de Formación (PNF) en Ingeniería en Informática** de la **UPTYAB** (Universidad Politécnica Territorial de Yaracuy "Arístides Bastidas"), implementado en producción para la Gobernación del Estado Yaracuy.

* **Equipo de desarrollo:** 5 integrantes.
* **Mi rol principal:** Arquitectura backend en Laravel, diseño y normalización del modelo de datos en PostgreSQL, implementación de RBAC y auditoría, ingesta IMAP, motor de reportes/actas y despliegue en producción.

---

**Desarrollado por [Jordanys Parra**](https://jordy-d-parra.github.io/mi-portafolio/) · [GitHub](https://www.google.com/search?q=https://github.com/jordy-D-parra)

```

### Dos pequeños ajustes antes de hacer `git push`:
1. En el paso 1 de instalación, cambia `NOMBRE-DEL-REPO` por el slug exacto que tiene tu repositorio en GitHub.
2. Verifica en tu `.env.example` cómo nombraste exactamente las variables de IMAP (por si usaste `IMAP_HOST` u otro prefijo del paquete que instalaste) para que coincidan al pie de la letra con el ejemplo del README.

```