// =====================================================================
// TINTA LIBRE - datos.js
// Hace de "conexión a la base de datos". Por ahora los datos viven en
// memoria (arreglos de ejemplo) y se pierden al recargar la página.
// Cuando el profesor enseñe la base de datos, SOLO se cambian conectar()
// y guardarTabla() de este archivo; el resto de páginas no se toca.
// También tiene los "modelos" (columnas de cada tabla) y las reglas
// del profesor como funciones pequeñas.
// =====================================================================

// ---------------------------------------------------------------------
// 1. ESQUEMA (las "tablas" de la futura base de datos)
// ---------------------------------------------------------------------
const ESQUEMA = {
    "usuarios":       ["id", "nombre", "correo", "clave", "rol", "estado"],          // rol: usuario|admin ; estado: activo|censurado
    "libros":         ["id", "idAutor", "titulo", "genero", "precio", "enTienda"],   // enTienda: si|no
    "capitulos":      ["id", "idLibro", "numero", "titulo", "texto"],
    "calificaciones": ["idLibro", "idUsuario", "estrellas"],                         // estrellas 1 a 5
    "comentarios":    ["id", "idLibro", "idUsuario", "fecha", "texto", "estado", "descensurado"], // estado: revision|aprobado|censurado
    "palabras":       ["palabra"],                                                    // matriz de palabras prohibidas (se edita desde admin)
    "ventas":         ["id", "idLibro", "idComprador", "fecha", "precioPagado", "parteAutor", "partePlataforma", "pagada", "direccion"], // pagada: si|no
    "config":         ["clave", "valor"],
    "pagos":          ["fecha", "destino", "monto"]                                  // destino: id del autor o "plataforma"
};

// Datos de las tablas mientras la página esté abierta.
const tablas = {};     // nombre -> arreglo de filas (cada fila es un objeto)

// ---------------------------------------------------------------------
// 2. "CONEXIÓN" (temporal, en memoria)
// ---------------------------------------------------------------------

// Datos de ejemplo para probar. TODO: borrar cuando haya base de datos.
const DATOS_EJEMPLO = {
    usuarios: [
        { id: "1", nombre: "Administrador", correo: "admin@tintalibre.com", clave: "admin123", rol: "admin", estado: "activo" },
        { id: "2", nombre: "Donovan", correo: "donovan@correo.com", clave: "1234", rol: "usuario", estado: "activo" },
        { id: "3", nombre: "Adrian", correo: "adrian@correo.com", clave: "1234", rol: "usuario", estado: "activo" }
    ],
    libros: [
        { id: "1", idAutor: "2", titulo: "El faro del sur", genero: "Misterio", precio: "8.00", enTienda: "no" },
        { id: "2", idAutor: "2", titulo: "Cartas al viento", genero: "Romance", precio: "6.50", enTienda: "si" }
    ],
    capitulos: [
        { id: "1", idLibro: "1", numero: "1", titulo: "La llegada", texto: "Texto del capítulo uno." },
        { id: "2", idLibro: "1", numero: "2", titulo: "La tormenta", texto: "Texto del capítulo dos." }
    ],
    calificaciones: [
        { idLibro: "1", idUsuario: "3", estrellas: "5" },
        { idLibro: "2", idUsuario: "3", estrellas: "4" }
    ],
    comentarios: [
        { id: "1", idLibro: "1", idUsuario: "3", fecha: "2026-11-27", texto: "Me encantó el final", estado: "aprobado", descensurado: "no" }
    ],
    palabras: [ { palabra: "tonto" }, { palabra: "idiota" } ],
    ventas: [
        { id: "1", idLibro: "2", idComprador: "3", fecha: "2026-11-26", precioPagado: "6.50", parteAutor: "5.20", partePlataforma: "1.30", pagada: "no", direccion: "Av. Amazonas y Colón, Quito" }
    ],
    config: [
        { clave: "minVentasViernes", valor: "5" },
        { clave: "descuentoViernes", valor: "40" },
        { clave: "porcentajeAutor", valor: "80" },
        { clave: "minCalificacionesTienda", valor: "10" },
        { clave: "promedioMinimoTienda", valor: "4" },
        { clave: "diaSimulado", valor: "-1" }
    ],
    pagos: []
};

// Carga las tablas. TODO: aquí irá la conexión real a la base de datos.
async function conectar() {
    for (const nombre in ESQUEMA) {
        tablas[nombre] = DATOS_EJEMPLO[nombre].map(fila => ({ ...fila }));
    }
    return Object.keys(tablas).length;
}

// Guarda una tabla. Hoy no hace nada (los datos ya están en memoria).
// TODO: aquí irá el INSERT / UPDATE a la base de datos.
async function guardarTabla(nombre) {
    if (tablas[nombre] === undefined) throw new Error("No existe la tabla " + nombre);
}

// Siguiente id disponible de una tabla.
function siguienteId(nombre) {
    let mayor = 0;
    for (const f of tablas[nombre]) if (Number(f.id) > mayor) mayor = Number(f.id);
    return String(mayor + 1);
}

// Lee un valor de config (por ejemplo "minVentasViernes").
function leerConfig(clave) {
    for (const f of tablas["config"]) if (f.clave === clave) return Number(f.valor);
    return 0;
}

// Quita espacios sobrantes del texto.
function limpiar(texto) {
    return texto.trim();
}

// ---------------------------------------------------------------------
// 3. DÍA DE LA SEMANA (0 = domingo ... 5 = viernes, 6 = sábado)
//    diaSimulado en config permite probar sin esperar al viernes/domingo.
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
    for (const c of tablas["calificaciones"]) {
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
    for (const v of tablas["ventas"]) if (v.idLibro === idLibro && v.pagada === "no") total++;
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
    for (const v of tablas["ventas"]) {
        if (v.pagada !== "no") continue;
        const libro = tablas["libros"].find(l => l.id === v.idLibro);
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
    for (const p of tablas["palabras"]) {
        if (p.palabra !== "" && minusculas.includes(p.palabra.toLowerCase())) return true;
    }
    return false;
}

function contarCensurados(idUsuario) {
    let total = 0;
    for (const c of tablas["comentarios"]) if (c.idUsuario === idUsuario && c.estado === "censurado") total++;
    return total;
}

// Estado con el que nace un comentario nuevo.
function estadoInicial(texto, idUsuario) {
    const usuario = tablas["usuarios"].find(u => u.id === idUsuario);
    if (usuario && usuario.estado === "censurado") return "censurado"; // regla de los 3 censurados
    if (contienePalabraProhibida(texto)) return "censurado";
    return "revision"; // TODO: decidir si pasa directo a "aprobado"
}

// Si el usuario llegó a 3 comentarios censurados, se marca como censurado.
// Todo lo que publique (y lo anterior) se mostrará censurado.
function revisarUsuario(idUsuario) {
    const usuario = tablas["usuarios"].find(u => u.id === idUsuario);
    if (usuario && contarCensurados(idUsuario) >= 3) usuario.estado = "censurado";
}

// ¿Se debe ver blureado este comentario?
function seVeCensurado(comentario) {
    const usuario = tablas["usuarios"].find(u => u.id === comentario.idUsuario);
    return comentario.estado === "censurado" || (usuario && usuario.estado === "censurado");
}
