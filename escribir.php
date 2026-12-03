<?php

require __DIR__ . '/conexion.php';

session_start();

$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);
$error = '';
$misLibros = [];
$capitulos = [];
$capituloEditar = null;
$estaCensurado = false;

$idUsuarioActual = (int) ($_SESSION['idUsuario'] ?? 0);

if ($idUsuarioActual === 0){
    
    header('Location: leer.php');
    exit;
}


// conexion con base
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


    if($_SERVER['REQUEST_METHOD'] === 'POST' && $estaCensurado){
        $error = 'Tu cuenta esa censurada, no puedes realizar esta accion';

        // guardar nuevo capitulo
    }elseif($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'crearCapitulo'){

        $idLibro = (int) ($_POST['idLibro'] ?? 0);
        $numero = (int) ($_POST['numero'] ?? 0);
        $titulo = trim($_POST['titulo'] ?? '');
        $contenido = trim($_POST['contenido'] ?? '');

        if($idLibro <= 0 || $numero <1 || $titulo === '' || $contenido === ''){

            $error = 'Todos los campos son obligatorios y el numero de capitulo debe ser mayor a 0';

        }else{

            $buscarCapituloRepetido = $pdo -> prepare (
                'SELECT id
                FROM capitulos
                WHERE idLibro = ? AND numero = ?'
            );

            $buscarCapituloRepetido -> execute([$idLibro, $numero]);

            if($buscarCapituloRepetido -> fetch()){

                $error = 'Ya existe el capitulo dentro del libro';

            }else{
                
                $insertar = $pdo -> prepare (
                    'INSERT INTO capitulos (idLibro, numero, titulo, texto)
                    VALUES
                    (?, ?, ?, ?)'
                );

                $insertar -> execute ([$idLibro, $numero, $titulo, $contenido]);

                $_SESSION['mensaje'] = "Capitulo publicado correctamente";
                header('Location: escribir.php', true, 303);
                exit;
            }
        }


    }elseif($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminarCapitulo'){

        $idCapitulo = (int) ($_POST['idCapitulo'] ?? 0);

        if($idCapitulo >0){

            $eliminarCapitulo = $pdo ->prepare(
                'DELETE FROM capitulos
                WHERE id = ? AND idLibro IN (
                                                SELECT id 
                                                FROM libros 
                                                WHERE idAutor = ?)'
            );

            $eliminarCapitulo -> execute([$idCapitulo, $idUsuarioActual]);

            $_SESSION['mensaje'] = 'Capitulo eliminado correctamente';
            header('Location: escribir.php', true, 303);
            exit;
        }

    }elseif($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'editarCapitulo'){

        $idCapitulo = (int) ($_POST['idCapitulo'] ?? 0);
        $numero = (int) ($_POST['numero'] ?? 0);
        $titulo = trim($_POST['titulo'] ?? '');
        $contenido = trim($_POST['contenido'] ?? '');

        if($idCapitulo <=0 || $numero <1 || $titulo === '' || $contenido === ''){

            $error = 'Todos los campos son obligatorios y el numero de capitulo debe ser mayor a 0';

        }else{

            // buscar el capitulo que se va a editar
            $buscarCapitulo = $pdo -> prepare(
                'SELECT c.id, c.idLibro
                 FROM capitulos c
                 INNER JOIN libros l 
                 ON c.idLibro = l.id
                 WHERE c.id = ? AND l.idAutor = ?'
            );

            $buscarCapitulo -> execute([$idCapitulo, $idUsuarioActual]);
            $capituloActual = $buscarCapitulo -> fetch();

            if($capituloActual){

                $idLibroCapitulo= (int) $capituloActual['idLibro'];

                // verificamos que no este repetido el capitulo a editar
                $buscarRepetido = $pdo -> prepare(
                    'SELECT id
                     FROM capitulos
                     WHERE idLibro = ? AND numero = ? AND id <> ?'
                ); 

                $buscarRepetido ->execute([$idLibroCapitulo, $numero, $idCapitulo]);

                if($buscarRepetido-> fetch()){

                    $error = 'Ya existe otro capitulo con ese numero dentro del libro';

                }else{

                    $actualizarCapitulo = $pdo ->prepare(
                        'UPDATE capitulos
                         SET numero = ?, titulo = ?, texto = ?
                         WHERE id = ? AND idLibro = ?'
                    );

                    $actualizarCapitulo ->execute([$numero, $titulo, $contenido, $idCapitulo, $idLibroCapitulo]);

                    $_SESSION['mensaje'] = 'Se actualizo el capitulo';
                    header('Location: escribir.php', true, 303);
                    exit;
                }

            }else{

                $error = 'No se encontro el capitulo o no tienes permiso para editarlo';
            }
        }
    }

    // Si se quiere editar
    if(isset($_GET['editar'])){

        $idEditarCap = (int) $_GET['editar'];

        if($idEditarCap >0){
            
            $cargarCapitulo = $pdo ->prepare(
                'SELECT c.id, c.idLibro, c.numero, c.titulo, c.texto, l.titulo AS libro
                 FROM capitulos c
                 INNER JOIN libros l 
                 ON c.idLibro = l.id
                 WHERE c.id = ? AND l.idAutor = ?'
            );

            $cargarCapitulo ->execute([$idEditarCap, $idUsuarioActual]);
            $filaCapitulo = $cargarCapitulo->fetch();

            if($filaCapitulo){
                $capituloEditar =$filaCapitulo;
            }

        }
    }

    // traemos libros
    $consultaLibros = $pdo -> prepare(
        'SELECT id, titulo
        FROM libros
        WHERE idAutor = ?
        ORDER BY titulo'
    );

    $consultaLibros -> execute([$idUsuarioActual]);
    $misLibros = $consultaLibros -> fetchAll();

    // traemos capitulos
    $consultaCapitulos = $pdo -> prepare(
        'SELECT c.id, c.idLibro, c.numero, c.titulo, l.titulo AS libro
        FROM capitulos c
        INNER JOIN libros l
        ON c.idLibro = l.id
        WHERE l.idAutor = ?
        ORDER BY l.titulo, c.numero'
    );

    $consultaCapitulos -> execute([$idUsuarioActual]);
    $capitulos = $consultaCapitulos -> fetchAll();


}catch(PDOException $exception){
    $error = 'No se pudo conectar con la base de datos';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tinta Libre - Subir capitulos</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <div class="contenedor">
        <h1>Subir Capitulos</h1>
        <p>
            <a href = "leer.php">Inicio</a> |
            <a href = "libros.php">Mis libros</a> |
            <a href = "tienda.php">Ir a la tienda Online</a> |
            <a href = "leer.php?salir=1">Salir</a>
        </p>

        <?php if ($error !== ''): ?>
            <p role = "alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if ($mensaje !== ''): ?>
            <p role = "status"><?= htmlspecialchars($mensaje) ?></p>
        <?php endif; ?>

        <?php if($estaCensurado): ?>
            <p role="alert">Tu cuenta esta censurada. No puedes subir, editar ni eliminar capitulos.</p>

        <?php elseif ($capituloEditar): ?>
            <h2>Editar capitulo</h2>
            <form action= "escribir.php" method="post">
                <input type="hidden" name= "accion" value="editarCapitulo">
                <input type="hidden" name="idCapitulo" value="<?= $capituloEditar['id'] ?>">

                <p><strong>Libro:</strong> <?= htmlspecialchars($capituloEditar['libro']) ?></p>

                <label for="numero">Numero de Capitulo:</label>
                <input type="number" id="numero" name="numero" min="1" value="<?= $capituloEditar['numero'] ?>" required>

                <label for="titulo">Titulo del Capitulo</label>
                <input type="text" id="titulo" name="titulo" value="<?= htmlspecialchars($capituloEditar['titulo']) ?>" required>

                <label for="contenido">Texto del Capitulo</label>
                <textarea id="contenido" name="contenido" rows="6" required><?= htmlspecialchars($capituloEditar['texto']) ?></textarea>

                <button type= "submit">Guardar cambios</button>
                <a href="escribir.php">Cancelar</a>

            </form>
        <?php else: ?>

            <h2>Nuevo Capitulo</h2>
            <form action="escribir.php" method="post">
                <input type="hidden" name="accion" value="crearCapitulo">

                <label for="idLibro">Libro:</label>
                <select id="idLibro" name="idLibro" required>
                    <option value="">Selecciona uno de tus libros</option>

                    <?php foreach ($misLibros as $libro): ?>

                        <option value="<?= $libro['id'] ?>">
                            <?= htmlspecialchars($libro['titulo']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <label for="numero">Numero de Capitulo:</label>
                <input type="number" id= "numero" name="numero" min="1" required>

                <label for="titulo">Titulo del Capitulo</label>
                <input type="text" id="titulo" name= "titulo" required>

                <label for="contenido">Texto nuevo Capitulo</label>
                <textarea id= "contenido" name="contenido" rows="6" required></textarea>

                <button type="submit">Publicar capitulo</button>
            </form>
        <?php endif; ?>

        <h2>Capitulos subidos</h2>
        <table>
            <thead>
                <tr>
                    <th>Libro</th>
                    <th>Capitulo</th>
                    <th>Titulo del Capitulo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($capitulos as $capitulo): ?>
                    <tr>
                        <td><?= htmlspecialchars($capitulo['libro']) ?></td>
                        <td><?= $capitulo['numero'] ?></td>
                        <td><?= htmlspecialchars($capitulo['titulo']) ?></td>
                        <td>
                            <?php if (!$estaCensurado): ?>
                                <a href="escribir.php?editar=<?= $capitulo['id'] ?>">Editar</a>

                                <form action= "escribir.php" method="post" onsubmit= "return confirm('Desea eliminar este capitulo?');">

                                    <input type= "hidden" name="accion" value= "eliminarCapitulo">
                                    <input type="hidden" name= "idCapitulo" value="<?= $capitulo['id'] ?>">

                                    <button type="submit">Eliminar</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</body>
</html>

