const usuarios = [
    ["1", "Administrador", "admin@tintalibre.com", "admin123", "admin", "activo"],
    ["2", "Donovan", "donovan@correo.com", "1234", "usuario", "activo"],
    ["3", "Adrian", "adrian@correo.com", "1234", "usuario", "activo"],
    ["4", "Lucia", "lucia@correo.com", "1234", "usuario", "activo"]
];

// Devuelve el siguiente id libre de una tabla.
function siguienteId(tabla) {
    let mayor = 0;
    for (const fila of tabla) {
        if (Number(fila[0]) > mayor) {
            mayor = Number(fila[0]);
        }
    }
    return String(mayor + 1);
}

let usuarioActual = undefined;

function iniciarSesion(correo, clave) {
    for (const usuario of usuarios) {
        if (usuario[2] === correo && usuario[3] === clave) {
            return usuario;
        }
    }
    return undefined;
}