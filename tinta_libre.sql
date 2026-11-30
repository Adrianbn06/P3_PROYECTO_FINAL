CREATE DATABASE IF NOT EXISTS tinta_libre
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE tinta_libre;

-- 1. USUARIOS
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    correo VARCHAR(150) NOT NULL UNIQUE,
    clave VARCHAR(100) NOT NULL,
    rol VARCHAR(20) NOT NULL DEFAULT 'usuario',
    estado VARCHAR(20) NOT NULL DEFAULT 'activo'
) ENGINE=InnoDB;

-- 2. LIBROS
CREATE TABLE IF NOT EXISTS libros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    idAutor INT NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    genero VARCHAR(100) NOT NULL,
    precio DECIMAL(10, 2) NOT NULL,
    enTienda VARCHAR(5) NOT NULL DEFAULT 'no',
    FOREIGN KEY (idAutor) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- 3. CAPITULOS (composición: si se borra el libro, se borran sus capítulos)
CREATE TABLE IF NOT EXISTS capitulos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    idLibro INT NOT NULL,
    numero INT NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    texto TEXT NOT NULL,
    UNIQUE KEY uk_libro_numero (idLibro, numero),
    FOREIGN KEY (idLibro) REFERENCES libros(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. CALIFICACIONES (llave compuesta: 1 calificación por usuario por libro)
CREATE TABLE IF NOT EXISTS calificaciones (
    idLibro INT NOT NULL,
    idUsuario INT NOT NULL,
    estrellas INT NOT NULL,
    PRIMARY KEY (idLibro, idUsuario),
    FOREIGN KEY (idLibro) REFERENCES libros(id) ON DELETE CASCADE,
    FOREIGN KEY (idUsuario) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- 5. COMENTARIOS
CREATE TABLE IF NOT EXISTS comentarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    idLibro INT NOT NULL,
    idUsuario INT NOT NULL,
    fecha DATE NOT NULL,
    texto VARCHAR(500) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'aprobado',
    descensurado VARCHAR(5) NOT NULL DEFAULT 'no',
    FOREIGN KEY (idLibro) REFERENCES libros(id) ON DELETE CASCADE,
    FOREIGN KEY (idUsuario) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- 6. PALABRAS PROHIBIDAS
CREATE TABLE IF NOT EXISTS palabras (
    palabra VARCHAR(100) PRIMARY KEY
) ENGINE=InnoDB;

-- 7. VENTAS
CREATE TABLE IF NOT EXISTS ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    idLibro INT NOT NULL,
    idComprador INT NOT NULL,
    fecha DATE NOT NULL,
    precioPagado DECIMAL(10, 2) NOT NULL,
    parteAutor DECIMAL(10, 2) NOT NULL,
    partePlataforma DECIMAL(10, 2) NOT NULL,
    pagada VARCHAR(5) NOT NULL DEFAULT 'no',
    direccion VARCHAR(255) NOT NULL,
    FOREIGN KEY (idLibro) REFERENCES libros(id),
    FOREIGN KEY (idComprador) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- 8. CONFIGURACION
CREATE TABLE IF NOT EXISTS config (
    clave VARCHAR(50) PRIMARY KEY,
    valor VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

-- 9. PAGOS (historial semanal)
CREATE TABLE IF NOT EXISTS pagos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    destino VARCHAR(50) NOT NULL,
    monto DECIMAL(10, 2) NOT NULL
) ENGINE=InnoDB;

-- ================= DATOS DE EJEMPLO =================
INSERT INTO usuarios (id, nombre, correo, clave, rol, estado) VALUES
(1, 'Administrador', 'admin@tintalibre.com', 'admin123', 'admin', 'activo'),
(2, 'Donovan', 'donovan@correo.com', '1234', 'usuario', 'activo'),
(3, 'Adrian', 'adrian@correo.com', '1234', 'usuario', 'activo');

INSERT INTO libros (id, idAutor, titulo, genero, precio, enTienda) VALUES
(1, 2, 'El faro del sur', 'Misterio', 8.00, 'no'),
(2, 2, 'Cartas al viento', 'Romance', 6.50, 'si');

INSERT INTO capitulos (id, idLibro, numero, titulo, texto) VALUES
(1, 1, 1, 'La llegada', 'Texto del capítulo uno.'),
(2, 1, 2, 'La tormenta', 'Texto del capítulo dos.');

INSERT INTO calificaciones (idLibro, idUsuario, estrellas) VALUES
(1, 3, 5),
(2, 3, 4);

INSERT INTO comentarios (id, idLibro, idUsuario, fecha, texto, estado, descensurado) VALUES
(1, 1, 3, '2026-11-27', 'Me encantó el final', 'aprobado', 'no');

INSERT INTO palabras (palabra) VALUES
('tonto'),
('idiota');

INSERT INTO ventas (id, idLibro, idComprador, fecha, precioPagado, parteAutor, partePlataforma, pagada, direccion) VALUES
(1, 2, 3, '2026-11-26', 6.50, 5.20, 1.30, 'no', 'Av. Amazonas y Colón, Quito');

INSERT INTO config (clave, valor) VALUES
('minVentasViernes', '5'),
('descuentoViernes', '40'),
('porcentajeAutor', '80'),
('minCalificacionesTienda', '10'),
('promedioMinimoTienda', '4'),
('diaSimulado', '-1');