# 🚀 Kairos — Sistema ERP Web

![Kairos](https://img.shields.io/badge/Laravel-11-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-00758F?style=for-the-badge&logo=mysql&logoColor=white)
![Tailwind](https://img.shields.io/badge/Tailwind%20CSS-3.0-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)

> **Plataforma integral de gestión empresarial** — Dashboard ejecutivo, facturación, inventario, compras y cartera financiera para PyMEs. Diseñado con patrones escalables, transacciones seguras y arquitectura modular.

---

## 📋 Tabla de contenidos

- [✨ Características](#-características)
- [🛠️ Stack tecnológico](#-stack-tecnológico)
- [⚙️ Arquitectura](#-arquitectura)
- [🚀 Quick Start](#-quick-start)
- [📁 Estructura del proyecto](#-estructura-del-proyecto)
- [📊 Módulos](#-módulos)
- [🧪 Testing](#-testing)
- [🎯 Decisiones técnicas](#-decisiones-técnicas)

---

## ✨ Características

### 📊 Dashboard Ejecutivo
- **KPIs en tiempo real** — ingresos, margen bruto, rotación de cartera
- **Gráfico de ventas** — últimos 6 meses con tendencias
- **Top 5 productos** más vendidos y productos con stock bajo
- **Alertas de cartera vencida** — seguimiento automático de deudas pendientes

### 💰 Facturación & Compras
- Creación de facturas con **IVA automático (19%)**
- Generación de **PDFs optimizados** con barryvdh/laravel-dompdf
- Trazabilidad de estados: pendiente → pagada
- Órdenes de compra con **actualización automática de stock**
- Historial completo de operaciones

### 📦 Gestión de Inventario
- Control de stock con **alertas de mínimo configurable**
- **3 precios de venta** por producto (lista, mayorista, especial)
- Auditoría de movimientos — cada entrada/salida registrada
- Búsqueda y filtrado avanzado
- Reporte de inventario por familia de productos

### 💳 Cartera Financiera
- **Cuentas por cobrar y por pagar** unificadas
- Sistema de abonos polimórficos — pagos parciales sin redundancia
- Fechas de vencimiento y recordatorios automáticos
- Seguimiento de saldos pendientes por cliente/proveedor

### 👥 Gestión de Terceros
- Registro de **clientes con datos tributarios** (NIT, tipo de persona, régimen)
- Base de proveedores con contactos y condiciones de pago
- Gestión de vendedores y comisiones (preparado para expansión)
- Localización completa para **Colombia** (zona horaria, códigos)

### 🔐 Autenticación & Seguridad
- Registro con verificación de email
- Recuperación de contraseña segura
- Rutas protegidas con middleware de autenticación
- Transacciones ACID en operaciones críticas

---

## 🛠️ Stack tecnológico

| **Capa** | **Tecnología** | **Descripción** |
|---|---|---|
| Backend | **Laravel 11 + PHP 8.2** | Framework MVC escalable con Eloquent ORM |
| Frontend | **Blade + Tailwind CSS + Bootstrap 5** | Templates dinámicos con diseño responsive |
| Assets | **Vite 6** | Bundler moderno con Hot Module Replacement |
| Base de datos | **MySQL 8.0 / MariaDB** | Soporte para transacciones e índices optimizados |
| PDF | **barryvdh/laravel-dompdf** | Generación de documentos sin dependencias externas |
| Testing | **PestPHP** | Framework moderno y fluido para tests |
| Herramientas | **Composer, npm, Concurrently, Laravel Pint** | Automatización y formateo de código |

---

## ⚙️ Arquitectura

### Patrones & Principios

```
┌─────────────────────────────────────────────┐
│         Controllers (HTTP)                   │
│  FacturaController, CompraController, etc.   │
└────────────────┬────────────────────────────┘
                 │
┌────────────────▼────────────────────────────┐
│         Models (Eloquent)                    │
│  Factura, Compra, Cliente, Movimiento, etc.  │
└────────────────┬────────────────────────────┘
                 │
┌────────────────▼────────────────────────────┐
│         Database Layer                       │
│  Migrations, Seeders, Transactions           │
└─────────────────────────────────────────────┘
```

### Decisiones de Diseño

✅ **MVC Strict** — Separación clara entre lógica de negocio, vistas y controladores

✅ **Transacciones ACID** — Operaciones de facturación y compras envueltas en transacciones para garantizar consistencia

✅ **Polimorfismo en Abonos** — Un único modelo `Abono` maneja pagos tanto de clientes como de proveedores (sin duplicación)

✅ **Eager Loading** — Queries optimizadas con `with()` y `selectRaw()` para evitar N+1 queries en el dashboard

✅ **Auditoría de Inventario** — Cada movimiento registra: referencia, cantidad anterior, cantidad nueva y timestamp

✅ **PDFs en Blade** — Plantillas reutilizables sin generar archivos en disco (streaming directo)

✅ **Vite Hot Module Replacement** — Desarrollo ágil con recarga automática de assets

---

## 🚀 Quick Start

### Requisitos previos
```
✓ PHP >= 8.2 (mbstring, pdo_mysql, openssl, tokenizer, xml)
✓ Composer
✓ Node.js >= 18 + npm
✓ MySQL / MariaDB
```

### Instalación

```bash
# 1️⃣ Clonar el repositorio
git clone https://github.com/tu-usuario/kairos.git
cd kairos

# 2️⃣ Instalar dependencias
composer install
npm install

# 3️⃣ Configurar entorno
cp .env.example .env
php artisan key:generate

# 4️⃣ Base de datos
# Editar .env con tus credenciales
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=db_kairos

# 5️⃣ Ejecutar migraciones y seeders
php artisan migrate --seed

# 6️⃣ Compilar assets
npm run build

# 7️⃣ Levantar servidor
php artisan serve
```

Accede a `http://localhost:8000`

### Desarrollo con HMR

```bash
# Levanta Laravel + Vite con recarga en caliente
composer run dev
```

---

## 📁 Estructura del proyecto

```
kairos/
├── app/
│   ├── Http/
│   │   ├── Controllers/           # 10+ Controladores (Factura, Compra, etc.)
│   │   └── Middleware/            # Autenticación y permisos
│   ├── Models/                    # 13 Modelos Eloquent
│   └── Traits/                    # Funcionalidad compartida
│
├── database/
│   ├── migrations/                # 20 Migraciones (schema)
│   ├── factories/                 # Factories para testing
│   └── seeders/                   # Datos iniciales
│
├── resources/
│   ├── views/                     # 43 Plantillas Blade
│   │   ├── dashboard/
│   │   ├── facturas/
│   │   ├── inventario/
│   │   ├── cartera/
│   │   └── auth/
│   ├── js/                        # Entry point Vite
│   └── sass/                      # Estilos SCSS
│
├── public/
│   ├── backend/                   # AdminLTE + Plugins
│   └── pdf/                       # PDFs generados
│
├── routes/
│   └── web.php                    # Definición de rutas
│
├── tests/
│   └── Feature/                   # Tests PestPHP
│
└── config/                        # Configuración de la app
```

---

## 📊 Módulos

| Módulo | Rutas | Funcionalidad |
|---|---|---|
| 🏠 **Dashboard** | `/home` | KPIs, gráficas, alertas |
| 📦 **Productos** | `/productos` | CRUD, stock, precios múltiples |
| 👥 **Clientes** | `/clientes` | Gestión con datos tributarios |
| 🏭 **Proveedores** | `/proveedores` | Base de proveedores |
| 💼 **Vendedores** | `/vendedores` | Equipo comercial |
| 📄 **Facturas** | `/facturas` | Emisión, PDF, estados |
| 📥 **Compras** | `/compras` | Órdenes, actualización stock |
| 💰 **Cartera Clientes** | `/carteraClientes` | Cuentas por cobrar + abonos |
| 💳 **Cartera Proveedores** | `/carteraProveedores` | Cuentas por pagar + abonos |
| 📋 **Movimientos** | `/movimientos` | Auditoría de inventario |

> Todas las rutas requieren autenticación

---

## 🧪 Testing

```bash
# Ejecutar todos los tests
php artisan test

# Con cobertura
php artisan test --coverage

# Test específico
php artisan test tests/Feature/FacturaTest.php
```

---

## 🎯 Decisiones técnicas

### 1️⃣ Laravel 11 + PHP 8.2
- **Razón:** Framework moderno, robusto y con comunidad activa
- **Ventaja:** Eloquent ORM reduce código boilerplate, migrations versionan schema, middleware simplifican autenticación

### 2️⃣ Transacciones ACID en operaciones críticas
```php
DB::transaction(function () {
    $factura->save();
    $movimiento->save();
    // Si falla alguna, se revierte todo automáticamente
});
```
- **Razón:** Evita inconsistencias — si falla la creación de movimiento, la factura no se crea

### 3️⃣ Polimorfismo en Abonos
```php
class Abono extends Model {
    public function pagable() {
        return $this->morphTo();
    }
}
```
- **Razón:** Un modelo para pagos de clientes Y proveedores. Escalable y sin duplicación

### 4️⃣ Eager Loading en Dashboard
```php
Factura::with('cliente')
    ->selectRaw('...') // Solo campos necesarios
    ->get();
```
- **Razón:** Dashboard con 100+ registros sería lento sin optimización

### 5️⃣ PDFs con Blade
- **Razón:** Reutilizar vistas existentes, no depender de librerías externas en runtime

### 6️⃣ Vite + HMR
- **Razón:** Desarrollo ágil con recarga automática de estilos y JS

---

## 🔒 Producción

```bash
# Antes de desplegar:

# 1. Seguridad
- Eliminar ruta /kairos-setup-install
- APP_ENV=production
- APP_DEBUG=false

# 2. Performance
php artisan config:cache
php artisan route:cache

# 3. Email
# Configurar MAIL_* en .env con servidor real

# 4. Backups
# Automatizar backups de base de datos
```

---

## 📚 Aprendizajes clave

Este proyecto me permitió profundizar en:

✔️ **Arquitectura MVC escalable** — Separación de responsabilidades clara  
✔️ **Transacciones de base de datos** — Garantizar integridad en operaciones críticas  
✔️ **Polimorfismo en ORM** — Reutilizar lógica con Eloquent  
✔️ **Query optimization** — Eager loading y selectRaw para eliminar N+1 queries  
✔️ **Testing con PestPHP** — Framework moderno y sintaxis fluida  
✔️ **Vite + HMR** — Desarrollo frontend ágil con recarga en caliente  
✔️ **PDF generation** — Generar documentos dinámicos sin dependencias externas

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

Este proyecto está bajo licencia **MIT**. Ver `LICENSE` para más detalles.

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
