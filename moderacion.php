<?php
require __DIR__ . '/conexion.php';
session_start();

$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);
$error = '';
$palabras = [];
$comentariosRevision = [];
$reporteUsuarios = [];
$historial = [];
$usuarioHistorial = null;

// quien entró; si nadie, vuelve al login
$idUsuarioActual = (int) ($_SESSION['idUsuario'] ?? 0);
if ($idUsuarioActual === 0) {
    header('Location: leer.php');
    exit;
}

try {
    $pdo = conectar();

    // solo el admin puede entrar aqui
    $consultaRol = $pdo->prepare('SELECT rol FROM usuarios WHERE id = ?');
    $consultaRol->execute([$idUsuarioActual]);
    $filaRol = $consultaRol->fetch();

    if (!$filaRol || $filaRol['rol'] !== 'admin') {
        header('Location: leer.php');
        exit;
    }

    $accion = $_POST['accion'] ?? '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        switch ($accion) {

            // ---------- PALABRAS PROHIBIDAS ----------
            case 'agregarPalabra':
                $palabra = trim($_POST['palabra'] ?? '');

                if ($palabra === '') {
                    $error = 'Escribe una palabra';
                } else {
                    $buscarPalabra = $pdo->prepare('SELECT palabra FROM palabras WHERE palabra = ?');
                    $buscarPalabra->execute([$palabra]);

                    if ($buscarPalabra->fetch()) {
                        $error = 'Esa palabra ya esta en la lista';
                    } else {
                        $agregar = $pdo->prepare('INSERT INTO palabras (palabra) VALUES (?)');
                        $agregar->execute([$palabra]);
                        $_SESSION['mensaje'] = 'Palabra agregada';
                        header('Location: moderacion.php', true, 303);
                        exit;
                    }
                }
                break;

            case 'quitarPalabra':
                $quitar = $pdo->prepare('DELETE FROM palabras WHERE palabra = ?');
                $quitar->execute([$_POST['palabra'] ?? '']);
                $_SESSION['mensaje'] = 'Palabra quitada';
                header('Location: moderacion.php', true, 303);
                exit;

            // ---------- CENSURAR UN COMENTARIO ----------
            case 'censurar':
                $idComentario = (int) ($_POST['idComentario'] ?? 0);

                $censurar = $pdo->prepare(
                    "UPDATE comentarios SET estado = 'censurado', descensurado = 'no' WHERE id = ?"
                );
                $censurar->execute([$idComentario]);

                // regla de 3: ¿el dueño del comentario ya junto 3 malos?
                $buscarDueno = $pdo->prepare('SELECT idUsuario FROM comentarios WHERE id = ?');
                $buscarDueno->execute([$idComentario]);
                $filaDueno = $buscarDueno->fetch();

                if ($filaDueno) {
                    $idDueno = (int) $filaDueno['idUsuario'];

                    $contarMalos = $pdo->prepare(
                        "SELECT COUNT(*) AS total
                         FROM comentarios
                         WHERE idUsuario = ? AND estado IN ('en revision', 'censurado')"
                    );
                    $contarMalos->execute([$idDueno]);
                    $totalMalos = (int) $contarMalos->fetch()['total'];

                    if ($totalMalos >= 3) {
                        $censurarUsuario = $pdo->prepare("UPDATE usuarios SET estado = 'censurado' WHERE id = ?");
                        $censurarUsuario->execute([$idDueno]);

                        $censurarTodo = $pdo->prepare("UPDATE comentarios SET estado = 'censurado' WHERE idUsuario = ?");
                        $censurarTodo->execute([$idDueno]);
                    }
                }

                $_SESSION['mensaje'] = 'Comentario censurado';
                header('Location: moderacion.php', true, 303);
                exit;

            // ---------- DES-CENSURAR UN COMENTARIO ----------
            case 'descensurar':
                $idComentario = (int) ($_POST['idComentario'] ?? 0);

                $descensurar = $pdo->prepare(
                    "UPDATE comentarios SET estado = 'aprobado', descensurado = 'si' WHERE id = ?"
                );
                $descensurar->execute([$idComentario]);

                // si el dueño baja de 3 malos, se le devuelve la cuenta
                $buscarDueno = $pdo->prepare('SELECT idUsuario FROM comentarios WHERE id = ?');
                $buscarDueno->execute([$idComentario]);
                $filaDueno = $buscarDueno->fetch();

                if ($filaDueno) {
                    $idDueno = (int) $filaDueno['idUsuario'];

                    $contarMalos = $pdo->prepare(
                        "SELECT COUNT(*) AS total
                         FROM comentarios
                         WHERE idUsuario = ? AND estado IN ('en revision', 'censurado')"
                    );
                    $contarMalos->execute([$idDueno]);
                    $totalMalos = (int) $contarMalos->fetch()['total'];

                    if ($totalMalos < 3) {
                        $activarUsuario = $pdo->prepare("UPDATE usuarios SET estado = 'activo' WHERE id = ?");
                        $activarUsuario->execute([$idDueno]);
                    }
                }

                $_SESSION['mensaje'] = 'Comentario des-censurado';
                header('Location: moderacion.php', true, 303);
                exit;
        }
    }

    // lista de palabras prohibidas
    $palabras = $pdo->query('SELECT palabra FROM palabras ORDER BY palabra')->fetchAll();

    // comentarios en revision o censurados
    $comentariosRevision = $pdo->query(
        "SELECT c.id, c.fecha, c.texto, c.estado, u.nombre, l.titulo
         FROM comentarios c
         INNER JOIN usuarios u ON c.idUsuario = u.id
         INNER JOIN libros l ON c.idLibro = l.id
         WHERE c.estado IN ('en revision', 'censurado')
         ORDER BY c.id DESC"
    )->fetchAll();

    // reporte: usuarios con comentarios censurados
    $reporteUsuarios = $pdo->query(
        "SELECT u.id, u.nombre, u.correo, u.estado, COUNT(c.id) AS censurados
         FROM usuarios u
         INNER JOIN comentarios c ON c.idUsuario = u.id
         WHERE c.estado IN ('en revision', 'censurado')
         GROUP BY u.id, u.nombre, u.correo, u.estado
         ORDER BY censurados DESC"
    )->fetchAll();

    // historial de un usuario: moderacion.php?usuario=5
    if (isset($_GET['usuario'])) {
        $idHistorial = (int) $_GET['usuario'];

        $buscarUsuario = $pdo->prepare('SELECT id, nombre, estado FROM usuarios WHERE id = ?');
        $buscarUsuario->execute([$idHistorial]);
        $usuarioHistorial = $buscarUsuario->fetch();

        $buscarHistorial = $pdo->prepare(
            'SELECT c.fecha, c.texto, c.estado, c.descensurado, l.titulo
             FROM comentarios c
             INNER JOIN libros l ON c.idLibro = l.id
             WHERE c.idUsuario = ?
             ORDER BY c.id DESC'
        );
        $buscarHistorial->execute([$idHistorial]);
        $historial = $buscarHistorial->fetchAll();
    }

} catch (PDOException $exception) {
    $error = 'No se pudo conectar con la base de datos';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moderacion - Tinta Libre</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <div class="contenedor">
        <h1>Moderacion de comentarios</h1>
        <p>
            <a href="admin.php" class="boton">Volver al panel</a>
            <a href="leer.php?salir=1" class="boton">Salir</a>
        </p>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if ($mensaje !== ''): ?>
            <p role="status"><?= htmlspecialchars($mensaje) ?></p>
        <?php endif; ?>

        <!-- ========== PALABRAS PROHIBIDAS ========== -->
        <h2>Palabras prohibidas</h2>

        <form action="moderacion.php" method="post">
            <input type="hidden" name="accion" value="agregarPalabra">
            <label for="palabra">Nueva palabra:</label>
            <input type="text" id="palabra" name="palabra" required>
            <button type="submit">Agregar</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>Palabra</th>
                    <th>Accion</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($palabras as $fila): ?>
                    <tr>
                        <td><?= htmlspecialchars($fila['palabra']) ?></td>
                        <td>
                            <form action="moderacion.php" method="post">
                                <input type="hidden" name="accion" value="quitarPalabra">
                                <input type="hidden" name="palabra" value="<?= htmlspecialchars($fila['palabra']) ?>">
                                <button type="submit">Quitar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- ========== COMENTARIOS EN REVISION ========== -->
        <h2>Comentarios en revision o censurados</h2>

        <?php if (count($comentariosRevision) === 0): ?>
            <p>No hay comentarios pendientes.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Usuario</th>
                        <th>Libro</th>
                        <th>Comentario</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($comentariosRevision as $comentario): ?>
                        <tr>
                            <td><?= $comentario['fecha'] ?></td>
                            <td><?= htmlspecialchars($comentario['nombre']) ?></td>
                            <td><?= htmlspecialchars($comentario['titulo']) ?></td>
                            <td><?= htmlspecialchars($comentario['texto']) ?></td>
                            <td><?= htmlspecialchars($comentario['estado']) ?></td>
                            <td>
                                <?php if ($comentario['estado'] === 'en revision'): ?>
                                    <form action="moderacion.php" method="post">
                                        <input type="hidden" name="accion" value="censurar">
                                        <input type="hidden" name="idComentario" value="<?= $comentario['id'] ?>">
                                        <button type="submit">Censurar</button>
                                    </form>
                                <?php endif; ?>

                                <form action="moderacion.php" method="post">
                                    <input type="hidden" name="accion" value="descensurar">
                                    <input type="hidden" name="idComentario" value="<?= $comentario['id'] ?>">
                                    <button type="submit">Des-censurar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <!-- ========== REPORTE DE USUARIOS ========== -->
        <h2>Reporte: usuarios con comentarios censurados</h2>

        <?php if (count($reporteUsuarios) === 0): ?>
            <p>Ningun usuario tiene comentarios censurados.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Correo</th>
                        <th>Comentarios censurados</th>
                        <th>Estado de la cuenta</th>
                        <th>Historial</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reporteUsuarios as $usuario): ?>
                        <tr>
                            <td><?= htmlspecialchars($usuario['nombre']) ?></td>
                            <td><?= htmlspecialchars($usuario['correo']) ?></td>
                            <td><?= $usuario['censurados'] ?></td>
                            <td><?= htmlspecialchars($usuario['estado']) ?></td>
                            <td>
                                <a href="moderacion.php?usuario=<?= $usuario['id'] ?>" class="boton">Ver historial</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <!-- ========== HISTORIAL DE UN USUARIO ========== -->
        <?php if ($usuarioHistorial): ?>
            <h2>Historial de <?= htmlspecialchars($usuarioHistorial['nombre']) ?> (cuenta <?= htmlspecialchars($usuarioHistorial['estado']) ?>)</h2>

            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Libro</th>
                        <th>Comentario</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historial as $comentario): ?>
                        <tr>
                            <td><?= $comentario['fecha'] ?></td>
                            <td><?= htmlspecialchars($comentario['titulo']) ?></td>
                            <td><?= htmlspecialchars($comentario['texto']) ?></td>
                            <td>
                                <?= htmlspecialchars($comentario['estado']) ?>
                                <?php if ($comentario['descensurado'] === 'si'): ?>
                                    (des-censurado)
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
