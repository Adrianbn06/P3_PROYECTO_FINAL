import java.io.File

// =====================================================================
// TINTA LIBRE - Reportes por consola (Kotlin)
// Lee los mismos .txt de la carpeta datos/ que usa la página web.
// =====================================================================

fun main() {
    // TODO: cambiar a la ruta donde tengan la carpeta datos
    val carpeta = File("C:\\TintaLibre\\datos")

    val archivoVentas = File(carpeta, "ventas.txt")
    val archivoLibros = File(carpeta, "libros.txt")
    val archivoUsuarios = File(carpeta, "usuarios.txt")
    val archivoComentarios = File(carpeta, "comentarios.txt")

    var opcion: Int
    do {
        println()
        println("==========================================")
        println("        TINTA LIBRE - REPORTES            ")
        println("==========================================")
        println("1. Reporte de ventas de la semana (80/20)")
        println("2. Usuarios con comentarios censurados")
        println("0. Salir")
        print("Seleccione una opción: ")
        opcion = readln().toIntOrNull() ?: -1

        when (opcion) {
            1 -> {
                // ventas.txt: id,idLibro,idComprador,fecha,precioPagado,parteAutor,partePlataforma,pagada
                // libros.txt: id,idAutor,titulo,genero,precio,enTienda
                var totalPlataforma = 0.0
                val autores = Array(100) { "" }
                val montos = DoubleArray(100)
                var cantidad = 0

                for (linea in archivoVentas.readLines()) {
                    if (linea.isBlank()) continue
                    val v = linea.split(",")
                    if (v[7].trim() != "no") continue
                    val libro = archivoLibros.readLines().find { it.split(",")[0] == v[1] } ?: continue
                    val idAutor = libro.split(",")[1]

                    var pos = autores.indexOf(idAutor)
                    if (pos == -1 || pos >= cantidad) {
                        pos = cantidad
                        autores[pos] = idAutor
                        cantidad++
                    }
                    montos[pos] += v[5].toDouble()
                    totalPlataforma += v[6].toDouble()
                }

                println("--------- REPORTE DE VENTAS ---------")
                for (i in 0 until cantidad) {
                    println("Autor ${autores[i]}: $${"%.2f".format(montos[i])}")
                }
                println("Plataforma: $${"%.2f".format(totalPlataforma)}")
                // TODO: mostrar el nombre del autor (usuarios.txt) en vez del id
                // TODO: opción para guardar el reporte en reporte_semana.txt
            }
            2 -> {
                // comentarios.txt: id,idLibro,idUsuario,fecha,texto,estado,descensurado
                println("--------- USUARIOS CON CENSURADOS ---------")
                // TODO: contar por usuario los comentarios con estado "censurado"
                //       y mostrar nombre (usuarios.txt) + total
                println("Pendiente. Archivos: ${archivoComentarios.name}, ${archivoUsuarios.name}")
            }
            0 -> println("Hasta luego.")
            else -> println("Opción no válida.")
        }
    } while (opcion != 0)
}
