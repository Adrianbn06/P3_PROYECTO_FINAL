<?php
require __DIR__ . '/conexion.php';
session_start();

$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);
$error = '';
$libro = null;
$promedio = null;
$votos = 0;
$miCalificacion = 0;
$capitulos = [];
$capituloLeer = null;

// quien entró; si nadie, vuelve al login
$idUsuarioActual = (int) ($_SESSION['idUsuario'] ?? 0);
if ($idUsuarioActual === 0) {
    header('Location: leer.php');
    exit;
}

// el id del libro viene en el enlace: libro.php?id=3
$idLibro = (int) ($_GET['id'] ?? 0);

try {
    $pdo = conectar();

    // se revisa si el usuario es ADMIN
    $consultaRol = $pdo -> prepare('SELECT rol
                                    FROM usuarios
                                    WHERE id = ?');
    
    $consultaRol -> execute([$idUsuarioActual]);

    $filaRol = $consultaRol -> fetch();

    if($filaRol && $filaRol['rol'] === 'admin'){
        header('Location: admin.php');
        exit;

    }

    // datos del libro
    $buscarLibro = $pdo->prepare(
        'SELECT l.id, l.idAutor, l.titulo, l.genero, u.nombre AS autor
         FROM libros l
         INNER JOIN usuarios u ON l.idAutor = u.id
         WHERE l.id = ?'
    );
    $buscarLibro->execute([$idLibro]);
    $libro = $buscarLibro->fetch();

    if (!$libro) {
        $error = 'Ese libro no existe';
    } else {

        // calificar: cuando aplasta Calificar
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'calificar') {

            $estrellas = (int) ($_POST['estrellas'] ?? 0);

            if ((int) $libro['idAutor'] === $idUsuarioActual) {
                $error = 'No puedes calificar tu propio libro';
            } elseif ($estrellas < 1 || $estrellas > 5) {
                $error = 'Elige de 1 a 5 estrellas';
            } else {
                // ¿ya lo habia calificado antes?
                $buscarVoto = $pdo->prepare(
                    'SELECT estrellas
                     FROM calificaciones
                     WHERE idLibro = ? AND idUsuario = ?'
                );
                $buscarVoto->execute([$idLibro, $idUsuarioActual]);

                if ($buscarVoto->fetch()) {
                    // si: se cambia su voto
                    $cambiarVoto = $pdo->prepare(
                        'UPDATE calificaciones
                         SET estrellas = ?
                         WHERE idLibro = ? AND idUsuario = ?'
                    );
                    $cambiarVoto->execute([$estrellas, $idLibro, $idUsuarioActual]);
                } else {
                    // no: se guarda un voto nuevo
                    $nuevoVoto = $pdo->prepare(
                        'INSERT INTO calificaciones (idLibro, idUsuario, estrellas)
                         VALUES (?, ?, ?)'
                    );
                    $nuevoVoto->execute([$idLibro, $idUsuarioActual, $estrellas]);
                }

                $_SESSION['mensaje'] = 'Gracias por calificar';
                header('Location: libro.php?id=' . $idLibro, true, 303);
                exit;
            }
        }

        // promedio y cantidad de votos del libro
        $buscarPromedio = $pdo->prepare(
            'SELECT AVG(estrellas) AS promedio, COUNT(*) AS votos
             FROM calificaciones
             WHERE idLibro = ?'
        );
        $buscarPromedio->execute([$idLibro]);
        $filaPromedio = $buscarPromedio->fetch();
        $promedio = $filaPromedio['promedio'];
        $votos = (int) $filaPromedio['votos'];

        // mi voto (0 si todavia no califico)
        $buscarMiVoto = $pdo->prepare(
            'SELECT estrellas
             FROM calificaciones
             WHERE idLibro = ? AND idUsuario = ?'
        );
        $buscarMiVoto->execute([$idLibro, $idUsuarioActual]);
        $filaMiVoto = $buscarMiVoto->fetch();
        if ($filaMiVoto) {
            $miCalificacion = (int) $filaMiVoto['estrellas'];
        }

        // lista de capitulos
        $buscarCapitulos = $pdo->prepare(
            'SELECT id, numero, titulo
             FROM capitulos
             WHERE idLibro = ?
             ORDER BY numero'
        );
        $buscarCapitulos->execute([$idLibro]);
        $capitulos = $buscarCapitulos->fetchAll();

        // si aplastó un capitulo: libro.php?id=3&capitulo=5
        if (isset($_GET['capitulo'])) {
            $leerCapitulo = $pdo->prepare(
                'SELECT numero, titulo, texto
                 FROM capitulos
                 WHERE id = ? AND idLibro = ?'
            );
            $leerCapitulo->execute([(int) $_GET['capitulo'], $idLibro]);
            $capituloLeer = $leerCapitulo->fetch();
        }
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
    <title>Libro - Tinta Libre</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <div class="contenedor">
        <p><a href="leer.php">Volver a obras</a></p>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if ($mensaje !== ''): ?>
            <p role="status"><?= htmlspecialchars($mensaje) ?></p>
        <?php endif; ?>

        <?php if ($libro): ?>

            <h1><?= htmlspecialchars($libro['titulo']) ?></h1>
            <p>Autor: <?= htmlspecialchars($libro['autor']) ?> | Genero: <?= htmlspecialchars($libro['genero']) ?></p>

            <h2>Calificacion</h2>

            <?php if ($votos > 0): ?>
                <p><?= number_format((float) $promedio, 1) ?> estrellas (<?= $votos ?> votos)</p>
            <?php else: ?>
                <p>Todavia nadie lo califica.</p>
            <?php endif; ?>

            <?php if ((int) $libro['idAutor'] === $idUsuarioActual): ?>
                <p>Es tu libro, no puedes calificarlo.</p>
            <?php else: ?>
                <?php if ($miCalificacion > 0): ?>
                    <p>Tu calificacion: <?= $miCalificacion ?> estrellas. Puedes cambiarla.</p>
                <?php endif; ?>

                <form action="libro.php?id=<?= $libro['id'] ?>" method="post">
                    <input type="hidden" name="accion" value="calificar">

                    <label for="estrellas">Estrellas:</label>
                    <select id="estrellas" name="estrellas" required>
                        <option value="">Elige</option>
                        <option value="1">1 - Malo</option>
                        <option value="2">2 - Regular</option>
                        <option value="3">3 - Bueno</option>
                        <option value="4">4 - Muy bueno</option>
                        <option value="5">5 - Excelente</option>
                    </select>

                    <button type="submit">Calificar</button>
                </form>
            <?php endif; ?>

            <h2>Capitulos</h2>

            <?php if (count($capitulos) === 0): ?>
                <p>Este libro todavia no tiene capitulos.</p>
            <?php endif; ?>

            <ul>
                <?php foreach ($capitulos as $capitulo): ?>
                    <li>
                        <a href="libro.php?id=<?= $libro['id'] ?>&capitulo=<?= $capitulo['id'] ?>">
                            Capitulo <?= $capitulo['numero'] ?>: <?= htmlspecialchars($capitulo['titulo']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if ($capituloLeer): ?>
                <h2>Capitulo <?= $capituloLeer['numero'] ?>: <?= htmlspecialchars($capituloLeer['titulo']) ?></h2>
                <p><?= nl2br(htmlspecialchars($capituloLeer['texto'])) ?></p>
            <?php endif; ?>

        <?php endif; ?>
    </div>
</body>
</html>
