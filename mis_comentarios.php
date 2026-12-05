<?php
require __DIR__ . '/conexion.php';
session_start();

$error = '';
$misComentarios = [];

// quien entró; si nadie, vuelve al login
$idUsuarioActual = (int) ($_SESSION['idUsuario'] ?? 0);
if ($idUsuarioActual === 0) {
    header('Location: leer.php');
    exit;
}

try {
    $pdo = conectar();

    // si es admin devolverlo a su panel
    $consultaRol = $pdo->prepare('SELECT rol FROM usuarios WHERE id = ?');
    $consultaRol->execute([$idUsuarioActual]);
    $filaRol = $consultaRol->fetch();

    if ($filaRol && $filaRol['rol'] === 'admin') {
        header('Location: admin.php');
        exit;
    }

    // todos mis comentarios, con el titulo del libro
    $buscarMisComentarios = $pdo->prepare(
        'SELECT c.fecha, c.texto, c.estado, c.descensurado, l.id AS idLibro, l.titulo
         FROM comentarios c
         INNER JOIN libros l ON c.idLibro = l.id
         WHERE c.idUsuario = ?
         ORDER BY c.id DESC'
    );
    $buscarMisComentarios->execute([$idUsuarioActual]);
    $misComentarios = $buscarMisComentarios->fetchAll();

} catch (PDOException $exception) {
    $error = 'No se pudo conectar con la base de datos';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis comentarios - Tinta Libre</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <div class="contenedor">
        <p><a href="leer.php" class="boton">Volver a obras</a></p>

        <h1>Mis comentarios</h1>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if (count($misComentarios) === 0): ?>
            <p>Todavia no has comentado ningun libro.</p>
        <?php else: ?>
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
                    <?php foreach ($misComentarios as $comentario): ?>
                        <tr>
                            <td><?= $comentario['fecha'] ?></td>
                            <td>
                                <a href="libro.php?id=<?= $comentario['idLibro'] ?>">
                                    <?= htmlspecialchars($comentario['titulo']) ?>
                                </a>
                            </td>
                            <td>
                                <?php if ($comentario['estado'] === 'aprobado'): ?>
                                    <?= htmlspecialchars($comentario['texto']) ?>
                                <?php else: ?>
                                    <span class="censurado"><?= htmlspecialchars($comentario['texto']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($comentario['estado']) ?>
                                <?php if ($comentario['descensurado'] === 'si'): ?>
                                    <p class="leyenda">Des-censurado por el administrador</p>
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
