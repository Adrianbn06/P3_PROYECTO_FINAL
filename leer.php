<?php
require __DIR__ . '/conexion.php';
session_start();

$error = '';
$libros = [];

// Salir: borra la sesion y vuelve a la portada
if (isset($_GET['salir'])) {
    session_destroy();
    header('Location: index.html');
    exit;
}

try {
    $pdo = conectar();

    // Login: cuando aplasta Entrar
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'entrar') {

        $correo = trim($_POST['correo'] ?? '');
        $clave = trim($_POST['clave'] ?? '');

        $buscarUsuario = $pdo->prepare(
            'SELECT id, nombre, rol
             FROM usuarios
             WHERE correo = ? AND clave = ?'
        );
        $buscarUsuario->execute([$correo, $clave]);
        $usuario = $buscarUsuario->fetch();

        if(!$usuario){
            $error = 'Correo o clave incorrectos';

        }elseif($usuario['rol'] === 'admin'){
            $_SESSION['idUsuario'] = (int) $usuario['id'];
            $_SESSION['nombreUsuario'] = $usuario['nombre'];
            header('Location: admin.php', true, 303);
            exit;

        }else{
            $_SESSION['idUsuario'] = (int) $usuario['id'];
            $_SESSION['nombreUsuario'] = $usuario['nombre'];
            header('Location: leer.php', true, 303);
            exit;
        }
    }

    // quien entró (0 = nadie)
    $idUsuarioActual = (int) ($_SESSION['idUsuario'] ?? 0);

    // las obras solo se cargan si alguien entró
    if ($idUsuarioActual > 0) {
        // si es admin devolverlo a su panel
        $consultaRol = $pdo->prepare('SELECT rol 
                                        FROM usuarios 
                                        WHERE id = ?');

        $consultaRol->execute([$idUsuarioActual]);

        $filaRol = $consultaRol->fetch();

        if($filaRol && $filaRol['rol'] === 'admin'){
            header('Location: admin.php');
            exit;

        }

        // los libros de autores censurados se muestran oscuros y sin boton Leer
        $libros = $pdo->query(
            "SELECT l.id, l.titulo, l.genero, u.nombre AS autor, u.estado AS estadoAutor,
                    AVG(c.estrellas) AS promedio,
                    COUNT(c.estrellas) AS votos
             FROM libros l
             INNER JOIN usuarios u ON l.idAutor = u.id
             LEFT JOIN calificaciones c ON c.idLibro = l.id
             GROUP BY l.id, l.titulo, l.genero, u.nombre, u.estado
             ORDER BY promedio DESC"
        )->fetchAll();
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
    <title>Leer - Tinta Libre</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <?php if ($idUsuarioActual > 0): ?>

        <div class="contenedor">

            <div class="botones">
                <a href="libros.php" class="boton">Mis libros</a>
                <a href="escribir.php" class="boton">Escribir</a>
                <a href="tienda.php" class="boton">Tienda</a>
                <a href="mis_comentarios.php" class="boton">Mis comentarios</a>
                <a href="leer.php?salir=1" class="boton">Salir</a>
                <br><br>
            </div>

            <p>Hola, <?= htmlspecialchars($_SESSION['nombreUsuario']) ?>!</p>

            <h2>Obras</h2>

            <?php if ($error !== ''): ?>
                <p role="alert"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <table>
                <thead>
                    <tr>
                        <th>Titulo</th>
                        <th>Autor</th>
                        <th>Genero</th>
                        <th>Estrellas</th>
                        <th>Votos</th>
                        <th>Leer</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($libros as $libro): ?>
                        <?php if ($libro['estadoAutor'] === 'censurado'): ?>
                            <tr>
                                <td><span class="censurado"><?= htmlspecialchars($libro['titulo']) ?></span></td>
                                <td><span class="censurado"><?= htmlspecialchars($libro['autor']) ?></span></td>
                                <td><span class="censurado"><?= htmlspecialchars($libro['genero']) ?></span></td>
                                <td><span class="censurado">censurado</span></td>
                                <td><span class="censurado">0</span></td>
                                <td class="leyenda">Libro censurado</td>
                            </tr>
                        <?php else: ?>
                        <tr>
                            <td><?= htmlspecialchars($libro['titulo']) ?></td>
                            <td><?= htmlspecialchars($libro['autor']) ?></td>
                            <td><?= htmlspecialchars($libro['genero']) ?></td>
                            <td>
                                <?php if ($libro['votos'] > 0): ?>
                                    <?= number_format((float) $libro['promedio'], 1) ?>
                                <?php else: ?>
                                Sin votos
                                <?php endif; ?>
                            </td>
                            <td><?= $libro['votos'] ?></td>
                            <td>
                                <a href="libro.php?id=<?= $libro['id'] ?>" class="boton">Leer</a>
                            </td>
                        </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>                           
    <?php else: ?>

        <div class="contenedor">
            <h1>Iniciar sesión</h1>

            <?php if ($error !== ''): ?>
                <p role="alert"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <form action="leer.php" method="post">
                <input type="hidden" name="accion" value="entrar">

                <label for="correo">Correo</label>
                <input type="text" id="correo" name="correo" required
                    pattern="[^@ ]+@[^@ ]+[.][^@ ]+" title="Escribe un correo, por ejemplo ana@correo.com">

                <label for="clave">Clave</label>
                <input type="password" id="clave" name="clave" required>

                <button type="submit">Entrar</button>
            </form>
        </div>

    <?php endif; ?>
</body>
</html>
