# 🏫 INSTITUTO DE EDUCACIÓN SUPERIOR TECNOLÓGICO PÚBLICO SANTA LUCÍA

##  **PROYECTO: OUTFIT CONTROL**

### **SISTEMA WEB DE VENTAS DE ROPA OUTFIT CONTROL**

## 📚 DATOS ACADÉMICOS

**Estudiante:** Jaime Javier Beltran Halanoca

**Docente:** Rene Choqquetinco Mamani

**Semestre:** IV – Único

**Año:** 2026

# OUTFIT CONTROL — Sistema Web de Ventas de prenda

Aplicación web desarrollada en **PHP**, **MySQL (PDO)**, **JavaScript** y **Bootstrap 5** para gestionar el catálogo de prendas y calzado, el control de inventario por tallas y colores, los usuarios por rol y el punto de venta (carrito de compras, cálculo automático de IGV y registro de pagos en efectivo, tarjeta, Plin y Yape).

---

## 1. Características Principales

* **Control de Acceso y Roles:**
  * **Administrador (`admin`):** Acceso total al punto de venta, gestión de categorías, prendas con fotografía, administración de variantes (talla, color y stock), historial de comprobantes y configuración de datos de cobro Yape.
  * **Vendedor (`vendedor`):** Acceso al punto de venta (caja), historial de ventas y edición de su propio perfil.
  * **Cliente registrado (`cliente`):** Registro autónomo desde `registro.php`, compras en tienda y edición de perfil.
  * **Cliente invitado:** Acceso directo al catálogo y carrito sin necesidad de crear una cuenta (`id_usuario = 0`).
* **Catálogo e Inventario por Variantes:**
  * Cada prenda o calzado (`productos`) gestiona su inventario real mediante combinaciones específicas de talla y color en `variantes_producto`.
  * Filtrado instantáneo por nombre, código SKU, género o categoría con indicador de tiempo de respuesta.
* **Punto de Venta (Caja y Carrito):**
  * Carrito interactivo con control de cantidades limitado al stock disponible en tiempo real.
  * Desglose tributario automático: **Subtotal**, **IGV (18%)** y **Total a pagar**.
  * Soporte para **Efectivo** (con cálculo automático de vuelto), **Yape** (validación de número celular peruano de 9 dígitos que inicia con `9`, datos del titular y código QR), **Plin** y **Tarjeta**.
  * Registro transaccional (`BEGIN TRANSACTION` / `COMMIT` / `ROLLBACK`) que inserta la cabecera de venta, el detalle por ítem y descuenta el stock de cada variante de forma atómica.
* **Historial de Ventas:**
  * Consulta de comprobantes con filtros por número de venta y rango de fechas (`desde` / `hasta`), con visualización del detalle completo de prendas vendidas.

---

## 2. Estructura del Proyecto

```text
outfit_control/
├── config/
│   └── Conexion.php             # Conexión singleton PDO a MySQL (utf8mb4)
├── controllers/
│   └── VentaController.php      # Endpoints JSON para búsqueda de catálogo y registro de ventas
├── models/
│   ├── Categoria.php            # Listado y creación de categorías
│   ├── DetalleVenta.php         # Cálculo de líneas y consulta/registro de detalles de venta
│   ├── Producto.php             # CRUD de prendas, búsqueda con variantes e inventario total
│   ├── Usuario.php              # Autenticación, registro y actualización de credenciales
│   ├── Variante.php             # Gestión de tallas, colores, stock y descuento por venta
│   └── Venta.php                # Cálculo de totales/IGV, creación de ventas e historial
├── uploads/                     # Almacenamiento de fotografías de prendas y QR de Yape
├── historial.php                # Consulta y detalle de comprobantes emitidos
├── index.php                    # Inicio de sesión y acceso como invitado
├── logout.php                   # Cierre de sesión
├── outfit_control_3.sql         # Script SQL con estructura de tablas y datos iniciales
├── perfil.php                   # Edición de cuenta/contraseña y configuración de Yape (admin)
├── productos.php                # Panel de administración de prendas, variantes y categorías
├── registro.php                 # Formulario de registro para nuevos clientes
└── ventas.php                   # Interfaz principal de catálogo, carrito y caja
```

---

## 3. Estructura de la Base de Datos (`outfit_control`)

El sistema utiliza **MySQL / MariaDB** con motor **InnoDB** y codificación `utf8mb4_unicode_ci`, compuesto por **7 tablas**:

1. **`categorias`**: Familias o líneas de productos (`id`, `nombre`, `descripcion`).
2. **`usuarios`**: Cuentas del sistema (`id`, `nombre`, `correo`, `contrasena`, `rol`).
3. **`config_pagos`**: Configuración del número celular, titular y código QR de Yape (`id`, `numero_yape`, `titular_yape`, `qr_yape`).
4. **`productos`**: Catálogo base (`id`, `nombre`, `descripcion`, `id_categoria`, `precio`, `genero`, `codigo`, `imagen`).
5. **`variantes_producto`**: Inventario desglosado (`id`, `id_producto`, `talla`, `color`, `stock`) con `ON DELETE CASCADE` hacia `productos`.
6. **`ventas`**: Cabecera de cada transacción (`id`, `fecha`, `id_usuario`, `subtotal`, `igv`, `total`, `metodo_pago`, `numero_yape`).
7. **`detalle_ventas`**: Líneas vendidas por comprobante (`id`, `id_venta`, `id_variante`, `cantidad`, `precio_unitario`, `subtotal_linea`) con `ON DELETE CASCADE` hacia `ventas`.

---

## 4. Requisitos e Instalación

### Requisitos Previos
* Servidor local con **PHP 7.4 o superior** (extensión `pdo_mysql` habilitada).
* **MySQL 5.7+** o **MariaDB 10.4+** (ej. XAMPP, Laragon, WAMP).
* Navegador web moderno (requiere conexión a internet para cargar Bootstrap 5 vía CDN).

### Pasos de Instalación
1. **Copiar el proyecto** en la carpeta pública de tu servidor web (por ejemplo, `htdocs/outfit_control` en XAMPP o `www/outfit_control` en Laragon).
2. **Importar la base de datos:**
   * Abre **phpMyAdmin** o tu cliente SQL preferido.
   * Ejecuta el script `outfit_control_3.sql` para crear la base de datos `outfit_control`, sus tablas y los registros iniciales.
3. **Verificar la conexión:**
   * Revisa `config/Conexion.php` si tus credenciales locales de MySQL difieren de las predeterminadas:
     * **Host:** `localhost`
     * **Base de datos:** `outfit_control`
     * **Usuario:** `root`
     * **Contraseña:** `""` (vacía)
4. **Permisos de escritura:**
   * Asegúrate de que el directorio `uploads/` tenga permisos de creación/escritura para guardar fotos de prendas y códigos QR.
5. **Ejecutar en el navegador:**
   * Accede a `http://localhost/outfit_control/index.php`.

---

## 5. Credenciales de Acceso Iniciales

Según los datos precargados en `outfit_control_3.sql`:

| Rol | Correo Electrónico | Contraseña |
| :--- | :--- | :--- |
| **Administrador** | `admin@outfit.com` | `1234` |
| **Vendedor** | `vendedor@outfit.com` | `1234` |

*(También es posible crear nuevas cuentas de tipo `cliente` desde `registro.php` o ingresar directamente como invitado desde la pantalla de inicio de sesión).*
