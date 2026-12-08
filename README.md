# Kairos

Sistema de facturación, inventario y cartera para un negocio pequeño en Colombia.
Hecho con Laravel 11, Blade (AdminLTE / Bootstrap 4), DomPDF y MySQL.

## Qué hace

| Sección | Módulos |
|---|---|
| **Ventas** | Facturas con consecutivo, IVA incluido, descuentos por línea y generales, contado o crédito (plazo por cliente), PDF, exportación a Excel/PDF e impresión en lote. Clientes y vendedores. |
| **Compras** | Compras con IVA y descuentos que suman stock y actualizan el precio de compra. Proveedores. |
| **Inventario** | Productos con 3 precios de venta y stock mínimo, kardex de todos los movimientos y ajustes manuales con motivo. |
| **Cartera** | Cuentas por cobrar y por pagar con abonos, protegidas contra doble clic; anulación de abonos con motivo. |
| **Configuración** | Usuarios con rol administrador o usuario, bitácora de auditoría. |

Reglas que se respetan en todo el sistema:

- Los documentos contables **no se borran**: se anulan con motivo y quedan en la auditoría.
- Todo movimiento de stock pasa por el **kardex**, dentro de una transacción y con bloqueo de filas.
- Los listados se paginan y filtran en el servidor; las exportaciones usan la misma consulta que la pantalla.
- Cada usuario debe cambiar su contraseña en el primer ingreso.

## Estructura

```
app/Http/Controllers   controladores (delgados)
app/Http/Requests      validaciones (Form Requests)
app/Services           lógica de negocio (FacturaService, CompraService)
app/Models             modelos Eloquent y scopes de filtros
app/Support            utilidades: IVA, dinero, Excel, SQL compatible MySQL/SQLite
app/Console/Commands   mantenimiento: verificar y reconciliar carteras, depurar auditoría, roles
resources/views        vistas Blade
tests/                 pruebas Pest (Feature y Unit)
```

## Instalación local

Requisitos: PHP 8.2+, Composer, MySQL o MariaDB, Node (solo para recompilar estilos).

```bash
composer install
cp .env.example .env          # ajustar DB_*, APP_URL, datos KAIROS_* y SESSION_SECURE_COOKIE=false en local sin https
php artisan key:generate
php artisan migrate
php artisan db:seed           # crea admin@kairos.com y muestra su contraseña temporal una sola vez
php artisan serve
```

## Pruebas

Corren sobre SQLite en memoria, sin tocar la base de datos real:

```bash
php artisan test
```

Toda consulta debe funcionar en MySQL (producción) y en SQLite (pruebas). Lo que cambia entre
motores va en `App\Support\Sql`.

## Comandos útiles

```bash
php artisan cartera:verificar        # lista inconsistencias de cartera sin modificar nada
php artisan usuarios:rol {email} {rol}
php artisan auditoria:depurar        # borra auditoría más antigua que KAIROS_AUDITORIA_RETENCION_DIAS
php artisan kairos:exportar-sql-limpio  # regenera kairos_limpia.sql (necesita MySQL)
```

## Despliegue

Ver [DESPLIEGUE.md](DESPLIEGUE.md).
