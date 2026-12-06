# Tinta Libre · Proyecto final Programación 3

Plataforma donde cualquier usuario publica sus libros por capítulos, los demás los leen gratis, los califican con estrellas (1 a 5) y comentan. Los libros mejor calificados pasan a la Tienda y se venden en físico: 80% para el autor y 20% para la plataforma.

**Integrantes:** Donovan Galarraga Proaño y Adrián Barahona

**Tecnologías:** HTML, CSS, PHP 8 y MySQL (XAMPP), con PDO.

## Documentación
- [Propuesta aprobada](docs/Propuesta_Tinta_Libre.docx)
- [División de tareas](docs/Tareas_Tinta_Libre.png)
- Diagramas en [docs/diagramas](docs/diagramas): entidad-relación (9 tablas), clases, casos de uso y actividades (censura, capítulos, tienda y pagos). Los `.mmd` son el código Mermaid de cada uno.
- 40 reglas del negocio (en el documento de análisis y diseño).

## Estructura
```
index.html           Portada con botones Ingresar y Registrar          (Donovan)
registro.php         Crear cuenta                                       (Donovan)
leer.php             Login, salir, menú y tabla de obras                (Donovan)
libro.php            Leer capítulos, calificar y comentar (censura)    (Donovan)
mis_comentarios.php  Historial de mis comentarios y su estado           (Donovan)
moderacion.php       Admin: palabras prohibidas, censurar/des-censurar,
                     reporte e historial de usuarios                    (Donovan)
libros.php           Mis libros: crear, editar, eliminar, pasar a Tienda (Adrián)
escribir.php         Crear, editar y eliminar capítulos                 (Adrián)
tienda.php           Tienda, compra con dirección y descuento viernes   (Adrián)
admin.php            Admin: configuración, reporte de ventas y pagos   (Adrián)
conexion.php         Función conectar() con PDO                         (Adrián)
css/estilos.css      Diseño de todas las páginas                        (Donovan)
tinta_libre.sql      Base de datos: tablas y datos de ejemplo           (los dos)
```

## Base de datos
Tablas: `usuarios`, `libros`, `capitulos`, `calificaciones`, `comentarios`, `palabras`, `ventas`, `config` y `pagos`.

- Comentario sin palabra prohibida queda `aprobado`; con palabra prohibida queda `en revision`.
- Con 3 comentarios en revisión o censurados (en total) la cuenta pasa a `censurado`: sus comentarios se censuran y sus libros se ven oscuros.
- Un libro pasa a la Tienda con el mínimo de votos y el promedio que pone el admin en `config` (10 votos y promedio 4 por defecto).
- Viernes: 40% de descuento a los libros que no llegaron al mínimo de ventas. Domingo: el admin envía los pagos (80% autor, 20% plataforma).

## Reglas para trabajar en pareja
1. Cada uno trabaja en su rama (`Donovan`, `Adrian`) y une a `main` al terminar cada tarea.
2. Nadie edita un archivo del otro sin avisar.
3. Nombres en español y camelCase.
4. Consultas siempre con `prepare` y `execute` usando `?`.
5. Si falta tiempo se recorta el diseño, nunca las reglas del profesor.

## Cómo probar
1. Instalar XAMPP y encender **Apache** y **MySQL** (puerto 3306).
2. Copiar el proyecto en `C:\xampp\htdocs\p3\tinta_libre`.
3. Abrir phpMyAdmin (http://localhost/phpmyadmin), pestaña **SQL**, pegar todo `tinta_libre.sql` y presionar **Continuar**.
4. Abrir http://localhost/p3/tinta_libre/ (no usar Live Server, PHP no funciona ahí).

Cuentas de prueba:

| Rol | Correo | Clave |
|---|---|---|
| Admin | admin@tintalibre.com | admin123 |
| Usuario | donovan@correo.com | 1234 |
| Usuario | adrian@correo.com | 1234 |
