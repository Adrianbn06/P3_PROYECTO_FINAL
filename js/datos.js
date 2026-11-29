// =====================================================================
// TINTA LIBRE - datos.js
// Hace de "conexión a la base de datos": lee y guarda los archivos .txt
// de la carpeta datos/ (separados por comas), igual que en clase
// (showOpenFilePicker, getFile, createWritable).
// También tiene los "modelos" (qué columnas tiene cada archivo) y las
// reglas del profesor como funciones pequeñas.
// =====================================================================

// ---------------------------------------------------------------------
// 1. ESQUEMA (las "tablas"). El orden de las columnas es el del archivo.
// ---------------------------------------------------------------------
const ESQUEMA = {
    "usuarios.txt":       ["id", "nombre", "correo", "clave", "rol", "estado"],          // rol: usuario|admin ; estado: activo|censurado
    "libros.txt":         ["id", "idAutor", "titulo", "genero", "precio", "enTienda"],   // enTienda: si|no
    "capitulos.txt":      ["id", "idLibro", "numero", "titulo", "texto"],
    "calificaciones.txt": ["idLibro", "idUsuario", "estrellas"],                         // estrellas 1 a 5
    "comentarios.txt":    ["id", "idLibro", "idUsuario", "fecha", "texto", "estado", "descensurado"], // estado: revision|aprobado|censurado
    "palabras.txt":       ["palabra"],                                                    // matriz de palabras prohibidas (se edita desde admin)
    "ventas.txt":         ["id", "idLibro", "idComprador", "fecha", "precioPagado", "parteAutor", "partePlataforma", "pagada", "direccion"], // pagada: si|no
    "config.txt":         ["clave", "valor"],
    "pagos.txt":          ["fecha", "destino", "monto"]                                  // destino: id del autor o "plataforma"
};

// Aquí se guardan los archivos abiertos y sus datos mientras la página esté abierta.
const archivos = {};   // nombre -> handle del archivo
const tablas = {};     // nombre -> arreglo de filas (cada fila es un objeto)

// ---------------------------------------------------------------------
// 2. "CONEXIÓN": abrir y guardar archivos
// ---------------------------------------------------------------------

// Convierte el texto de un archivo en una lista de objetos según el esquema.
function convertirTexto(nombre, texto) {
    const columnas = ESQUEMA[nombre];
    const filas = [];
    const lineas = texto.split(/\r?\n/);
    for (let i = 0; i < lineas.length; i++) {
        if (lineas[i].trim() === "") continue;
        const datos = lineas[i].split(",");
        if (datos.length !== columnas.length) {
            throw new Error("Revisa la línea " + (i + 1) + " de " + nombre + ": debe tener " + columnas.length + " datos.");
        }
        const fila = {};
        for (let j = 0; j < columnas.length; j++) {
            fila[columnas[j]] = datos[j].trim();
        }
        filas.push(fila);
    }
    return filas;
}

// Convierte la lista de objetos otra vez en texto separado por comas.
function convertirFilas(nombre, filas) {
    const columnas = ESQUEMA[nombre];
    let texto = "";
    for (const fila of filas) {
        const datos = [];
        for (const c of columnas) datos.push(fila[c]);
        texto += datos.join(",") + "\r\n";
    }
    return texto;
}

// El usuario elige TODOS los .txt de la carpeta datos/ de una sola vez.
async function abrirArchivos() {
    const seleccion = await window.showOpenFilePicker({
        multiple: true,
        types: [{ description: "Datos de Tinta Libre", accept: { "text/plain": [".txt"] } }]
    });
    for (const elegido of seleccion) {
        if (ESQUEMA[elegido.name] === undefined) continue; // ignora archivos que no son de la app
        const fichero = await elegido.getFile();
        archivos[elegido.name] = elegido;
        tablas[elegido.name] = convertirTexto(elegido.name, await fichero.text());
    }
    // TODO: avisar si falta algún archivo del ESQUEMA.
    return Object.keys(tablas).length;
}

// Guarda en disco la tabla completa (reescribe el archivo).
async function guardarTabla(nombre) {
    if (archivos[nombre] === undefined) throw new Error("Primero abre " + nombre);
    const escritor = await archivos[nombre].createWritable();
    await escritor.write(convertirFilas(nombre, tablas[nombre]));
    await escritor.close();
}

// Siguiente id disponible de una tabla.
function siguienteId(nombre) {
    let mayor = 0;
    for (const f of tablas[nombre]) if (Number(f.id) > mayor) mayor = Number(f.id);
    return String(mayor + 1);
}

// Lee un valor de config.txt (por ejemplo "minVentasViernes").
function leerConfig(clave) {
    for (const f of tablas["config.txt"]) if (f.clave === clave) return Number(f.valor);
    return 0;
}

