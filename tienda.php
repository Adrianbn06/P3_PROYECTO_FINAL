<?php

require __DIR__ . '/conexion.php';

session_start();

$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);
$error = '';
$librosTienda = [];
$misCompras = [];

$idUsuarioActual = (int) ($_SESSION['idUsuario'] ?? 0);

if ($idUsuarioActual === 0){
    
    header('Location: leer.php');
    exit;
}


$minimoVentasViernes = 5;
$descuentoViernes = 40;
$porcentajeAutor = 80;
$diaSimulado = -1;
$esViernes = false;



try{
    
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



    $consultaConfiguracion = $pdo -> query('SELECT clave, valor
                                            FROM config');
    
    $filasConfiguracion = $consultaConfiguracion -> fetchAll();

    foreach($filasConfiguracion as $fila){
        if($fila['clave'] === 'minVentasViernes'){
            $minimoVentasViernes = (int) $fila['valor'];

        }elseif($fila['clave'] === 'descuentoViernes'){
            $descuentoViernes = (float) $fila['valor'];

        }elseif($fila['clave'] === 'porcentajeAutor'){
            $porcentajeAutor = (float) $fila['valor'];

        }elseif($fila['clave'] === 'diaSimulado'){
            $diaSimulado = (int) $fila['valor'];
        }
    }

    $diaHoy = (int) date('w');

    if($diaSimulado >= 0 && $diaSimulado <= 6){
        $diaActual = $diaSimulado;

    }else{
        $diaActual = $diaHoy;
    }

    if($diaActual === 5){
        $esViernes = true;

    }else{
        $esViernes = false;
    }

    // libros que estan en la tienda

    $consultaLibros = $pdo -> prepare("
                        SELECT l.id, l.idAutor, l.titulo, l.genero, l.precio, u.nombre AS autor,
                            (SELECT COUNT(*)
                            FROM ventas v
                            WHERE v.idLibro = l.id AND v.pagada = 'no') AS ventasSemana
                        FROM libros l
                        INNER JOIN usuarios u
                        ON l.idAutor = u.id
                        WHERE l.enTienda = 'si'
                        ORDER BY l.id DESC");

    $consultaLibros -> execute();
    $librosTienda = $consultaLibros -> fetchAll();

    // libros que ha comprado el usuario
    $consultaCompras = $pdo -> prepare(
                                'SELECT v.id, v.fecha, v.precioPagado, v.parteAutor, v.partePlataforma, v.direccion, l.titulo, u.nombre AS autor
                                FROM ventas v
                                INNER JOIN libros l 
                                ON v.idLibro = l.id
                                INNER JOIN usuarios u 
                                ON l.idAutor = u.id
                                WHERE v.idComprador = ?
                                ORDER BY v.id DESC'
    );

    $consultaCompras -> execute([$idUsuarioActual]);
    $misCompras = $consultaCompras -> fetchAll();


    if($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'comprarLibro'){

        $idLibroCompra = (int) ($_POST['idLibro'] ?? 0);
        $direccion = trim($_POST['direccion'] ?? '');

        if($idLibroCompra <= 0 || $direccion === ''){
            $error = 'Debes ingresar una direccion valida';

        }else{

            $buscarLibro = $pdo -> prepare('
                                    SELECT id, idAutor, titulo, precio, enTienda
                                    FROM libros
                                    WHERE id = ?'
                                    );

            $buscarLibro -> execute([$idLibroCompra]);
            $libroCompra = $buscarLibro -> fetch();

            if(!$libroCompra){
                $error = 'El libro no existe';

            }elseif($libroCompra['enTienda'] !== 'si'){
                $error = 'Este libro no esta disponible en la tienda';

            }elseif((int) $libroCompra['idAutor'] === $idUsuarioActual){
                $error = 'No puedes comprar tu propio libro';

            }else{
                // ventas del libro en la semana actual
                $consultaVentasLibro = $pdo -> prepare("SELECT COUNT(*) AS totalVentas
                                                        FROM ventas
                                                        WHERE idLibro = ? AND pagada = 'no'");

                $consultaVentasLibro -> execute([$idLibroCompra]);
                $filaVentas = $consultaVentasLibro -> fetch();

                $ventasSemanaLibro = (int) $filaVentas['totalVentas'];

                // precio final, tambien si hay descuento el viernes
                $precioInicial = (float) $libroCompra['precio'];
                $precioFinal = $precioInicial;

                if($esViernes){
                    if($ventasSemanaLibro < $minimoVentasViernes){

                    $precioFinal = $precioInicial * ((100 - $descuentoViernes) /100);
                    }
                }

                // repartimos 80 para autor y 20 para nosotros como plataforma
                $precioFinal = round($precioFinal,2);
                $parteAutor = round($precioFinal * ($porcentajeAutor /100), 2);
                $partePlataforma = round($precioFinal - $parteAutor, 2);

                // ahora si ya calculado guardamos la venta en la BD
                $insertarVenta = $pdo -> prepare(
                                            "INSERT INTO ventas (idLibro, idComprador, fecha, precioPagado, parteAutor, partePlataforma, pagada, direccion)
                                                        VALUES (?, ?, ?, ?, ?, ?, 'no', ?)"
                                                        
                );

                $insertarVenta -> execute([$idLibroCompra, $idUsuarioActual, date('Y-m-d'), $precioFinal, $parteAutor, $partePlataforma, $direccion]);

                $_SESSION['mensaje'] = 'Compra realizada con exito';
                header('Location: tienda.php', true, 303);
                exit;

            }

        }
    }



}catch(PDOException $exception){
    $error = 'No se pudo conectar con la base de datos';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset= "UTF-8">
    <meta name="viewport" content= "width=device-width, initial-scale=1.0">
    <title>Tinta Libre - Tienda Online</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <div class="contenedor">
        <h1>Tienda Online</h1>
        <p>
            <a href="leer.php">Inicio</a> |
            <a href="libros.php">Mis libros</a> |
            <a href="escribir.php">Subir capitulo nuevo</a> |
            <a href="leer.php?salir=1">Salir</a>
        </p>

        <?php if($esViernes): ?>
            <p><strong>Hoy es viernes de descuento:</strong> los libros con menos de <?= $minimoVentasViernes ?> ventas esta semana tienen <?= $descuentoViernes ?>% de descuento.</p>
        <?php endif; ?>

        <?php if($error!== ''): ?>
            <p role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if($mensaje !== ''): ?>
            <p role="status"><?= htmlspecialchars($mensaje) ?></p>
        <?php endif; ?>

        <h2>Libros disponibles</h2>

        <?php if(empty($librosTienda)): ?>

            <p>No hay libros disponibles en la tienda por el momento.</p>

        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Titulo</th>
                        <th>Autor</th>
                        <th>Genero</th>
                        <th>Precio</th>
                        <th>Comprar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($librosTienda as $libro): ?>
                        <?php
                            $precioBase = (float) $libro['precio'];
                            $precioMostrar = $precioBase;
                            $tieneDescuento = false;

                            if($esViernes){

                                if((int) $libro['ventasSemana'] < $minimoVentasViernes){

                                    $precioMostrar = round($precioBase * ((100 - $descuentoViernes) /100), 2);
                                    $tieneDescuento = true;
                                }
                            }
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($libro['titulo']) ?></td>
                            <td><?= htmlspecialchars($libro['autor']) ?></td>
                            <td><?= htmlspecialchars($libro['genero']) ?></td>
                            <td>
                                <?php if($tieneDescuento): ?>
                                    <s>$<?= number_format($precioBase, 2) ?></s>
                                    <strong>$<?= number_format($precioMostrar, 2) ?></strong>
                                    (<?= $descuentoViernes ?>% OFF)
                                <?php else: ?>
                                    $<?= number_format($precioBase, 2) ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if((int) $libro['idAutor'] === $idUsuarioActual): ?>

                                    <span>Es tu libro</span>
                                <?php else: ?>
                                    <form action="tienda.php" method="post">
                                        <input type= "hidden" name="accion" value="comprarLibro">
                                        <input type="hidden" name="idLibro" value="<?= $libro['id'] ?>">
                                        <input type="text" name= "direccion" placeholder="Direccion de envio" required>
                                        <button type="submit">Comprar</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <h2>Mis compras</h2>

        <?php if(empty($misCompras)): ?>

            <p>Aun no has comprado ningun libro.</p>

        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Libro</th>
                        <th>Autor</th>
                        <th>Fecha</th>
                        <th>Direccion de envio</th>
                        <th>Precio pagado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($misCompras as $compra): ?>
                        <tr>
                            <td><?= htmlspecialchars($compra['titulo']) ?></td>
                            <td><?= htmlspecialchars($compra['autor']) ?></td>
                            <td><?= htmlspecialchars($compra['fecha']) ?></td>
                            <td><?= htmlspecialchars($compra['direccion']) ?></td>
                            <td>$<?= number_format((float) $compra['precioPagado'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>


    </div>
</body>
</html>