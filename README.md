# Tinta Libre · Proyecto final Programación 3

Plataforma donde cualquier usuario publica sus libros por capítulos, los demás los leen gratis, los califican con estrellas (1 a 5) y comentan. Los libros mejor calificados pasan a la Tienda y se venden en físico: 80% para el autor y 20% para la plataforma.

**Integrantes:** Donovan Galarraga Proaño y Adrián Barahona

## Documentación
- [Análisis y diseño completo (PDF)](docs/Tinta_Libre_Analisis_y_Diseno.pdf): requerimientos, 35 reglas del negocio, diagramas, guion, pruebas y validaciones
- [División de tareas](docs/Tareas_Tinta_Libre.png)
- Diagramas en [docs/diagramas](docs/diagramas): entidad-relación, casos de uso, clases y actividades (censura). Los `.mmd` son el código Mermaid de cada uno.
- [Cómo está armado el código base](docs/CODIGO_BASE.md)
- [Propuesta aprobada](docs/Propuesta_Tinta_Libre.docx)

## Estructura
```
index.html        Portada, login y registro          (Donovan)
leer.html         Leer, calificar y comentar         (Donovan)
libros.html       Crear libro                        (Adrián)
escribir.html     Subir capítulos                    (Adrián)
tienda.html       Tienda, compra y descuento viernes (Adrián)
admin.html        Panel: comentarios y palabras (Donovan) · configuración y pagos (Adrián)
css/estilos.css   Diseño                             (Donovan)
js/datos.js       "Base de datos": leer y guardar .txt (los dos, con acuerdo)
js/lector.js      Funciones con prefijo lec           (Donovan)
js/tienda.js      Funciones con prefijo tie           (Adrián)
kotlin/Main.kt    Reportes por consola                (Adrián)
datos/*.txt       Una tabla por archivo
```
Las páginas `leer.html`, `libros.html`, `escribir.html`, `tienda.html` y los archivos `lector.js` y `tienda.js` se crean al empezar cada tarea. Hoy todo el lector está en `index.html` como punto de partida.

## Reglas para trabajar en pareja
1. Cada uno trabaja en su rama (`Donovan`, `Adrian`) y une a `main` al terminar cada tarea.
2. Nadie edita un archivo del otro sin avisar. `datos.js` y los `.txt` solo con acuerdo.
3. Sin variables globales en las páginas. Prefijos: `lec` (Donovan), `tie` (Adrián), `adm` (panel). Ids de HTML con prefijo de página.
4. Nombres en español y camelCase.
5. Si falta tiempo se recorta el diseño, nunca las reglas del profesor.

## Cómo probar
Abrir `index.html` en Chrome o Edge de escritorio, presionar **Abrir archivos** y elegir todos los `.txt` de `datos/`.