// Quita comas para que no se rompa el archivo.
function limpiar(texto) {
    return texto.replaceAll(",", " ").trim();
}

// ---------------------------------------------------------------------
// 3. DÍA DE LA SEMANA (0 = domingo ... 5 = viernes, 6 = sábado)
//    diaSimulado en config.txt permite probar sin esperar al viernes/domingo.
// ---------------------------------------------------------------------
function diaActual() {
    const simulado = leerConfig("diaSimulado");
    if (simulado >= 0 && simulado <= 6) return simulado;
    return new Date().getDay();
}

// ---------------------------------------------------------------------
// 4. CALIFICACIONES (estrellas 1-5)
// ---------------------------------------------------------------------
function promedioEstrellas(idLibro) {
    let suma = 0, cantidad = 0;
    for (const c of tablas["calificaciones.txt"]) {
        if (c.idLibro === idLibro) { suma += Number(c.estrellas); cantidad++; }
    }
    return { promedio: cantidad === 0 ? 0 : suma / cantidad, cantidad: cantidad };
}
// TODO: función que pase el libro a la Tienda (enTienda = "si") cuando
// cantidad >= minCalificacionesTienda y promedio >= promedioMinimoTienda.

// ---------------------------------------------------------------------
// 5. REGLA DEL VIERNES: 40% de descuento si el libro no llegó al mínimo de ventas
// ---------------------------------------------------------------------
function ventasPendientesDeLibro(idLibro) {
    let total = 0;
    for (const v of tablas["ventas.txt"]) if (v.idLibro === idLibro && v.pagada === "no") total++;
    return total;
}

function precioActual(libro) {
    let precio = Number(libro.precio);
    if (diaActual() === 5 && ventasPendientesDeLibro(libro.id) < leerConfig("minVentasViernes")) {
        precio = precio * (100 - leerConfig("descuentoViernes")) / 100;
    }
    return precio;
}

// Reparto 80/20 sobre el precio que realmente se pagó (rebajado o no).
function repartir(precioPagado) {
    const autor = precioPagado * leerConfig("porcentajeAutor") / 100;
    return { autor: autor, plataforma: precioPagado - autor };
}

// ---------------------------------------------------------------------
// 6. REGLA DEL DOMINGO: reporte de ventas y envío simulado del dinero
// ---------------------------------------------------------------------
function reporteVentas() {
    const porAutor = {};     // idAutor -> monto
    let plataforma = 0;
    for (const v of tablas["ventas.txt"]) {
        if (v.pagada !== "no") continue;
        const libro = tablas["libros.txt"].find(l => l.id === v.idLibro);
        if (!libro) continue;
        porAutor[libro.idAutor] = (porAutor[libro.idAutor] || 0) + Number(v.parteAutor);
        plataforma += Number(v.partePlataforma);
    }
    return { porAutor: porAutor, plataforma: plataforma };
}
// El envío del dinero y el reinicio a 0 están en admin.html (enviarPagos).

// ---------------------------------------------------------------------
// 7. CENSURA DE COMENTARIOS
// ---------------------------------------------------------------------
function contienePalabraProhibida(texto) {
    const minusculas = texto.toLowerCase();
    for (const p of tablas["palabras.txt"]) {
        if (p.palabra !== "" && minusculas.includes(p.palabra.toLowerCase())) return true;
    }
    return false;
}

function contarCensurados(idUsuario) {
    let total = 0;
    for (const c of tablas["comentarios.txt"]) if (c.idUsuario === idUsuario && c.estado === "censurado") total++;
    return total;
}

// Estado con el que nace un comentario nuevo.
function estadoInicial(texto, idUsuario) {
    const usuario = tablas["usuarios.txt"].find(u => u.id === idUsuario);
    if (usuario && usuario.estado === "censurado") return "censurado"; // regla de los 3 censurados
    if (contienePalabraProhibida(texto)) return "censurado";
    return "revision"; // TODO: decidir si pasa directo a "aprobado"
}

// Si el usuario llegó a 3 comentarios censurados, se marca como censurado.
// Todo lo que publique (y lo anterior) se mostrará censurado.
function revisarUsuario(idUsuario) {
    const usuario = tablas["usuarios.txt"].find(u => u.id === idUsuario);
    if (usuario && contarCensurados(idUsuario) >= 3) usuario.estado = "censurado";
}

// ¿Se debe ver blureado este comentario?
function seVeCensurado(comentario) {
    const usuario = tablas["usuarios.txt"].find(u => u.id === comentario.idUsuario);
    return comentario.estado === "censurado" || (usuario && usuario.estado === "censurado");
}
