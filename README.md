# 🛒 Sistema de Inventario y Ventas — "Comercial La Esquina Verde"

Proyecto guiado **pre-certificación · Desarrollador Full Stack** (Módulo 1: Creación de sitios web con HTML5, CSS3 y JavaScript + PHP/MySQL).

Aplicación web hecha con **PHP puro (sin frameworks), MySQL, HTML5, CSS3 y JavaScript** para que un pequeño comercio controle sus productos, existencias, compras a proveedores y ventas.

> Todos los nombres de negocios, personas, NIT y teléfonos son **ficticios**.

## ✨ Funcionalidades

| Módulo | Qué hace |
|---|---|
| Login con roles | `admin` y `vendedor`, contraseñas cifradas con `password_hash` |
| Dashboard | Ventas e ingresos del día, valor del inventario, productos con stock bajo, últimas ventas |
| Productos | CRUD, filtro por categoría, buscador instantáneo, activar/desactivar, **kardex** por producto |
| Categorías / Proveedores / Clientes | CRUD completo con validaciones y protección de llaves foráneas |
| Entradas | Compras a proveedores con varias líneas → **suman stock** |
| Ventas | Venta con líneas dinámicas (JS), validación de stock, **transacción** + `SELECT … FOR UPDATE` |
| Anulación | El admin anula una venta y el stock regresa (queda registrado en el kardex) |
| Comprobante | Vista imprimible (`Ctrl + P`) |
| Reportes | Ventas por día (gráfica CSS), top 5 productos, ventas por categoría |
| Usuarios | Alta/edición de usuarios y roles |

## 🧰 Requisitos (Windows)

- [XAMPP](https://www.apachefriends.org/es/index.html) 8.2 o superior (Apache + PHP 8 + MySQL/MariaDB)
- [Visual Studio Code](https://code.visualstudio.com/)
- [Git para Windows](https://git-scm.com/download/win) (opcional, para clonar)

## 🚀 Instalación rápida

1. Copia (o clona) esta carpeta dentro de `C:\xampp\htdocs\` → `C:\xampp\htdocs\inventario-ventas-php`
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/naps-tech/ejercicio1.git inventario-ventas-php
   ```
2. Abre el **XAMPP Control Panel** y presiona **Start** en *Apache* y *MySQL*.
3. Entra a <http://localhost/phpmyadmin> → pestaña **Importar** → selecciona `database/inventario_ventas.sql` → **Importar**.
4. Abre <http://localhost/inventario-ventas-php/>

| Usuario | Contraseña | Rol |
|---|---|---|
| `admin` | `Admin123*` | Administrador |
| `vendedor` | `Vendedor123*` | Vendedor |

Si tu MySQL tiene contraseña o usa otro puerto, cambia los datos en `config/database.php`.

## 🗂️ Estructura

```
inventario-ventas-php/
├── config/database.php        # Conexión PDO y datos del negocio
├── includes/
│   ├── funciones.php          # e(), dinero(), flash(), CSRF
│   ├── auth.php               # Protege páginas y controla roles
│   ├── header.php / footer.php
├── assets/
│   ├── css/estilos.css        # Variables CSS, Grid, Flexbox, responsive, impresión
│   └── js/app.js, lineas.js   # Menú, confirmaciones, buscador, líneas de venta
├── database/inventario_ventas.sql
├── index.php (login) · logout.php · dashboard.php
├── productos.php · categorias.php · proveedores.php · clientes.php
├── entradas.php · venta_nueva.php · ventas.php · venta_ver.php
└── reportes.php · usuarios.php
```

## 🧱 Diagrama entidad-relación

```mermaid
erDiagram
    USUARIOS ||--o{ VENTAS : registra
    USUARIOS ||--o{ ENTRADAS : registra
    USUARIOS ||--o{ MOVIMIENTOS_INVENTARIO : realiza
    CATEGORIAS ||--o{ PRODUCTOS : agrupa
    PROVEEDORES |o--o{ PRODUCTOS : surte
    PROVEEDORES ||--o{ ENTRADAS : entrega
    CLIENTES ||--o{ VENTAS : compra
    VENTAS ||--|{ DETALLE_VENTA : contiene
    PRODUCTOS ||--o{ DETALLE_VENTA : "se vende en"
    ENTRADAS ||--|{ DETALLE_ENTRADA : contiene
    PRODUCTOS ||--o{ DETALLE_ENTRADA : "ingresa en"
    PRODUCTOS ||--o{ MOVIMIENTOS_INVENTARIO : registra

    USUARIOS {
        int id PK
        varchar nombre
        varchar usuario UK
        varchar password_hash
        enum rol
        tinyint activo
    }
    CATEGORIAS {
        int id PK
        varchar nombre UK
        varchar descripcion
    }
    PROVEEDORES {
        int id PK
        varchar nombre
        varchar nit
        varchar telefono
        varchar correo
    }
    PRODUCTOS {
        int id PK
        varchar codigo UK
        varchar nombre
        int categoria_id FK
        int proveedor_id FK
        decimal precio_compra
        decimal precio_venta
        int stock
        int stock_minimo
        tinyint activo
    }
    CLIENTES {
        int id PK
        varchar nombre
        varchar nit
        varchar telefono
    }
    VENTAS {
        int id PK
        int cliente_id FK
        int usuario_id FK
        datetime fecha
        decimal total
        enum estado
    }
    DETALLE_VENTA {
        int id PK
        int venta_id FK
        int producto_id FK
        int cantidad
        decimal precio_unitario
        decimal subtotal
    }
    ENTRADAS {
        int id PK
        int proveedor_id FK
        int usuario_id FK
        datetime fecha
        decimal total
    }
    DETALLE_ENTRADA {
        int id PK
        int entrada_id FK
        int producto_id FK
        int cantidad
        decimal costo_unitario
    }
    MOVIMIENTOS_INVENTARIO {
        int id PK
        int producto_id FK
        int usuario_id FK
        enum tipo
        int cantidad
        varchar referencia
    }
```

## 🔐 Buenas prácticas aplicadas

- Consultas preparadas con **PDO** (evita inyección SQL)
- `htmlspecialchars` en toda salida (evita XSS)
- Token **CSRF** en todos los formularios POST
- `password_hash` / `password_verify` y `session_regenerate_id`
- Transacciones para ventas, entradas y anulaciones; el precio se toma de la BD, nunca del formulario
- El stock solo cambia por movimientos (entrada/venta/anulación) → el kardex siempre cuadra

## 🛠️ Problemas comunes

| Síntoma | Solución |
|---|---|
| Apache no inicia (puerto 80 ocupado) | Cambia `Listen 80` por `Listen 8080` en `httpd.conf` y entra a `http://localhost:8080/...` |
| MySQL no inicia (puerto 3306) | Detén el servicio *MySQL80* en `services.msc` o cambia el puerto en `my.ini` y en `config/database.php` |
| `SQLSTATE[HY000] [1049] Unknown database` | No se importó `database/inventario_ventas.sql` |
| Tildes raras (`Ã³`) | Guarda los archivos en UTF-8 y vuelve a importar el script (incluye `SET NAMES utf8mb4`) |
| `headers already sent` | Hay espacios o BOM antes de `<?php`; guarda como "UTF-8" (sin BOM) en VS Code |
