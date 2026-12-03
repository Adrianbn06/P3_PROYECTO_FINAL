<?php

require __DIR__ . '/conexion.php';

session_start();

$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);
$error = '';
$esAdmin = false;
$idUsuarioActual = 1;

$minimoCalificacionesTienda = 10;
$promedioMinimoTienda = 4;
$minimoVentasViernes = 5;
$diaSimulado = -1;

$esDomingo = false;
$esLunes = false;
$totalPlataforma = 0;
$reporteAutores = [];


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
                $actualizarConfig -> execute([$nuevoPromedio, 'promedioMinimoTienda']);
                $actualizarConfig -> execute([$nuevoMinimoVentas, 'minVentasViernes']);
                $actualizarConfig -> execute([$nuevoDiaSimulado, 'diaSimulado']);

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












    }



}catch(PDOException $exception){
    $error = 'No se puede conectar con la base de datos';

}

?>

