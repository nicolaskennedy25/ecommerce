# 🛍 Mini E-Commerce — Guía de instalación

## Instalación rápida

1. Copia la carpeta `ecommerce/` dentro de `htdocs/` (XAMPP) o `www/` (Laragon/WAMP)
2. Importa `sql/schema.sql` en phpMyAdmin o con MySQL Workbench
3. Ajusta credenciales en `config/database.php` si tu MySQL tiene contraseña
4. Abre `http://localhost/ecommerce/`

---

## 📁 Carpeta de imágenes: `img/`

Pon todas las fotos de tus productos en la carpeta **`img/`**.

### Imágenes de los productos iniciales

| Archivo que debes poner     | Producto                  |
|-----------------------------|---------------------------|
| `img/auriculares.jpg`       | Auriculares Bluetooth     |
| `img/teclado.jpg`           | Teclado Mecánico          |
| `img/mouse.jpg`             | Mouse Inalámbrico         |
| `img/monitor.jpg`           | Monitor 24" Full HD       |
| `img/polo.jpg`              | Camiseta Polo             |
| `img/sudadera.jpg`          | Sudadera con Capucha      |
| `img/lampara.jpg`           | Lámpara LED Escritorio    |
| `img/cafetera.jpg`          | Cafetera de Cápsulas      |

> **Formatos aceptados:** JPG, PNG, WebP, GIF  
> **Tamaño recomendado:** 800×600 px mínimo  
> **Peso máximo:** 3 MB por imagen  
> Si no pones imagen, se mostrará `img/placeholder.jpg` automáticamente.

---

## ➕ Agregar / editar / borrar productos

Abre el **Panel de Administración**: `http://localhost/ecommerce/admin.html`

Desde ahí puedes:
- **Crear** un producto nuevo (sube la imagen directo desde el formulario)
- **Editar** nombre, precio, stock, categoría y estado (activo/inactivo)
- **Eliminar** un producto (también borra su imagen del servidor)

### ¿Qué nombre tendrá la imagen cuando la subes desde admin?

El sistema genera el nombre automáticamente a partir del nombre del producto:
- Convierte a minúsculas
- Reemplaza espacios y caracteres especiales con `_`

**Ejemplos:**
| Nombre del producto         | Archivo generado            |
|-----------------------------|-----------------------------|
| Auriculares Bluetooth       | `img/auriculares_bluetooth.jpg` |
| Teclado Mecánico            | `img/teclado_mecanico.jpg`  |
| Camiseta Polo               | `img/camiseta_polo.jpg`     |

El panel te muestra el nombre exacto antes de guardar.

---

## 🗂 Estructura del proyecto

```
ecommerce/
├── index.html          ← Catálogo de productos
├── cart.html           ← Carrito + checkout
├── admin.html          ← Panel de administración ← NUEVO
├── img/                ← TUS IMÁGENES VAN AQUÍ ← NUEVO
│   ├── placeholder.jpg
│   ├── auriculares.jpg
│   └── ... (resto de imágenes)
├── assets/
│   ├── app.js
│   └── styles.css
├── api/
│   ├── productos.php
│   ├── checkout.php
│   └── admin.php       ← API del panel admin ← NUEVO
├── config/
│   └── database.php
├── src/
│   ├── Models/Producto.php
│   ├── Repositories/ProductoRepository.php
│   ├── Services/CheckoutService.php
│   └── Payment/
│       ├── PaymentStrategy.php
│       ├── CreditCardPayment.php
│       └── BankTransferPayment.php
└── sql/
    └── schema.sql
```

---

## 🔐 Seguridad

- Todas las consultas usan **PDO con Prepared Statements** (sin SQL Injection)
- El tipo MIME de las imágenes se verifica en el servidor (no solo la extensión)
- Los outputs en HTML usan `htmlspecialchars()` y `esc()` (sin XSS)
- Las transacciones MySQL garantizan atomicidad en el checkout
