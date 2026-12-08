# 🚀 Kairos — Sistema ERP Web

![Kairos](https://img.shields.io/badge/Laravel-11-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-00758F?style=for-the-badge&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/AdminLTE-Bootstrap%204-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![Pest](https://img.shields.io/badge/Tests-Pest-F28D1A?style=for-the-badge)

> **Plataforma integral de gestión empresarial** — Dashboard ejecutivo, facturación, inventario, compras y cartera financiera para PyMEs en Colombia. Diseñado con patrones escalables, transacciones seguras y arquitectura modular.

---

## 📋 Tabla de contenidos

- [✨ Características](#-características)
- [🛠️ Stack tecnológico](#️-stack-tecnológico)
- [⚙️ Arquitectura](#️-arquitectura)
- [🚀 Quick Start](#-quick-start)
- [📁 Estructura del proyecto](#-estructura-del-proyecto)
- [📊 Módulos](#-módulos)
- [🧪 Testing](#-testing)
- [🧰 Comandos útiles](#-comandos-útiles)
- [🎯 Decisiones técnicas](#-decisiones-técnicas)
- [🔒 Producción](#-producción)

---

## ✨ Características

### 📊 Dashboard Ejecutivo
- **Indicadores en tiempo real** — ventas, cartera pendiente y pagada, cartera vencida
- **Gráfico de ventas** — últimos 6 meses
- **Top 5 productos** más vendidos y productos con stock bajo
- **Alertas de cartera vencida** — seguimiento de deudas pendientes

### 💰 Facturación & Compras
- Facturas con **consecutivo propio** y **IVA incluido** (tarifa configurable, 19 % por defecto) desglosado en base gravable e IVA
- **Descuentos** por línea y generales (porcentaje o valor fijo)
- Pago de **contado o a crédito**, con plazo de crédito por cliente y por proveedor
- **PDF** de cada documento, exportación del listado a **Excel/PDF** e impresión en lote
- Compras que **suman stock** y actualizan el precio de compra
- Los documentos **no se borran: se anulan con motivo**, devuelven el stock y quedan en la auditoría

### 📦 Gestión de Inventario
- Control de stock con **alertas de mínimo configurable**
- **3 precios de venta** por producto
- **Kardex** — cada entrada, salida, anulación y ajuste manual queda registrado con stock antes y después
- Búsqueda y filtros en el servidor, con exportación a Excel/PDF

### 💳 Cartera Financiera
- **Cuentas por cobrar y por pagar**
- Sistema de **abonos polimórficos** — pagos parciales sin redundancia
- **Protección contra doble clic**: el mismo envío nunca registra dos abonos
- Fechas de vencimiento según el plazo del tercero y filtro de cartera vencida
- Anulación de abonos con motivo

### 👥 Gestión de Terceros
- Registro de **clientes con datos tributarios** (NIT, tipo de persona, régimen)
- Proveedores con contactos y **condiciones de pago** (plazo de crédito)
- Gestión de vendedores
- Localización para **Colombia** (zona horaria, moneda COP, idioma)

### 🔐 Autenticación & Seguridad
- **Sin registro público**: las cuentas las crea un administrador
- **Cambio de contraseña obligatorio** en el primer ingreso y cuando un administrador asigna una
- Roles **administrador** y **usuario**; eliminar, anular y cambiar estados es solo para administradores
- Usuarios desactivados pierden la sesión de inmediato
- **Bitácora de auditoría**: quién creó, cambió o anuló cada registro, inicios de sesión e intentos fallidos
- Recuperación de contraseña por correo
- Transacciones ACID y bloqueo de filas en las operaciones de stock y cartera

---

## 🛠️ Stack tecnológico

| **Capa** | **Tecnología** | **Descripción** |
|---|---|---|
| Backend | **Laravel 11 + PHP 8.2** | Framework MVC con Eloquent ORM |
| Frontend | **Blade + AdminLTE (Bootstrap 4)** | Plantillas con diseño responsive, DataTables y SweetAlert2 |
| Assets | **Vite 6** | Bundler con Hot Module Replacement |
| Base de datos | **MySQL / MariaDB** | Producción; las pruebas corren en SQLite en memoria |
| PDF | **barryvdh/laravel-dompdf** | Documentos y reportes generados en el servidor |
| Excel | **ZipArchive** (sin librerías) | `.xlsx` con números reales que Excel puede sumar |
| Testing | **PestPHP** | Más de 160 pruebas de flujo, permisos y concurrencia de stock |
| Herramientas | **Composer, npm, Concurrently, Laravel Pint** | Automatización y formateo de código |

---

## ⚙️ Arquitectura

### Capas

```
┌─────────────────────────────────────────────┐
│   Controllers (HTTP, delgados)               │
│   FacturaController, CompraController, ...   │
└───────┬─────────────────────────┬───────────┘
        │                         │
┌───────▼────────────┐   ┌────────▼───────────┐
│  Form Requests      │   │  Services          │
│  Validación         │   │  Lógica de negocio │
│  StoreFacturaReq... │   │  FacturaService... │
└────────────────────┘   └────────┬───────────┘
                                  │
┌─────────────────────────────────▼───────────┐
│   Models (Eloquent) + scopes de filtros      │
│   Factura, Compra, Cartera*, Producto, ...   │
└─────────────────────────────────┬───────────┘
                                  │
┌─────────────────────────────────▼───────────┐
│   Database: migraciones, transacciones,      │
│   lockForUpdate, kardex, auditoría           │
└─────────────────────────────────────────────┘
```

### Decisiones de Diseño

✅ **Controladores delgados** — la validación vive en Form Requests y la lógica de negocio en `app/Services`

✅ **Transacciones ACID + bloqueo de filas** — facturas, compras, anulaciones y abonos bloquean stock y cartera (`lockForUpdate`) para que dos operaciones simultáneas no se pisen

✅ **Los documentos no se borran** — se anulan con motivo, fecha y usuario, y quedan en la auditoría

✅ **Polimorfismo en Abonos** — un único modelo `Abono` maneja pagos de clientes y de proveedores

✅ **Kardex** — cada movimiento registra referencia, cantidad, stock anterior, stock nuevo y usuario

✅ **Listados paginados en el servidor** — filtros e indicadores con `COUNT`/`SUM` en la base de datos; las exportaciones usan la misma consulta que la pantalla

✅ **Compatible con MySQL y SQLite** — lo que cambia entre motores vive en `App\Support\Sql`

✅ **PDFs en Blade** — plantillas reutilizables, enviadas directo al navegador sin guardarse en disco

---

## 🚀 Quick Start

### Requisitos previos
```
✓ PHP >= 8.2 (mbstring, pdo_mysql, openssl, tokenizer, xml, zip, gd)
✓ Composer
✓ Node.js >= 18 + npm
✓ MySQL / MariaDB
```

### Instalación

```bash
# 1️⃣ Clonar el repositorio
git clone https://github.com/LuisaFernanda-1/Kairos.git
cd Kairos

# 2️⃣ Instalar dependencias
composer install
npm install

# 3️⃣ Configurar entorno
cp .env.example .env
php artisan key:generate

# 4️⃣ Base de datos: editar .env con tus credenciales
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=kairos
# En local sin https:
SESSION_SECURE_COOKIE=false

# 5️⃣ Ejecutar migraciones y seeder
php artisan migrate --seed
# El seeder crea admin@kairos.com y muestra su contraseña temporal UNA sola vez.
# Kairos pide cambiarla en el primer ingreso.

# 6️⃣ Compilar assets
npm run build

# 7️⃣ Levantar servidor
php artisan serve
```

Accede a `http://localhost:8000`

### Desarrollo con HMR

```bash
# Levanta Laravel + cola + Vite con recarga en caliente
composer run dev
```

---

## 📁 Estructura del proyecto

```
kairos/
├── app/
│   ├── Console/Commands/          # Mantenimiento: carteras, auditoría, roles, SQL limpio
│   ├── Http/
│   │   ├── Controllers/           # Controladores delgados
│   │   ├── Middleware/            # Admin, usuario activo, cambio de contraseña pendiente
│   │   └── Requests/              # Validaciones (Form Requests) y filtros de listados
│   ├── Models/                    # Modelos Eloquent
│   │   └── Concerns/              # Auditable, filtros de cartera
│   ├── Services/                  # FacturaService, CompraService
│   └── Support/                   # IVA, dinero, Excel, menú, SQL MySQL/SQLite
│
├── database/
│   ├── migrations/                # Esquema versionado (nunca se editan, se agregan)
│   ├── factories/                 # Factories para testing
│   └── seeders/                   # Administrador inicial
│
├── resources/views/               # Plantillas Blade por módulo
│   ├── facturas/  compras/  productos/  movimientos/
│   ├── clientes/  proveedores/  vendedores/
│   ├── carteraClientes/  carteraProveedores/
│   ├── usuarios/  auditoria/  perfil/  reportes/
│   └── layouts/  partials/  auth/
│
├── public/backend/                # AdminLTE + plugins
├── routes/web.php                 # Rutas (todas requieren sesión)
├── tests/                         # Pruebas Pest (Feature y Unit)
├── kairos_limpia.sql              # Base limpia para instalar sin consola
└── DESPLIEGUE.md                  # Guía de instalación en hosting
```

---

## 📊 Módulos

El menú lateral se organiza por secciones (`App\Support\Menu`):

| Sección | Módulo | Ruta | Funcionalidad |
|---|---|---|---|
| 🏠 | **Dashboard** | `/home` | Indicadores, gráficas, alertas |
| Ventas | 📄 **Facturas** | `/facturas` | Emisión, PDF, anulación, exportación |
| Ventas | 👥 **Clientes** | `/clientes` | Datos tributarios y plazo de crédito |
| Ventas | 💼 **Vendedores** | `/vendedores` | Equipo comercial |
| Compras | 📥 **Compras** | `/compras` | Registro, stock, anulación, exportación |
| Compras | 🏭 **Proveedores** | `/proveedores` | Base de proveedores y plazo de crédito |
| Inventario | 📦 **Productos** | `/productos` | CRUD, stock, precios múltiples, ajustes |
| Inventario | 📋 **Kardex** | `/movimientos` | Historial de movimientos de inventario |
| Cartera | 💰 **Cuentas por cobrar** | `/carteraClientes` | Saldos y abonos de clientes |
| Cartera | 💳 **Cuentas por pagar** | `/carteraProveedores` | Saldos y abonos a proveedores |
| Configuración | 🛡️ **Usuarios** | `/usuarios` | Cuentas y roles (solo administradores) |
| Configuración | 🔍 **Auditoría** | `/auditoria` | Bitácora de cambios (solo administradores) |

> Todas las rutas requieren autenticación

---

## 🧪 Testing

Las pruebas corren sobre SQLite en memoria, sin tocar la base de datos real:

```bash
# Ejecutar todos los tests
php artisan test

# Con cobertura (requiere Xdebug o PCOV)
php artisan test --coverage

# Test específico
php artisan test tests/Feature/FacturaCompraServiceTest.php
```

Toda consulta debe funcionar en MySQL (producción) y en SQLite (pruebas). Diferencia conocida:
en MySQL la búsqueda con `LIKE` ignora tildes y mayúsculas ("diaz" encuentra "Díaz"); en SQLite no.

---

## 🧰 Comandos útiles

```bash
php artisan cartera:verificar             # lista inconsistencias de cartera sin modificar nada
php artisan usuarios:rol {email} {rol}    # sin argumentos lista usuarios y roles
php artisan auditoria:depurar             # borra auditoría más antigua que KAIROS_AUDITORIA_RETENCION_DIAS
php artisan kairos:exportar-sql-limpio    # regenera kairos_limpia.sql (necesita MySQL)
```

---

## 🎯 Decisiones técnicas

### 1️⃣ Laravel 11 + PHP 8.2
- **Razón:** Framework moderno, robusto y con comunidad activa
- **Ventaja:** Eloquent ORM reduce código repetido, las migraciones versionan el esquema y los middleware simplifican autenticación y permisos

### 2️⃣ Transacciones ACID y bloqueo de filas en operaciones críticas
```php
DB::transaction(function () {
    $productos = Producto::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
    // factura + líneas + kardex + cartera: si algo falla, se revierte todo
});
```
- **Razón:** Evita inconsistencias y que dos ventas simultáneas dejen el stock negativo

### 3️⃣ Servicios y Form Requests
- **Razón:** `FacturaService` y `CompraService` concentran la lógica de negocio; la validación carga los productos una sola vez (`whereIn`) sin importar cuántas líneas tenga el documento

### 4️⃣ Polimorfismo en Abonos
```php
class Abono extends Model {
    public function carterable() {
        return $this->morphTo();
    }
}
```
- **Razón:** Un modelo para pagos de clientes y proveedores. Escalable y sin duplicación

### 5️⃣ Paginación e indicadores en la base de datos
```php
Factura::filtrarListado($filtros)->paginate(25);
Factura::indicadores(); // COUNT/SUM, sin cargar todos los registros
```
- **Razón:** Los listados siguen siendo rápidos con miles de documentos

### 6️⃣ PDFs con Blade
- **Razón:** Reutilizar vistas existentes, sin servicios externos

---

## 🔒 Producción

La guía completa está en [DESPLIEGUE.md](DESPLIEGUE.md). Lo esencial:

```bash
# 1. Seguridad
APP_ENV=production
APP_DEBUG=false
SESSION_SECURE_COOKIE=true      # con certificado SSL
# El dominio debe apuntar a public/
# El administrador inicial debe cambiar la contraseña en el primer ingreso (Kairos lo obliga)

# 2. Performance
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 3. Email
# Configurar MAIL_* en .env con un servidor real (recuperación de contraseña)

# 4. Backups
# Automatizar copias de la base de datos
```

---

## 📚 Aprendizajes clave

Este proyecto me permitió profundizar en:

✔️ **Arquitectura MVC escalable** — Controladores delgados, servicios y Form Requests  
✔️ **Transacciones de base de datos** — Garantizar integridad y concurrencia en operaciones críticas  
✔️ **Polimorfismo en ORM** — Reutilizar lógica con Eloquent  
✔️ **Optimización de consultas** — Paginación, eager loading y agregados en SQL  
✔️ **Testing con PestPHP** — Pruebas de flujo, permisos y concurrencia  
✔️ **Vite + HMR** — Desarrollo frontend ágil con recarga en caliente  
✔️ **Generación de PDF y Excel** — Documentos dinámicos desde el servidor

---

## 🤝 Cómo contribuir

Si encuentras bugs o tienes sugerencias:

1. Fork el repositorio
2. Crea una rama (`git checkout -b feature/mi-feature`)
3. Commit tus cambios (`git commit -m 'Add: mi feature'`)
4. Push a la rama (`git push origin feature/mi-feature`)
5. Abre un Pull Request

---

## 📝 Licencia

Este proyecto está bajo licencia **MIT**.

---

## 👨‍💻 Autor

**Luisa** — Full-Stack Developer | Laravel | PHP | PostgreSQL

- 🔗 [LinkedIn](https://www.linkedin.com/in/luisa-fernanda-ovallos-carrascal-237155357/)
- 💻 [GitHub](https://github.com/LuisaFernanda-1/)


---

<div align="center">

**⭐ Si te gustó este proyecto, considera darle una estrella en GitHub**

Hecho con ❤️ en Colombia

</div>
