<?php
require __DIR__ . '/conexion.php';
session_start();

$error = '';
$mensaje = '';

// Registro: cuando aplasta Registrarme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'registrar') {

    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $clave = trim($_POST['clave'] ?? '');

    if ($nombre === '' || $correo === '' || $clave === '') {
        $error = 'Completa todos los campos';
    } elseif (strlen($clave) < 4) {
        $error = 'La clave debe tener al menos 4 caracteres';
    } else {
        try {
            $pdo = conectar();

            // ¿ya existe ese correo?
            $buscarCorreo = $pdo->prepare(
                'SELECT id
                 FROM usuarios
                 WHERE correo = ?'
            );
            $buscarCorreo->execute([$correo]);

            if ($buscarCorreo->fetch()) {
                $error = 'Ese correo ya esta registrado';
            } else {
                // rol y estado toman su valor por defecto: 'usuario' y 'activo'
                $insertar = $pdo->prepare(
                    'INSERT INTO usuarios (nombre, correo, clave)
                     VALUES (?, ?, ?)'
                );
                $insertar->execute([$nombre, $correo, $clave]);

                $mensaje = 'Listo, ' . $nombre . '. Ya tienes tu cuenta, ahora puedes ingresar.';
            }

        } catch (PDOException $exception) {
            $error = 'No se pudo conectar con la base de datos';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Tinta Libre</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <div class="contenedor">
        <h1>Crear cuenta</h1>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if ($mensaje !== ''): ?>
            <p role="status"><?= htmlspecialchars($mensaje) ?></p>
        <?php endif; ?>

        <form action="registro.php" method="post">
            <input type="hidden" name="accion" value="registrar">

            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" required>

            <label for="correo">Correo</label>
            <input type="text" id="correo" name="correo" required
                pattern="[^@ ]+@[^@ ]+[.][^@ ]+" title="Escribe un correo, por ejemplo ana@correo.com">

            <label for="clave">Clave (mínimo 4 caracteres)</label>
            <input type="password" id="clave" name="clave" required minlength="4">

            <button type="submit">Registrarme</button>
        </form>

        <p><a href="leer.php">Ya tengo cuenta, ingresar</a></p>
    </div>
</body>
</html>
