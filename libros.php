<?php
require __DIR__ . '/conexion.php';

session_start();

$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);
$error = '';
$libros = [];
$idUsuarioActual = 3;

try{
    $pdo = conectar();

    if($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'crearLibro'){

        $titulo = trim($_POST['titulo'] ?? '');
        $genero = trim($_POST['genero'] ?? '');
        $precio = $_POST['precio'] ?? '';

        if($titulo === '' || $genero === ''){
            $error = 'El titulo y el genero son obligatorios';
        }elseif(!is_numeric($precio) || (float) $precio < 0.01){
            $error = 'El precio debe ser mayor a 0';
        }else{
            $insertar = $pdo -> prepare(
                'INSERT INTO libros (idAutor, titulo, genero, precio, enTienda)
                VALUES (?, ?, ?, ?, ?)'
            );

            $insertar -> execute([
                $idUsuarioActual,
                $titulo,
                $genero,
                number_format((float) $precio, 2, '.', ''),
                'no'
            ]);

            $_SESSION['mensaje'] = "Libro \"$titulo\" guardado correctamente";
            header('Location: libros.php', true, 303);
            exit;

        }



    }

    $libros = $pdo-> query(
        'SELECT l.id, l.titulo, l.genero, l.precio, l.enTienda, u.nombre AS autor
        FROM libros l
        INNER JOIN usuarios u
        ON l.idAutor = u.id
        ORDER BY l.id DESC'
    ) ->fetchAll();

} catch (PDOException $exception){
    $error = 'No se pudo conectar con la base de datos';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tinta Libre - Mis libros</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <div class="contenedor">
        <h1>Mis libros</h1>
        <p>
            <a href = "index.html">Inicio</a> |
            <a href = "escribir.php">Subir capitulo nuevo</a> |
            <a href = "tienda.php">Ir a la tienda Online</a>
        </p>

        <?php if ($error !== ''): ?>
        <p role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if ($mensaje != ''): ?>
            <p role= "status"><?= htmlspecialchars($mensaje) ?></p>
        
        <?php endif; ?>

        <h2>Crear nuevo libro</h2>
        <form action= "libros.php" method = "post">
            <input type= "hidden" name = "accion" value="crearLibro">

            <label for="titulo">Titulo:</label>
            <input type="text" id="titulo" name="titulo" required>

            <label for="genero">Genero:</label>
            <input type="text" id="genero" name="genero" required>

            <label for="precio">Precio de libro en Fisico:</label>
            <input type="number" id="precio" name="precio" step="0.01" min="0.01" required>

            <button type="submit">Guardar Libro</button>
        </form>

        <h2>Libros registrados</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Titulo</th>
                    <th>Autor</th>
                    <th>Genero</th>
                    <th>Precio</th>
                    <th>Esta en tienda?</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($libros as $libro): ?>
                    <tr>
                        <td><?= $libro['id'] ?></td>
                        <td><?= htmlspecialchars($libro['titulo']) ?></td>
                        <td><?= htmlspecialchars($libro['autor']) ?></td>
                        <td><?= htmlspecialchars($libro['genero']) ?></td>
                        <td>$<?= $libro['precio'] ?></td>
                        <td><?= htmlspecialchars($libro['enTienda']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    </div>
</body>
</html>