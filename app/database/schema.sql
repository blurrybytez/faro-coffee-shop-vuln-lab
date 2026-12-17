SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS imports;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(60) NOT NULL,
  slug VARCHAR(60) NOT NULL,
  descripcion VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sku VARCHAR(20) NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  slug VARCHAR(120) NOT NULL,
  categoria_id INT UNSIGNED NOT NULL,
  precio DECIMAL(10,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  descripcion_corta VARCHAR(160) NOT NULL,
  descripcion_larga TEXT NOT NULL,
  imagen VARCHAR(255) NOT NULL DEFAULT '/assets/img/products/default.svg',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  destacado TINYINT(1) NOT NULL DEFAULT 0,
  creado_en DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_products_sku (sku),
  UNIQUE KEY uq_products_slug (slug),
  KEY idx_products_categoria (categoria_id),
  KEY idx_products_activo (activo),
  CONSTRAINT fk_products_categoria FOREIGN KEY (categoria_id) REFERENCES categories (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(80) NOT NULL,
  correo VARCHAR(190) NOT NULL,
  contrasena_hash VARCHAR(255) NOT NULL,
  rol VARCHAR(20) NOT NULL DEFAULT 'cliente',
  creado_en DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_correo (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  numero VARCHAR(20) NOT NULL,
  cliente_id INT UNSIGNED NOT NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
  metodo_pago VARCHAR(30) NOT NULL DEFAULT 'contra_entrega',
  nombre_entrega VARCHAR(80) NOT NULL,
  telefono VARCHAR(30) NOT NULL,
  direccion VARCHAR(150) NOT NULL,
  ciudad VARCHAR(60) NOT NULL,
  referencia VARCHAR(120) NOT NULL DEFAULT '',
  subtotal DECIMAL(10,2) NOT NULL,
  envio DECIMAL(10,2) NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  creado_en DATETIME NOT NULL,
  actualizado_en DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_orders_numero (numero),
  KEY idx_orders_cliente (cliente_id),
  KEY idx_orders_estado (estado),
  KEY idx_orders_creado (creado_en),
  CONSTRAINT fk_orders_cliente FOREIGN KEY (cliente_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pedido_id INT UNSIGNED NOT NULL,
  producto_id INT UNSIGNED NULL,
  sku VARCHAR(20) NOT NULL,
  nombre_producto VARCHAR(80) NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  cantidad INT NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_items_pedido (pedido_id),
  KEY idx_items_producto (producto_id),
  CONSTRAINT fk_items_pedido FOREIGN KEY (pedido_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_items_producto FOREIGN KEY (producto_id) REFERENCES products (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE imports (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  administrador_id INT UNSIGNED NOT NULL,
  archivo VARCHAR(190) NOT NULL,
  filas INT NOT NULL DEFAULT 0,
  productos_creados INT NOT NULL DEFAULT 0,
  estado VARCHAR(20) NOT NULL,
  errores LONGTEXT NULL,
  creado_en DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_imports_admin (administrador_id),
  CONSTRAINT fk_imports_admin FOREIGN KEY (administrador_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
