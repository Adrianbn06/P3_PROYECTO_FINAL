<?php

require __DIR__ . '/conexion.php';

session_start();

$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);
$error = '';
$esAdmin = false;

$idUsuarioActual = (int) ($_SESSION['idUsuario'] ?? 0);

if ($idUsuarioActual === 0){
    
    header('Location: leer.php');
    exit;
}


$minimoCalificacionesTienda = 10;
$promedioMinimoTienda = 4;
$minimoVentasViernes = 5;
$diaSimulado = -1;

$esDomingo = false;
$esLunes = false;
$totalPlataforma = 0;
$reporteAutores = [];

$historialPagos = [];


try{
    $pdo = conectar();

    $consultaAdmin = $pdo -> prepare('
                                SELECT rol
                                FROM usuarios
                                WHERE id = ?'
                                );
    
    $consultaAdmin -> execute([$idUsuarioActual]);

    $usuarioActual = $consultaAdmin -> fetch();

    if($usuarioActual && $usuarioActual['rol'] === 'admin'){
        $esAdmin = true;

    }else{
        $error = 'Solo el ADMIN puede entrar';

    }

    // variables de configuraciones para el ADMIN

    if($esAdmin){

        if($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'guardarConfiguracion'){

            $nuevoMinimoCalificacion = (int) ($_POST['minCalificacionesTienda'] ?? 0);
            $nuevoPromedio = (float) ($_POST['promedioMinimoTienda'] ?? 0);
            $nuevoMinimoVentas = (int) ($_POST['minVentasViernes'] ?? -1);
            $nuevoDiaSimulado = (int) ($_POST['diaSimulado'] ?? -1);

            if($nuevoMinimoCalificacion <=0){
                $error = 'Las calificaciones minimas deben ser mayores a 0';

            }elseif($nuevoPromedio < 1 || $nuevoPromedio > 5){
                $error = 'El promedio minimo debe estar entre 1 y 5';

            }elseif($nuevoMinimoVentas <0){
                $error = 'El minimo de ventas debe ser 0 o mayor';

            }elseif($nuevoDiaSimulado < -1 || $nuevoDiaSimulado >6){
                $error = 'El dia simulado no es valido';

            }else{
                $actualizarConfiguracion = $pdo -> prepare('UPDATE config
                                                            SET valor = ?
                                                            WHERE clave = ?');
                
                $actualizarConfiguracion -> execute([$nuevoMinimoCalificacion, 'minCalificacionesTienda']);
                $actualizarConfiguracion -> execute([$nuevoPromedio, 'promedioMinimoTienda']);
                $actualizarConfiguracion -> execute([$nuevoMinimoVentas, 'minVentasViernes']);
                $actualizarConfiguracion -> execute([$nuevoDiaSimulado, 'diaSimulado']);

                $_SESSION['mensaje'] = 'Configuracion actualizada correctamente';
                header('Location: admin.php', true, 303);
                exit;
            }
        }





        $consultaConfig = $pdo -> query('SELECT clave, valor
                                        FROM config');
        
        $filasConfig = $consultaConfig -> fetchAll();

        foreach($filasConfig as $fila){
            if($fila['clave'] === 'minCalificacionesTienda'){
                $minimoCalificacionesTienda = (int) $fila['valor'];

            }elseif($fila['clave'] === 'promedioMinimoTienda'){
                $promedioMinimoTienda = (float) $fila['valor'];

            }elseif($fila['clave'] === 'minVentasViernes'){
                $minimoVentasViernes = (int) $fila['valor'];

            }elseif($fila['clave'] === 'diaSimulado'){
                $diaSimulado = (int) $fila['valor'];

            }
        }

        // ver si es domingo o lunes
        $diaHoy = (int) date('w');

        if($diaSimulado >= 0 && $diaSimulado <= 6){
            $diaActual = $diaSimulado;

        }else{
            $diaActual = $diaHoy;

        }

        if($diaActual === 0){
            $esDomingo = true;

        }else{
            $esDomingo = false;

        }

        if($diaActual === 1){
            $esLunes = true;

        }else{
            $esLunes = false;
        }


        // total acumulado de la plataforma
        $consultaPlataforma = $pdo -> query(
            "SELECT SUM(partePlataforma) AS total
            FROM ventas
            WHERE pagada = 'no'");


        $filaPlataforma = $consultaPlataforma -> fetch();
        $totalPlataforma = (float) ($filaPlataforma['total'] ?? 0);

        // total acumulado por cada autor
        $consultaAutores = $pdo -> query(
            "SELECT u.id, u.nombre, SUM(v.parteAutor) AS totalAutor
            FROM ventas v
            INNER JOIN libros l 
            ON v.idLibro = l.id
            INNER JOIN usuarios u 
            ON l.idAutor = u.id
            WHERE v.pagada = 'no'
            GROUP BY u.id, u.nombre"
        );

        $reporteAutores = $consultaAutores -> fetchAll();

        // pagos que se haran el dia domingo
        if($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'enviarPagos'){

            if(!$esDomingo){
                $error = 'Los pagos solo se envian los dias domingos';

            }elseif($totalPlataforma <= 0 && empty($reporteAutores)){
                $error = 'No hay ventas pendientes por pagar esta semana';

            }else{
                $insertarPago = $pdo -> prepare('INSERT INTO pagos (fecha, destino, monto)
                                                    VALUES (?, ?, ?)');
                
                // pago de la parte de la plataforma 20%
                if($totalPlataforma > 0){
                    $insertarPago -> execute([date('Y-m-d'), 'Plataforma', $totalPlataforma]);

                }

                // pago de cada autor 80%
                foreach($reporteAutores AS $autor){
                    $montoAutor = (float) $autor['totalAutor'];

                    if($montoAutor > 0){
                        $destino = 'Autor: ' . $autor['nombre'];

                        $insertarPago -> execute([date('Y-m-d'), $destino, $montoAutor]);

                    }
                }

                // marcar las ventas como pagadas para reiniciar a 0 el total
                $pdo -> query ("UPDATE ventas
                                SET pagada = 'si'
                                WHERE pagada = 'no'"
                                );
                
                $_SESSION['mensaje'] = 'Pagos enviados y registrados en el historial correctamente';
                header('Location: admin.php', true, 303);
                exit;

            }
        }

        // historial de pagos
        $consultaHistorialPagos = $pdo -> query('SELECT id, fecha, destino, monto
                                                    FROM pagos
                                                    ORDER BY id DESC'
                                                    );

        $historialPagos = $consultaHistorialPagos -> fetchAll();

    }



}catch(PDOException $exception){
    $error = 'No se puede conectar con la base de datos';

}

?>

<!DOCTYPE html>
<html lang= "es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale= 1.0">
    <title>Tinta Libre - Panel de Administrador</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <div class= "contenedor">
        <h1>Panel de Administrador</h1>
        <p>
            <a href="leer.php?salir=1">Salir</a>
            <a href="moderacion.php" class="boton">Moderacion de comentarios</a>
        </p>

        <?php if($error !== ''): ?>
            <p role="alert"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if($mensaje !== ''): ?>
            <p role="status"><?= htmlspecialchars($mensaje) ?></p>
        <?php endif; ?>

        <?php if($esAdmin): ?>

            <h2>Configuracion de la plataforma</h2>

            <form action= "admin.php" method="post">
                <input type="hidden" name="accion" value="guardarConfiguracion">

                <p>
                    <label for="minCalificacionesTienda">Minimo de calificaciones para pasar a Tienda:</label>
                    <input type="number" id="minCalificacionesTienda" name="minCalificacionesTienda" min="1" value="<?= $minimoCalificacionesTienda ?>" required>
                </p>

                <p>
                    <label for="promedioMinimoTienda">Promedio minimo de estrellas (1 a 5):</label>
                    <input type="number" id="promedioMinimoTienda" name="promedioMinimoTienda" min="1" max="5" step="0.1" value="<?= $promedioMinimoTienda ?>" required>
                </p>

                <p>
                    <label for="minVentasViernes">Minimo de ventas para evitar descuento de viernes:</label>
                    <input type="number" id="minVentasViernes" name="minVentasViernes" min="0" value="<?= $minimoVentasViernes ?>" required>
                </p>

                <p>
                    <label for="diaSimulado">Dia simulado (para pruebas):</label>
                    <select id="diaSimulado" name="diaSimulado">
                        <option value="-1" <?php if($diaSimulado === -1){ echo 'selected';} ?>>Usar dia real del sistema</option>
                        <option value="0" <?php if($diaSimulado === 0){ echo 'selected';} ?>>Domingo (dia de pagos)</option>
                        <option value="1" <?php if($diaSimulado === 1){ echo 'selected';} ?>>Lunes</option>
                        <option value="2" <?php if($diaSimulado === 2){ echo 'selected';} ?>>Martes</option>
                        <option value="3" <?php if($diaSimulado === 3){ echo 'selected';} ?>>Miercoles</option>
                        <option value="4" <?php if($diaSimulado === 4){ echo 'selected';} ?>>Jueves</option>
                        <option value="5" <?php if($diaSimulado === 5){ echo 'selected';} ?>>Viernes (dia de descuento)</option>
                        <option value="6" <?php if($diaSimulado === 6){ echo 'selected';} ?>>Sabado</option>
                    </select>
                </p>

                <button type="submit">Guardar configuracion</button>
            </form>


            <h2>Reporte semanal y pagos</h2>

            <?php if($esLunes && $totalPlataforma <= 0 && empty($reporteAutores)): ?>
                <p role="status">Inicio de semana (Lunes): los acumulados estan reiniciados en $0.00.</p>
                
            <?php endif; ?>

            <p><strong>Acumulado plataforma (20%):</strong> $<?= number_format($totalPlataforma, 2) ?></p>

            <?php if(empty($reporteAutores)): ?>

                <p>No hay pagos pendientes para autores esta semana.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Autor</th>
                            <th>Monto pendiente (80%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($reporteAutores as $autor): ?>
                            <tr>
                                <td><?= htmlspecialchars($autor['nombre']) ?></td>
                                <td>$<?= number_format((float) $autor['totalAutor'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <?php if($esDomingo): ?>
                <?php if($totalPlataforma >0 || !empty($reporteAutores)): ?>

                    <form action="admin.php" method="post">
                        <input type="hidden" name="accion" value="enviarPagos">
                        <button type="submit">Enviar pagos</button>
                    </form>

                <?php else: ?>

                    <p>Todos los pagos de esta semana ya fueron enviados.</p>
                <?php endif; ?>
            <?php else: ?>

                <p>El boton para enviar pagos solo se habilita los dias domingos.</p>
            <?php endif; ?>

            <h2>Historial de pagos</h2>

            <?php if(empty($historialPagos)): ?>

                <p>Aun no se han registrado pagos de semanas anteriores.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Destino</th>
                            <th>Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($historialPagos as $pago): ?>
                            <tr>
                                <td><?= htmlspecialchars($pago['fecha']) ?></td>
                                <td><?= htmlspecialchars($pago['destino']) ?></td>
                                <td>$<?= number_format((float) $pago['monto'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>



        <?php endif; ?>
    </div>
</body>
</html>

