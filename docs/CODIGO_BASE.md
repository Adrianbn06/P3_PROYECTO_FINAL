# Tinta Libre: base del código

Proyecto de Programación 3 (Donovan y Adrián). Solo usa lo visto en clase: HTML, CSS, JavaScript y archivos `.txt` separados por comas (sin servidor ni base de datos real). Kotlin por consola para reportes.

## Cómo probar
1. Abrir `index.html` en Chrome o Edge (escritorio).
2. Presionar **Abrir archivos** y seleccionar todos los `.txt` de `datos/` (Ctrl+A).
3. Usuario de prueba: `donovan@correo.com` / `1234`. Admin: `admin@tintalibre.com` / `admin123`.
4. El panel está en `admin.html` (también se abren los mismos `.txt`).

## Estructura
```
codigo/
├── index.html      Lector: login/registro, catálogo, detalle del libro, estrellas, compra, comentarios
├── admin.html      Panel admin: configuración, reporte del domingo, palabras, moderación, reporte de usuarios
├── css/estilos.css Estilos básicos (incluye .censurado con blur)
├── js/datos.js     "Conexión": leer/guardar .txt, esquema de tablas y reglas del profesor
├── kotlin/Main.kt  Reportes por consola (ventas 80/20, usuarios censurados)
└── datos/          La "base de datos" (un .txt por tabla)
```

## "Base de datos" (datos/)
| Archivo | Columnas |
|---|---|
| usuarios.txt | id, nombre, correo, clave, rol (usuario/admin), estado (activo/censurado) |
| libros.txt | id, idAutor, titulo, genero, precio, enTienda (si/no) |
| capitulos.txt | id, idLibro, numero, titulo, texto |
| calificaciones.txt | idLibro, idUsuario, estrellas (1-5) |
| comentarios.txt | id, idLibro, idUsuario, fecha, texto, estado (revision/aprobado/censurado), descensurado (si/no) |
| palabras.txt | palabra (una por línea, se edita desde admin) |
| ventas.txt | id, idLibro, idComprador, fecha, precioPagado, parteAutor, partePlataforma, pagada (si/no), direccion |
| config.txt | clave, valor (minVentasViernes, descuentoViernes, porcentajeAutor, minCalificacionesTienda, promedioMinimoTienda, diaSimulado) |
| pagos.txt | fecha, destino (id autor o "plataforma"), monto |

## Dónde está cada regla del profesor
1. **Domingo, reporte y envío 80/20**: `reporteVentas()` en `js/datos.js` y `enviarPagos()` en `admin.html`. Al pagar, las ventas quedan `pagada=si`, así el lunes los acumulados están en 0.
2. **Viernes, 40% de descuento**: `precioActual()` en `js/datos.js`; el mínimo se cambia desde admin (`config.txt`). `repartir()` aplica 80/20 al precio rebajado.
3. **Palabras censuradas**: `palabras.txt`, gestionado desde admin. `estadoInicial()` censura el comentario al publicarlo. Se ve borroso con la clase `.censurado`. El admin puede des-censurar, y el autor ve una leyenda.
4. **Reporte de usuarios + historial**: secciones 5 de `admin.html`.
5. **3 censurados**: `revisarUsuario()` marca al usuario como `censurado`, y `seVeCensurado()` oculta todo lo suyo.

El día se toma con `new Date().getDay()`, pero `diaSimulado` en config permite probar viernes o domingo cualquier día.

## Pendiente
Buscar `TODO` en los archivos. Lo principal: subir capítulos, pasar libros a la tienda por estrellas, evitar doble calificación, login obligatorio en admin.
