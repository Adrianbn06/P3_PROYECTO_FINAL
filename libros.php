<?php
require __DIR__ . '/conexion.php';

session_start();

$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);
$error = '';
$libros = [];
$libroEditar = null;
$estaCensurado = false;

$idUsuarioActual = (int) ($_SESSION['idUsuario'] ?? 0);

if ($idUsuarioActual === 0){
    
    header('Location: leer.php');
    exit;
}

$minimoCalificacionesTienda = 10;
$promedioMinimoTienda = 4;



// conexion con la base de datos
try{
    $pdo = conectar();


    // se revisa si el usuario esta censurado o no y si es ADMIN
    $consultaEstadoUsuario = $pdo -> prepare('SELECT rol, estado
                                                FROM usuarios
                                                WHERE id = ?');

    $consultaEstadoUsuario -> execute([$idUsuarioActual]);

    $filaEstado = $consultaEstadoUsuario -> fetch();

    if($filaEstado && $filaEstado['rol'] === 'admin'){
        header('Location: admin.php');
        exit;
    }

    if($filaEstado && $filaEstado['estado'] === 'censurado'){
        $estaCensurado = true;
    }


    // leemos minimos para ver si se pasa a la tienda
    $consultaConfiguracion = $pdo -> query('SELECT clave, valor
                                            FROM config'
                                            );
    
    $filasConfiguracion = $consultaConfiguracion -> fetchAll();

    foreach($filasConfiguracion as $fila){
        if($fila['clave'] === 'minCalificacionesTienda'){
            $minimoCalificacionesTienda = (int) $fila['valor'];

        }elseif($fila['clave'] === 'promedioMinimoTienda'){
            $promedioMinimoTienda = (float) $fila['valor'];

        }
    }


    if($_SERVER['REQUEST_METHOD'] === 'POST' && $estaCensurado){
        $error = 'Tu cuenta esa censurada, no puedes realizar esta accion';

    }elseif($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'crearLibro'){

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

            $insertar -> execute([$idUsuarioActual, $titulo, $genero, number_format((float) $precio, 2, '.', ''), 'no']);

            $_SESSION['mensaje'] = "Libro guardado correctamente";
            header('Location: libros.php', true, 303);
            exit;

        }

    }elseif($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminarLibro'){

        $idLibro = (int) ($_POST['idLibro'] ?? 0);

        if($idLibro >0){
            $buscarVentas = $pdo -> prepare (
                'SELECT id 
                FROM ventas
                WHERE idLibro = ? 
                LIMIT 1'
            );

            $buscarVentas -> execute([$idLibro]);

            if($buscarVentas -> fetch()){

                $error = 'No se puede eliminar este libro, ya que tiene ventas registradas';

            }else{

                $eliminar = $pdo -> prepare(
                    'DELETE FROM libros
                    WHERE id = ? AND idAutor = ?'
                );

                $eliminar -> execute([$idLibro, $idUsuarioActual]);

                $_SESSION['mensaje'] = 'Libro eliminado correctamente';
                header('Location: libros.php', true, 303);
                exit;
            }
        }

    }elseif($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'editarLibro'){

        $idLibro = (int) ($_POST['idLibro'] ?? 0);
        $titulo = trim($_POST['titulo'] ?? '');
        $genero = trim($_POST['genero'] ?? '');
        $precio = $_POST['precio'] ?? '';

        if($idLibro <=0 || $titulo === '' || $genero === ''){

            $error = 'El titulo y el genero son obligatorios';

        }elseif(!is_numeric($precio) || (float) $precio < 0.01){

            $error = 'El precio debe ser mayor a 0';

        }else{
            $actualizar = $pdo -> prepare(
                'UPDATE libros
                 SET titulo = ?, genero = ?, precio = ?
                 WHERE id = ? AND idAutor = ?'
            );

            $actualizar -> execute([$titulo, $genero, number_format((float) $precio, 2, '.', ''), $idLibro, $idUsuarioActual]);

            $_SESSION['mensaje'] = 'Libro actualizado correctamente';
            header('Location: libros.php', true, 303);
            exit;
        }

    }elseif($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'pasarTienda'){

        $idLibro = (int) ($_POST['idLibro'] ?? 0);

        if($idLibro > 0){
            $buscarDatos = $pdo -> prepare ('SELECT l.id, l.enTienda,
                                                COUNT(c.estrellas) AS votos,
                                                AVG(c.estrellas) AS promedio
                                            FROM libros l
                                            LEFT JOIN calificaciones c
                                            ON c.idLibro = l.id
                                            WHERE l.id = ? AND l.idAutor = ?
                                            GROUP BY l.id, l.enTienda'
                                            );

            $buscarDatos -> execute([$idLibro, $idUsuarioActual]);
            $libroTienda = $buscarDatos -> fetch();

            if(!$libroTienda){
                $error = 'No se encontro el libro o no eres tu el autor';

            }elseif($libroTienda['enTienda'] === 'si'){
                $error = 'Este libro ya se encuentra en la tienda';

            }elseif( (int) $libroTienda['votos'] < $minimoCalificacionesTienda){
                $error = 'Necesita al menos ' . $minimoCalificacionesTienda . ' calificaciones para pasar a la tienda';

            }elseif( (float) $libroTienda['promedio'] < $promedioMinimoTienda){
                $error = 'Necesita un promedio minimo de ' . $promedioMinimoTienda . ' estrellas para pasar a la tienda';

            }else{
                $pasarTienda = $pdo -> prepare("UPDATE libros
                                                SET enTienda = 'si'
                                                WHERE id = ? AND idAutor = ?");
                
                $pasarTienda -> execute([$idLibro, $idUsuarioActual]);

                $_SESSION['mensaje'] = 'Libro enviado a la tienda correctamente';
                header('Location: libros.php', true, 303);
                exit;
            }
        }
    }


    // si se quiere editar un libro
    if(isset($_GET['editar'])){

        $idEditar = (int) $_GET['editar'];

        if($idEditar > 0){

            $buscarLibro = $pdo ->prepare(
                'SELECT id, titulo, genero, precio
                 FROM libros
                 WHERE id = ? AND idAutor = ?'
            );

            $buscarLibro-> execute([$idEditar, $idUsuarioActual]);

            $resultado = $buscarLibro -> fetch();

            if($resultado){
                $libroEditar = $resultado;
            }


        }
    }

    // libros que tengo

    $libros = $pdo-> query(
        'SELECT l.id, l.idAutor, l.titulo, l.genero, l.precio, l.enTienda, u.nombre AS autor,
            COUNT(c.estrellas) AS votos,
            AVG(c.estrellas) AS promedio
        FROM libros l
        INNER JOIN usuarios u
        ON l.idAutor = u.id
        LEFT JOIN calificaciones c
        ON c.idLibro = l.id
        GROUP BY l.id, l.idAutor, l.titulo, l.genero, l.precio, l.enTienda, u.nombre
        ORDER BY l.id DESC'
    ) ->fetchAll();

}catch(PDOException $exception){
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
            <a href="leer.php">Inicio</a> |
            <a href="escribir.php">Subir capitulo nuevo</a> |
            <a href="tienda.php">Ir a la tienda Online</a> |
            <a href="leer.php?salir=1">Salir</a>
        </p>

        <?php if ($error !== ''): ?>
        <p role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if ($mensaje != ''): ?>
            <p role= "status"><?= htmlspecialchars($mensaje) ?></p>
        
        <?php endif; ?>

        <?php if($estaCensurado): ?>
            <p role="alert">Tu cuenta esta censurada. No puedes crear, editar ni eliminar libros</p>

        <?php elseif ($libroEditar): ?>
            <h2>Editar libro</h2>
            <form action="libros.php" method="post">
                <input type= "hidden" name="accion" value="editarLibro">
                <input type="hidden" name="idLibro" value="<?= $libroEditar['id'] ?>">

                <label for="titulo">Titulo:</label>
                <input type="text" id="titulo" name="titulo" value= "<?= htmlspecialchars($libroEditar['titulo']) ?>" required>

                <label for= "genero">Genero:</label>
                <input type="text" id="genero" name="genero" value="<?= htmlspecialchars($libroEditar['genero']) ?>" required>

                <label for="precio">Precio de libro en Fisico:</label>
                <input type= "number" id="precio" name="precio" step="0.01" min="0.01" value="<?= htmlspecialchars($libroEditar['precio']) ?>" required>

                <button type= "submit">Guardar cambios</button>

                <a href="libros.php">Cancelar</a>
            </form>

        <?php else: ?>

            <h2>Crear nuevo libro</h2>
            <form action="libros.php" method="post">
                <input type="hidden" name="accion" value="crearLibro">

                <label for="titulo">Titulo:</label>
                <input type= "text" id="titulo" name="titulo" required>

                <label for= "genero">Genero:</label>
                <input type="text" id="genero" name="genero" required>

                <label for="precio">Precio de libro en Fisico:</label>
                <input type="number" id="precio" name="precio" step="0.01" min="0.01" required>

                <button type="submit">Guardar Libro</button>
            </form>

        <?php endif; ?>

        <h2>Libros registrados</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Titulo</th>
                    <th>Autor</th>
                    <th>Genero</th>
                    <th>Precio</th>
                    <th>Calificaciones</th>
                    <th>Esta en tienda?</th>
                    <th>Acciones</th>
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
                        <td>
                            <?php if( (int) $libro['votos'] > 0): ?>
                                <?= number_format((float) $libro['promedio'], 1) ?> (<?= $libro['votos'] ?> votos)

                            <?php else: ?>
                                Sin votos

                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($libro['enTienda']) ?></td>
                        <td>
                            <?php if((int) $libro['idAutor'] === $idUsuarioActual && !$estaCensurado): ?>
                                <a href= "libros.php?editar=<?= $libro['id'] ?>">Editar</a>

                                <form action = "libros.php" method = "post" onsubmit = "return confirm('Desea eliminar este libro?');">
                                    <input type = "hidden" name = "accion" value = "eliminarLibro">
                                    <input type = "hidden" name = "idLibro" value = "<?= $libro['id'] ?>">

                                    <button type = "submit">Eliminar</button>
                                </form>

                                <?php if($libro['enTienda'] !== 'si' && (int) $libro['votos'] >= $minimoCalificacionesTienda && (float) $libro['promedio'] >= $promedioMinimoTienda): ?>
                                    <form action="libros.php" method="post">
                                        <input type="hidden" name="accion" value="pasarTienda">
                                        <input type="hidden" name="idLibro" value="<?= $libro['id'] ?>">
                                        <button type="submit">Pasar a Tienda</button>
                                    </form>
                                <?php endif; ?>
                                
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    </div>
</body>
</html>