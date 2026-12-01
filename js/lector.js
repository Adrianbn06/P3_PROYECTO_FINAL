function lecRegistrar() {
    const nombre = document.getElementById("regNombre").value.trim();
    const correo = document.getElementById("regCorreo").value.trim();
    const clave = document.getElementById("regClave").value.trim();
    const mensaje = document.getElementById("regMensaje");

    if (nombre === "" || correo === "" || clave === "") {
        mensaje.textContent = "Completa todos los campos.";
        return;
    }
    if (clave.length < 4) {
        mensaje.textContent = "La clave debe tener al menos 4 caracteres.";
        return;
    }
    for (const usuario of usuarios) {
        if (usuario[2] === correo) {
            mensaje.textContent = "Ese correo ya está registrado.";
            return;
        }
    }

    usuarios.push([siguienteId(usuarios), nombre, correo, clave, "usuario", "activo"]);
    mensaje.textContent = "Listo, " + nombre + ". Ya tienes tu cuenta.";
    document.getElementById("regNombre").value = "";
    document.getElementById("regCorreo").value = "";
    document.getElementById("regClave").value = "";
}

function lecEntrar() {
    const correo = document.getElementById("leerCorreo").value.trim();
    const clave = document.getElementById("leerClave").value.trim();
    const mensaje = document.getElementById("leerMensaje");
    const usuario = iniciarSesion(correo, clave);

    if (usuario === undefined) {
        mensaje.textContent = "Correo o clave incorrectos.";
        return;
    }
    if (usuario[4] === "admin") {
        mensaje.textContent = "El administrador solo usa el panel.";
        return;
    }

    usuarioActual = usuario;
    document.getElementById("leerLogin").style.display = "none";
    document.getElementById("leerContenido").style.display = "block";
    document.getElementById("leerBienvenida").textContent = "Hola, " + usuario[1] + ".";
}