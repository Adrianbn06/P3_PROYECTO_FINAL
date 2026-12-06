-- Importar en phpMyAdmin: pestaña Importar o SQL > Continuar

CREATE DATABASE IF NOT EXISTS tinta_libre
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE tinta_libre;

-- 1. USUARIOS
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    correo VARCHAR(150) NOT NULL UNIQUE,
    clave VARCHAR(100) NOT NULL,
    rol VARCHAR(20) NOT NULL DEFAULT 'usuario',
    estado VARCHAR(20) NOT NULL DEFAULT 'activo'
) ENGINE=InnoDB;

-- 2. LIBROS
CREATE TABLE IF NOT EXISTS libros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    idAutor INT NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    genero VARCHAR(100) NOT NULL,
    precio DECIMAL(10, 2) NOT NULL,
    enTienda VARCHAR(5) NOT NULL DEFAULT 'no',
    FOREIGN KEY (idAutor) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- 3. CAPITULOS (composición: si se borra el libro, se borran sus capítulos)
CREATE TABLE IF NOT EXISTS capitulos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    idLibro INT NOT NULL,
    numero INT NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    texto TEXT NOT NULL,
    UNIQUE KEY uk_libro_numero (idLibro, numero),
    FOREIGN KEY (idLibro) REFERENCES libros(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. CALIFICACIONES (llave compuesta: 1 calificación por usuario por libro)
CREATE TABLE IF NOT EXISTS calificaciones (
    idLibro INT NOT NULL,
    idUsuario INT NOT NULL,
    estrellas INT NOT NULL,
    PRIMARY KEY (idLibro, idUsuario),
    FOREIGN KEY (idLibro) REFERENCES libros(id) ON DELETE CASCADE,
    FOREIGN KEY (idUsuario) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- 5. COMENTARIOS
CREATE TABLE IF NOT EXISTS comentarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    idLibro INT NOT NULL,
    idUsuario INT NOT NULL,
    fecha DATE NOT NULL,
    texto VARCHAR(500) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'aprobado',
    descensurado VARCHAR(5) NOT NULL DEFAULT 'no',
    FOREIGN KEY (idLibro) REFERENCES libros(id) ON DELETE CASCADE,
    FOREIGN KEY (idUsuario) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- 6. PALABRAS PROHIBIDAS
CREATE TABLE IF NOT EXISTS palabras (
    palabra VARCHAR(100) PRIMARY KEY
) ENGINE=InnoDB;

-- 7. VENTAS
CREATE TABLE IF NOT EXISTS ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    idLibro INT NOT NULL,
    idComprador INT NOT NULL,
    fecha DATE NOT NULL,
    precioPagado DECIMAL(10, 2) NOT NULL,
    parteAutor DECIMAL(10, 2) NOT NULL,
    partePlataforma DECIMAL(10, 2) NOT NULL,
    pagada VARCHAR(5) NOT NULL DEFAULT 'no',
    direccion VARCHAR(255) NOT NULL,
    FOREIGN KEY (idLibro) REFERENCES libros(id),
    FOREIGN KEY (idComprador) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- 8. CONFIGURACION
CREATE TABLE IF NOT EXISTS config (
    clave VARCHAR(50) PRIMARY KEY,
    valor VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

-- 9. PAGOS (historial semanal)
CREATE TABLE IF NOT EXISTS pagos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    destino VARCHAR(50) NOT NULL,
    monto DECIMAL(10, 2) NOT NULL
) ENGINE=InnoDB;

-- ================= DATOS DE EJEMPLO =================
INSERT IGNORE INTO usuarios (id, nombre, correo, clave, rol, estado) VALUES
(1, 'Administrador', 'admin@tintalibre.com', 'admin123', 'admin', 'activo'),
(2, 'Donovan', 'donovan@correo.com', '1234', 'usuario', 'activo'),
(3, 'Adrian', 'adrian@correo.com', '1234', 'usuario', 'activo');

INSERT IGNORE INTO libros (id, idAutor, titulo, genero, precio, enTienda) VALUES
(1, 2, 'El faro del sur', 'Misterio', 8.00, 'no'),
(2, 2, 'Cartas al viento', 'Romance', 6.50, 'si');

INSERT IGNORE INTO calificaciones (idLibro, idUsuario, estrellas) VALUES
(1, 3, 5),
(2, 3, 4);

INSERT IGNORE INTO comentarios (id, idLibro, idUsuario, fecha, texto, estado, descensurado) VALUES
(1, 1, 3, '2026-11-27', 'Me encantó el final', 'aprobado', 'no');

INSERT IGNORE INTO palabras (palabra) VALUES
('tonto'),
('idiota');

INSERT IGNORE INTO ventas (id, idLibro, idComprador, fecha, precioPagado, parteAutor, partePlataforma, pagada, direccion) VALUES
(1, 2, 3, '2026-11-26', 6.50, 5.20, 1.30, 'no', 'Av. Amazonas y Colón, Quito');

INSERT IGNORE INTO config (clave, valor) VALUES
('minVentasViernes', '5'),
('descuentoViernes', '40'),
('porcentajeAutor', '80'),
('minCalificacionesTienda', '10'),
('promedioMinimoTienda', '4'),
('diaSimulado', '-1');
-- ===== usuarios_prueba.sql =====
-- Usuarios de prueba para Tinta Libre
-- Todos tienen la clave 1234. El id lo pone MySQL solo (AUTO_INCREMENT).

INSERT IGNORE INTO usuarios (nombre, correo, clave, rol, estado) VALUES
('Lucia', 'lucia@correo.com', '1234', 'usuario', 'activo'),
('Andres', 'andres@correo.com', '1234', 'usuario', 'activo'),
('Camila', 'camila@correo.com', '1234', 'usuario', 'activo'),
('Mateo', 'mateo@correo.com', '1234', 'usuario', 'activo'),
('Valentina', 'valentina@correo.com', '1234', 'usuario', 'activo'),
('Sebastian', 'sebastian@correo.com', '1234', 'usuario', 'activo'),
('Daniela', 'daniela@correo.com', '1234', 'usuario', 'activo'),
('Jorge', 'jorge@correo.com', '1234', 'usuario', 'activo'),
('Paula', 'paula@correo.com', '1234', 'usuario', 'activo'),
('Diego', 'diego@correo.com', '1234', 'usuario', 'activo'),
('Sofia', 'sofia@correo.com', '1234', 'usuario', 'activo'),
('Gabriel', 'gabriel@correo.com', '1234', 'usuario', 'activo'),
('Mariana', 'mariana@correo.com', '1234', 'usuario', 'activo'),
('Esteban', 'esteban@correo.com', '1234', 'usuario', 'activo'),
('Isabela', 'isabela@correo.com', '1234', 'usuario', 'activo'),
('Carlos', 'carlos@correo.com', '1234', 'usuario', 'activo'),
('Fernanda', 'fernanda@correo.com', '1234', 'usuario', 'activo'),
('Ricardo', 'ricardo@correo.com', '1234', 'usuario', 'activo'),
('Gabriela', 'gabriela@correo.com', '1234', 'usuario', 'activo'),
('Martin', 'martin@correo.com', '1234', 'usuario', 'activo');

-- ===== libros_prueba.sql =====
-- Libros de prueba (autores = usuarios de prueba con id 4 al 23)
INSERT IGNORE INTO libros (id, idAutor, titulo, genero, precio, enTienda) VALUES
(4, 4, 'La casa de las mareas', 'Misterio', 9.00, 'no'),
(5, 5, 'Bajo el volcan dormido', 'Aventura', 7.50, 'no'),
(6, 6, 'Cartas desde Cuenca', 'Romance', 6.00, 'no'),
(7, 7, 'El ultimo tren a Riobamba', 'Drama', 8.00, 'no'),
(8, 8, 'Codigo Galapagos', 'Ciencia ficcion', 10.00, 'no'),
(9, 9, 'La niebla de Mindo', 'Terror', 7.00, 'no'),
(10, 10, 'Sabores de la abuela', 'Cocina', 5.50, 'no'),
(11, 11, 'El guardian del paramo', 'Fantasia', 9.50, 'no'),
(12, 12, 'Noches en La Ronda', 'Romance', 6.50, 'no'),
(13, 13, 'El caso del sombrero perdido', 'Misterio', 8.50, 'no'),
(14, 14, 'Mas alla del Chimborazo', 'Aventura', 7.00, 'no'),
(15, 15, 'Poemas para un lunes', 'Poesia', 4.50, 'no');

-- ===== capitulos_largos.sql =====
-- Capitulos largos para las obras de prueba de Tinta Libre
DELETE FROM capitulos WHERE idLibro IN (1, 2, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15);

INSERT IGNORE INTO capitulos (idLibro, numero, titulo, texto) VALUES
(1, 1, 'La llegada', 'El autobús dejó a Elena en la entrada de Puerto Cayo cuando el sol ya se escondía detrás del mar. Llevaba una sola maleta y una carta arrugada en el bolsillo: su abuelo, a quien no veía desde los ocho años, le había dejado el viejo faro del sur como herencia.

El pueblo parecía dormido. Las casas de madera tenían las ventanas cerradas y solo un perro flaco la siguió por la calle principal. En la tienda de la esquina, una señora de delantal azul la miró de arriba abajo.

—¿Usted es la nieta de don Aurelio? —preguntó sin saludar—. Nadie sube al faro desde que él se fue. Dicen que la luz se sigue prendiendo sola.

Elena sonrió por cortesía, pero sintió un frío en la espalda. Compró pan, agua y velas, y subió por el camino de piedras hasta el acantilado. El faro era más alto de lo que recordaba, blanco y descascarado, con una puerta de hierro oxidado.

Adentro olía a sal y a papel viejo. Sobre la mesa de la cocina había una taza de café a medio tomar y un cuaderno abierto. La última página tenía una sola frase escrita con la letra temblorosa de su abuelo: «Si estás leyendo esto, no apagues la luz».'),

(1, 2, 'La tormenta', 'Esa misma noche el cielo se volvió negro. El viento golpeaba las ventanas como si quisiera entrar, y las olas reventaban contra las rocas con un ruido de cañones. Elena encendió las velas y se sentó a leer el cuaderno de su abuelo.

Eran anotaciones de muchos años: fechas, nombres de barcos, horas exactas. Al lado de cada barco había una cruz o un círculo. Las cruces eran los que se habían hundido. Los círculos, los que habían llegado a puerto. En los últimos meses solo había círculos.

A las doce en punto, la luz del faro se encendió sola. Elena subió corriendo los ciento veinte escalones de la torre. Arriba no había nadie, pero la lámpara giraba y en el piso había huellas mojadas, como de alguien que acababa de salir del mar.

Desde la ventana vio un barco pesquero luchando contra las olas, muy cerca de las rocas. Sin pensarlo, tomó la manivela de emergencia y movió el haz de luz hacia la entrada segura de la bahía, tal como lo explicaba el cuaderno. El barco giró a tiempo.

Cuando amaneció, la tormenta se había ido. En la playa, un pescador levantaba la mano hacia el faro, agradecido. Elena abrió el cuaderno y, con su propia letra, dibujó un círculo.'),

(2, 1, 'La primera carta', 'Martina encontró la primera carta debajo de la puerta un lunes de lluvia. El sobre no tenía remitente, solo su nombre escrito con tinta azul y una letra inclinada, elegante, de esas que ya nadie usa.

«Te vi en la biblioteca leyendo poesía con los audífonos puestos. Te reías sola con un libro de Neruda, como si el poema te hubiera contado un chiste. Desde ese día no dejo de pensar en qué verso te hizo reír», decía.

Martina leyó la carta tres veces. Pensó en sus compañeros de la universidad, en el chico de la cafetería, en el bibliotecario de lentes grandes. Ninguno parecía capaz de escribir así. Esa noche no pudo dormir.

Al día siguiente fue a la biblioteca y dejó una nota dentro del mismo libro de Neruda, en la página del poema que la había hecho reír: «Fue el verso de los pies descalzos. ¿Quién eres?».

Pasó una semana sin respuesta. Martina empezó a ir todas las tardes, a la misma mesa, con el mismo libro. El viernes, al abrirlo, encontró un papel doblado con una sola línea: «Alguien que también se ríe con los poemas. El lunes te escribo de nuevo».'),

(2, 2, 'El regreso', 'Las cartas siguieron llegando durante todo el semestre. Hablaban de libros, de canciones viejas, de la ciudad cuando llueve. Martina respondía dejando notas en la biblioteca, y poco a poco sintió que conocía a esa persona mejor que a mucha gente con la que hablaba todos los días.

Un día la carta fue distinta. «Me voy a estudiar fuera del país por un año. No quería irme sin que supieras que estas cartas fueron lo más bonito que escribí en mi vida. Si algún día vuelves a reírte con un poema, acuérdate de mí».

Martina corrió a la biblioteca, pero ya era tarde. Solo encontró al bibliotecario guardando libros, quien le entregó un sobre más grueso que los demás. Adentro había una foto de la mesa donde ella siempre se sentaba, tomada desde lejos, y una dirección en otra ciudad.

Durante ese año, Martina escribió una carta cada semana y la mandó por correo. Nunca recibió respuesta, y muchas veces pensó en dejar de escribir.

El primer lunes de lluvia del año siguiente, alguien tocó su puerta. Era un chico de chompa mojada con un libro de Neruda en la mano. Antes de que ella dijera algo, él abrió el libro en el poema de los pies descalzos y, por primera vez, se rieron juntos.'),

(4, 1, 'La herencia', 'Marina recibió la noticia por teléfono: su tía Rosa había muerto y le había dejado la casa de las mareas, una construcción antigua frente al mar en Salinas. Marina no la visitaba desde niña, pero recordaba el olor a madera húmeda y el sonido del agua golpeando los pilotes.

Cuando llegó, el abogado le entregó un manojo de llaves y una advertencia extraña: «Su tía pidió que nunca abra la puerta del ático cuando la marea esté alta».

Marina se rio. Pensó que su tía siempre había sido un poco excéntrica. Recorrió la casa: muebles cubiertos con sábanas, cuadros de barcos, relojes detenidos a la misma hora, las seis y diez. En la cocina encontró una tabla de mareas pegada en la pared, con anotaciones a mano hasta el día anterior a la muerte de Rosa.

Por la tarde se sentó en el balcón a ver el atardecer. El mar subía despacio, cubriendo la arena y acercándose a la casa. Cuando el agua llegó a los pilotes, todos los relojes empezaron a sonar al mismo tiempo, aunque ninguno tenía cuerda.

Marina entró corriendo. El sonido venía de arriba, de la puerta del ático, que temblaba como si alguien la empujara desde adentro.'),

(4, 2, 'Pasos en el ático', 'Marina no abrió la puerta esa noche. Se quedó despierta en la sala, con la luz encendida, escuchando pasos lentos que iban y venían sobre su cabeza. Los pasos se detuvieron justo cuando la marea empezó a bajar, a las seis y diez de la mañana.

Con la luz del día, se armó de valor y subió. El ático estaba vacío, salvo por un baúl de madera y una ventana redonda que daba al mar. En el piso había arena mojada, aunque la ventana estaba cerrada desde hacía años.

Dentro del baúl encontró cartas antiguas y una foto de una mujer joven abrazada a un marinero. Atrás decía: «Rosa y Tomás, 1975». Las cartas contaban una historia de amor interrumpida: Tomás había salido a pescar una tarde de marea alta y nunca regresó. Rosa lo esperó toda la vida.

La última carta era de Rosa, escrita pocos días antes de morir: «Cada noche de marea alta él vuelve a buscarme. Yo ya estoy lista para irme con él. Marina, cuida la casa, pero no tengas miedo. Él solo quiere que alguien lo recuerde».

Esa noche, cuando la marea subió, Marina abrió la puerta del ático. No vio a nadie, pero sintió una brisa tibia y escuchó, muy bajito, dos voces que se reían juntas. Los relojes volvieron a caminar.'),

(5, 1, 'El campamento', 'Andrés, Valeria, Kevin, Sofía y Mateo llevaban meses planeando el viaje. La idea era acampar al pie del volcán Cotopaxi el fin de semana largo, subir hasta el refugio y tomar la mejor foto del amanecer. Habían revisado el clima, las mochilas y hasta la lista de canciones para el camino.

Llegaron al parque nacional a media tarde. El viento era tan frío que cortaba la cara, pero el paisaje valía la pena: el volcán parecía un cono perfecto de nieve, rodeado de páramo amarillo y caballos salvajes que corrían a lo lejos.

Armaron las carpas cerca de una laguna. Kevin, que siempre se hacía el valiente, contó historias de miedo mientras cocinaban fideos en una olla pequeña. Sofía se reía, pero no dejaba de mirar la cima, donde una nube gris se había quedado quieta.

—Es normal —dijo Andrés, que había estudiado geología—. El volcán siempre echa un poco de vapor. No pasa nada.

Antes de dormir, Mateo notó algo raro: el agua de la laguna estaba tibia, aunque afuera la temperatura bajaba de cero. No dijo nada para no asustar a los demás. Se metió en su saco de dormir, pero tardó mucho en cerrar los ojos.'),

(5, 2, 'El temblor', 'A medianoche la tierra se movió. Primero fue una vibración suave, como un camión pasando cerca. Luego un sacudón fuerte que tumbó la olla y despertó a todos. Valeria salió de la carpa gritando y señaló hacia arriba: la nube gris sobre el volcán ahora brillaba de color naranja.

—¡Hay que irnos ya! —gritó Andrés—. ¡Dejen las carpas, solo lleven agua y linternas!

Corrieron hacia el auto, pero el camino de tierra se había llenado de piedras sueltas. Kevin, que antes se burlaba de todo, fue el primero en ponerse a mover rocas con las manos. Entre los cinco despejaron el paso mientras la tierra seguía temblando.

Sofía manejó despacio, con las luces altas, mientras Mateo llamaba al número de emergencias del parque. Una guardaparque les contestó con voz tranquila: era una actividad menor, pero hacían bien en bajar. Les indicó la ruta más segura hacia el pueblo.

Llegaron a Machachi cuando empezaba a amanecer. Se sentaron en la plaza, temblando de frío y de nervios, con chocolate caliente en las manos. Desde ahí el volcán se veía tranquilo otra vez, pintado de rosado por el sol. Valeria sacó la cámara y, al final, tomaron la foto del amanecer que tanto querían.'),

(6, 1, 'Primera carta', 'Querida Ana:

Te escribo desde una cafetería frente al río Tomebamba. Llegué a Cuenca hace tres días para empezar el trabajo en el museo y todavía me pierdo entre las calles empedradas. Todo aquí es precioso: las cúpulas azules de la catedral, los balcones con flores, la gente que saluda aunque no te conozca.

Pero cada cosa bonita que veo me hace pensar en ti. Ayer caminé por el puente roto y pensé en lo mucho que te gustaría tomar fotos ahí. Hoy probé un mote pillo y me acordé de cuando cocinamos juntos y quemamos el arroz.

Sé que nos despedimos con una pelea tonta en el terminal, y que dijimos cosas que no sentíamos. Yo no quería irme sin arreglarlo, pero el bus salía y no supe qué decir. Ahora tengo cuatrocientos kilómetros de distancia y muchas palabras guardadas.

No te escribo por mensaje porque quiero que esto dure más que una notificación. Quiero que puedas guardar esta carta en un cajón y leerla cuando quieras.

Cuenca está preciosa, Ana, pero sin ti le falta color. Si algún día quieres venir, aquí te espero.

Con cariño,
Diego'),

(6, 2, 'La respuesta', 'Ana tardó un mes en responder. Diego había perdido la esperanza y ya ni revisaba el buzón del edificio. Un viernes, al volver del museo, la portera le entregó un sobre amarillo con una flor seca pegada en la esquina.

«Diego: leí tu carta muchas veces. La primera vez lloré, la segunda me enojé y la tercera me reí con lo del arroz quemado. Tardé en responder porque no quería escribirte algo bonito solo por escribirlo. Quería estar segura de lo que siento».

La carta seguía por dos páginas. Ana le contaba que había conseguido una beca para estudiar fotografía, que había pensado mucho en la pelea del terminal y que también se arrepentía de lo que dijo. Al final había una línea subrayada dos veces: «Ya compré el pasaje. Llego el sábado a las diez».

Diego leyó la fecha y se dio cuenta de que el sábado era al día siguiente. No durmió en toda la noche. Limpió el departamento, compró flores y practicó frente al espejo lo que le iba a decir.

A las diez en punto, el bus llegó al terminal. Ana bajó con una mochila y una cámara colgada al cuello. Diego olvidó todo lo que había practicado. Solo la abrazó, y por primera vez en mucho tiempo, las palabras no hicieron falta.'),

(7, 1, 'La estación', 'El tren salía a las seis de la mañana de la estación de Durán, y Tomás llegó a las seis y un minuto. Corrió por el andén con la mochila rebotando en la espalda, gritando que lo esperaran, pero el último vagón ya empezaba a moverse.

Tomás tenía diecinueve años y un motivo urgente para llegar a Riobamba: su padre, a quien no hablaba desde hacía dos años, estaba enfermo en el hospital. Su hermana lo había llamado la noche anterior. «Si no vienes ahora, tal vez no llegues», le había dicho.

En la puerta del último vagón, un señor mayor con sombrero le extendió la mano. Tomás saltó, se agarró y cayó adentro, respirando con dificultad. Cuando se levantó para agradecer, el señor ya no estaba en la puerta.

Buscó un asiento. El vagón era antiguo, de madera, con lámparas amarillas y ventanas que se abrían hacia arriba. Por fuera pasaban los cañaverales y, a lo lejos, se veían las primeras montañas.

Tomás sacó el celular para avisar a su hermana que iba en camino, pero no había señal. Se apoyó en la ventana, cerró los ojos y empezó a pensar en todo lo que quería decirle a su padre y nunca se había atrevido a decir.'),

(7, 2, 'El vagón vacío', 'Cuando Tomás abrió los ojos, el tren subía por la Nariz del Diablo, esa montaña donde las vías van en zigzag. Recién entonces notó que estaba solo en el vagón. Ni pasajeros, ni maletas, ni el señor del sombrero que lo había ayudado a subir.

Caminó hacia el vagón de adelante, pero la puerta estaba cerrada. A través del vidrio vio a la gente conversando, comiendo y tomando fotos del paisaje, como si nada. Tocó el vidrio, pero nadie volteó a verlo.

Volvió a su asiento con el corazón acelerado. Sobre la mesa había aparecido un cuaderno viejo. Lo abrió y reconoció la letra: era de su padre. Eran páginas de un diario de cuando era joven y trabajaba en ese mismo tren como ayudante del maquinista. En una hoja había escrito: «Algún día voy a traer a mi hijo a ver este paisaje».

Tomás lloró por primera vez en mucho tiempo. Entendió que su padre también había tenido sueños, miedos y cosas que no supo decir.

Al llegar a Riobamba, el vagón estaba lleno de gente otra vez. Tomás corrió al hospital con el cuaderno en la mano. Su padre estaba despierto. Antes de que pudiera hablar, Tomás abrió el cuaderno en esa página y le dijo: «Ya vine. Ahora llévame tú a ver el paisaje».'),

(8, 1, 'La señal', 'La doctora Camila Andrade trabajaba en una estación científica en la isla Isabela, en Galápagos, estudiando las corrientes marinas. Su rutina era tranquila: revisar sensores, tomar muestras de agua y ver a las iguanas tomar sol sobre las rocas negras.

Una madrugada, el radar de la estación captó una señal extraña. No era de un barco ni de un avión. Era un patrón de pulsos que se repetía cada once minutos, siempre desde el mismo punto: una pequeña isla deshabitada a pocos kilómetros de ahí.

Camila pensó que era una falla del equipo. Reinició todo, cambió las antenas y revisó los cables. La señal seguía ahí. Grabó los pulsos y los pasó a la computadora. Al ordenarlos, descubrió que formaban una secuencia matemática: los números primos, uno detrás de otro.

—Esto no lo hace la naturaleza —le dijo por videollamada a su colega Esteban, un ingeniero de Quito—. Alguien está mandando un mensaje.

Esteban le pidió que no fuera sola, pero el próximo bote de apoyo llegaba en dos semanas. Esa noche, Camila preparó una mochila con linterna, agua, una radio y su libreta de notas. Al amanecer, tomó el bote pequeño de la estación y navegó hacia la isla de la señal.'),

(8, 2, 'El laboratorio', 'La isla era un pedazo de lava seca, sin árboles ni animales. Camila caminó siguiendo el detector portátil, que pitaba cada vez más rápido. En el centro de la isla, medio enterrada en la arena, encontró una puerta de metal con un teclado numérico.

Probó lo más lógico: los primeros números primos. 2, 3, 5, 7, 11. La puerta se abrió con un silbido y una escalera bajó hacia la oscuridad. Encendió la linterna y bajó.

Abajo había un laboratorio abandonado, con computadoras antiguas cubiertas de polvo. En una pared, un letrero decía: «Proyecto Galápagos, 1989. Estación de monitoreo climático». En la pantalla principal, un programa seguía funcionando después de más de treinta años, enviando la misma señal automática.

Camila revisó los archivos. Los científicos de ese tiempo habían descubierto que las corrientes marinas estaban cambiando y que eso afectaría a las especies de las islas. Habían dejado la señal encendida para que alguien, algún día, encontrara sus datos y continuara el trabajo.

Camila copió toda la información en su disco duro. Antes de irse, escribió un nuevo mensaje en la computadora: «Recibido. Seguimos cuidando las islas. C. A., 2026». Luego apagó la señal, porque por fin alguien la había escuchado.'),

(9, 1, 'El sendero', 'El grupo de turistas llegó a Mindo un jueves por la tarde. Eran seis personas de distintas ciudades que no se conocían entre sí: una pareja de recién casados, dos estudiantes, un fotógrafo de aves y Daniela, una periodista que estaba escribiendo un artículo sobre el bosque nublado.

La guía, doña Carmen, los recibió con una sonrisa y una regla que repitió tres veces: «Nadie entra al sendero de las cascadas después de las cinco de la tarde. Ni con linterna, ni acompañado. Nadie».

Los estudiantes se rieron. El fotógrafo preguntó por qué. Doña Carmen solo dijo que la niebla de la tarde era peligrosa y que la gente se perdía. Pero Daniela notó que, al decirlo, la guía se persignó y miró hacia los árboles.

Esa tarde recorrieron el mariposario y vieron colibríes de todos los colores. Todo era hermoso y tranquilo. A las cuatro y media, el fotógrafo dijo que quería quedarse un rato más para fotografiar un gallo de la peña.

A las cinco en punto la niebla bajó de golpe, tan espesa que no se veían ni las manos. Cuando la niebla se fue, el fotógrafo ya no estaba. Solo quedaba su cámara en el suelo, todavía encendida, con la última foto en la pantalla: unas luces blancas flotando entre los árboles.'),

(9, 2, 'Las luces', 'Daniela no pudo dormir. Miró la foto de la cámara una y otra vez. Las luces no parecían linternas: eran redondas, del tamaño de una mano, y estaban ordenadas en fila, como si caminaran.

A las cinco y media de la mañana, antes de que la guía despertara, Daniela convenció a los dos estudiantes de buscar al fotógrafo. Llevaron linternas, cuerda y un silbato. Entraron al sendero mientras todavía estaba oscuro.

Encontraron huellas de botas que se salían del camino y se metían en el bosque. Las siguieron hasta una cascada pequeña. Ahí, sentado en una piedra, estaba el fotógrafo, empapado y con la mirada perdida. Cuando los vio, solo repetía: «Me estaban guiando. Me estaban guiando».

En ese momento, las luces aparecieron otra vez entre los árboles. Los estudiantes gritaron, pero Daniela se quedó quieta. Al acercarse vio la verdad: eran cientos de luciérnagas gigantes que salían con la niebla. El fotógrafo, desorientado, las había seguido pensando que eran personas.

Doña Carmen los encontró al amanecer. Les explicó que la regla existía porque mucha gente se perdía siguiendo esas luces. «No son fantasmas», dijo, «pero el bosque sí es peligroso». Daniela cambió el título de su artículo: «Las luces de Mindo: el misterio que cuida el bosque».'),

(10, 1, 'El locro', 'Mi abuela Teresa decía que el locro de papas no se cocina con prisa, se cocina con paciencia. Cada domingo, desde que tengo memoria, la casa de Ambato se llenaba con el olor de la cebolla blanca friéndose en mantequilla con achiote.

Ella me enseñó la receta cuando yo tenía doce años. Primero, pelar las papas: unas para que se deshagan y den espesor, otras para que queden en pedazos. Después, el refrito: cebolla, ajo, comino y un poco de achiote para que tome ese color dorado.

—La papa tiene que llorar —me decía, mientras aplastaba algunas con la cuchara de palo—. Si no llora, el locro queda aguado.

Al final se agregaba la leche y el queso fresco en cubitos, que se derretía apenas tocaba la sopa caliente. Se servía con aguacate en rodajas y un poco de ají de tomate de árbol que ella misma preparaba en la licuadora vieja.

Hoy la abuela ya no está, pero sigo haciendo el locro cada domingo. A veces me sale aguado y me río, porque sé que ella me diría que tuve prisa. Este libro es para guardar sus recetas, y también sus palabras, porque en su cocina cada plato venía con una historia.'),

(10, 2, 'La colada morada', 'Cada noviembre, para el Día de los Difuntos, la cocina de mi abuela se convertía en un laboratorio. La colada morada no era solo una bebida: era una tradición que unía a toda la familia durante dos días completos.

El primer día se preparaban las frutas. Mortiños, moras, frutillas, piña y babaco, todas lavadas y picadas por los nietos más pequeños. Los grandes se encargaban de las especias: canela, clavo de olor, pimienta dulce, hierbaluisa, cedrón y hojas de naranja. El olor llegaba hasta la calle.

El segundo día se cocinaba la harina de maíz morado en una olla enorme, moviendo sin parar para que no se pegara. Mi abuela decía que el que dejaba de mover tenía que lavar todos los platos, así que nadie se distraía.

Mientras tanto, mi mamá y mis tías hacían las guaguas de pan, decoradas con mermelada y azúcar de colores. Cada uno decoraba la suya con su nombre, y la abuela siempre hacía una guagua extra para los vecinos.

Lo más bonito no era el sabor, sino el momento. Toda la familia sentada en la mesa, con la colada caliente, recordando a los que ya no estaban. La abuela decía que mientras se siga cocinando la colada, nadie se olvida de nadie. Por eso escribo esto: para que nunca se pierda.'),

(11, 1, 'El viento frío', 'En el páramo del Cajas, donde las lagunas parecen espejos y el viento silba entre los pajonales, vive un guardián que nadie ha visto de cerca. Los pastores lo llaman el Taita del Páramo y dicen que solo aparece cuando baja la niebla.

Lucas tenía quince años y no creía en esas historias. Había subido con su escuela a una excursión, pero se alejó del grupo para fotografiar una laguna. Cuando quiso volver, la niebla ya había cubierto todo. No veía el camino, ni a sus compañeros, ni siquiera sus propios pies.

Gritó, pero el viento se llevaba su voz. El frío empezó a meterse en sus huesos. Se sentó junto a una roca, abrazándose las rodillas, y por primera vez tuvo miedo de verdad.

Entonces escuchó pasos. Pesados, lentos, que hacían crujir la paja. Entre la niebla apareció una figura alta, cubierta con un poncho que parecía hecho de musgo y hojas. No se le veía la cara, solo dos luces suaves donde deberían estar los ojos.

—Estás lejos de tu camino, niño de la ciudad —dijo una voz grave que parecía salir de la montaña—. El páramo no regala nada. Si quieres volver, tendrás que darme algo a cambio.'),

(11, 2, 'El trato', 'Lucas temblaba tanto que casi no podía hablar. Revisó sus bolsillos: tenía el celular sin batería, una barra de chocolate y la bufanda de lana que su abuela le había tejido. Le ofreció el celular primero.

El guardián negó con la cabeza. —Esa piedra que brilla no sirve aquí arriba.

Le ofreció el chocolate. El guardián volvió a negar. Entonces Lucas, con mucho dolor, se quitó la bufanda. Era lo único que lo protegía del frío, pero también era lo más valioso que tenía, porque su abuela la había hecho con sus propias manos antes de enfermarse.

El guardián tomó la bufanda con cuidado, como si fuera un tesoro. —Esto sí tiene valor —dijo—. Está hecho con cariño, y el cariño es lo único que calienta de verdad en el páramo.

Señaló hacia la niebla y apareció un sendero de piedras blancas que brillaban levemente. Lucas caminó por él sin mirar atrás. A los pocos minutos escuchó las voces de su profesor y sus compañeros llamándolo.

Cuando llegó a casa, le contó todo a su abuela. Ella sonrió y le dijo que ese mismo guardián la había ayudado a ella cuando era niña. Al día siguiente, Lucas encontró su bufanda doblada en la puerta, con una pequeña flor de chuquiragua encima.'),

(12, 1, 'La guitarra', 'Valeria se mudó a un departamento pequeño en la calle La Ronda, en el centro histórico de Quito, para estar cerca de la universidad. El lugar era antiguo, con paredes gruesas, un balcón de madera y vista a la calle empedrada llena de faroles.

La primera noche no pudo dormir por los nervios de la mudanza. A las once en punto escuchó una guitarra. Alguien tocaba un pasillo, una canción triste y hermosa que su abuelo solía cantar. La música entraba por la ventana como si estuviera dentro del cuarto.

La segunda noche pasó lo mismo, a la misma hora. Y la tercera. Siempre un pasillo diferente, siempre con la misma voz suave que cantaba sobre amores lejanos y ciudades de montaña.

Valeria empezó a esperar ese momento. Preparaba un té, apagaba la luz y se sentaba junto a la ventana a escuchar. Se aprendió algunas letras y las tarareaba de día mientras estudiaba.

Una noche, la música se detuvo a la mitad de una canción. Valeria esperó, pero no continuó. Preocupada, salió al balcón por primera vez y miró hacia la calle. Fue entonces cuando vio que en el balcón de enfrente, a pocos metros, había un chico con una guitarra que la estaba mirando.'),

(12, 2, 'El balcón', 'El chico del balcón se llamaba Sebastián. Estudiaba música en el conservatorio y vivía con su abuelo, un viejo cantante de pasillos que había perdido la voz por la edad. Cada noche, Sebastián tocaba las canciones favoritas de su abuelo para ayudarlo a dormir.

—Perdón si te molesto —le dijo esa noche, con vergüenza—. Me detuve porque te vi en la ventana y me puse nervioso.

Valeria se rió y le confesó que esperaba su música todas las noches. Le contó que su abuelo también cantaba pasillos y que escucharlo la hacía sentir en casa. Hablaron de balcón a balcón hasta la una de la mañana.

Desde entonces, las noches cambiaron. Sebastián tocaba y Valeria cantaba con él desde su balcón. Los vecinos empezaron a salir a escuchar. Algunos turistas que pasaban por La Ronda se detenían a aplaudir.

Un sábado, el abuelo de Sebastián salió también al balcón. No podía cantar, pero movía los labios siguiendo cada palabra, con los ojos llenos de lágrimas. Al terminar, levantó la mano y saludó a Valeria.

Meses después, Valeria y Sebastián dieron su primer concierto juntos en un café de la misma calle. La última canción la dedicaron a sus abuelos, los que les enseñaron que la música es la forma más bonita de recordar.'),

(13, 1, 'El sombrero', 'La feria de Montecristi era el evento más importante del año. Artesanos de toda la provincia de Manabí llegaban a mostrar sus mejores sombreros de paja toquilla, esos que se tejen a mano durante meses y que se venden en todo el mundo.

El alcalde, don Rodrigo, tenía el sombrero más famoso de todos: un superfino tejido por la maestra Julia, tan delicado que podía doblarse y pasar por un anillo. Lo usaba solo una vez al año, en la inauguración de la feria.

Esa mañana, el alcalde subió a la tarima, dio su discurso y dejó el sombrero sobre una mesa para la foto oficial. Hubo música, aplausos y un pequeño apagón de luz que duró apenas unos segundos. Cuando la luz volvió, el sombrero ya no estaba.

Se armó un escándalo. La policía cerró las salidas de la plaza y empezó a revisar a todos. El alcalde estaba furioso, la maestra Julia lloraba y los periodistas tomaban fotos sin parar.

Entre la multitud estaba Gabriel, un estudiante de periodismo que había ido a cubrir la feria para su universidad. Mientras todos gritaban, él se fijó en un detalle que nadie más notó: en la mesa donde estaba el sombrero, había quedado un hilo de paja muy fino, pegado con cera de vela.'),

(13, 2, 'Los sospechosos', 'Gabriel le contó lo del hilo al inspector Paredes, quien al principio no le hizo caso. Pero cuando el estudiante le mostró que la cera era de las velas que solo se usaban en la carpa de los artesanos, el inspector decidió escucharlo.

Había tres sospechosos que estuvieron cerca de la mesa durante el apagón. El primero era Ernesto, un comerciante que había querido comprar el sombrero varias veces. El segundo, Lucía, la asistente del alcalde, que se encargaba de cuidarlo. La tercera, la propia maestra Julia.

Los tres mintieron en algo. Ernesto dijo que estaba en el baño, pero alguien lo vio en la tarima. Lucía dijo que nunca soltó el sombrero, pero en las fotos aparecía con las manos vacías. Y Julia dijo que no se había acercado a la mesa, pero tenía cera en los dedos.

Gabriel pidió hablar a solas con Julia. Ella terminó confesando: no lo había robado, lo había escondido. El alcalde nunca le había pagado por el sombrero, y ella quería que todos supieran que era su trabajo, no un adorno del político.

El sombrero apareció dentro de una canasta en la carpa de artesanos. El alcalde, avergonzado frente a los periodistas, pagó la deuda en público. Gabriel publicó la historia y ganó su primer premio de periodismo. Y Julia, por primera vez, firmó su obra con su nombre.'),

(14, 1, 'La subida', 'Fernanda había soñado con subir el Chimborazo desde que su papá le dijo que su cumbre es el punto más cercano al sol en todo el planeta. A los veintiséis años, después de dos años de entrenamiento, por fin estaba en el refugio Whymper, a cinco mil metros de altura, lista para intentarlo.

El guía, don Ricardo, era un hombre de pocas palabras que había subido la montaña más de cien veces. Revisó el equipo de Fernanda con cuidado: crampones, piolet, casco, linterna frontal y tres capas de ropa.

—La montaña decide si subes o no —le dijo—. Nosotros solo pedimos permiso.

Salieron a las once de la noche, porque la nieve está más firme con el frío. Cada paso era una lucha. El aire tenía tan poco oxígeno que Fernanda debía respirar tres veces antes de mover un pie. Le dolía la cabeza y sentía las manos congeladas a pesar de los guantes.

A las tres de la mañana quiso rendirse. Se sentó en la nieve y le dijo al guía que no podía más. Don Ricardo se sentó a su lado en silencio, apagó su linterna y le pidió que mirara hacia arriba. El cielo estaba lleno de estrellas, más de las que había visto en su vida. Fernanda respiró profundo y se puso de pie.'),

(14, 2, 'La cumbre', 'Las últimas horas fueron las más difíciles. El viento soplaba con fuerza y una grieta en el glaciar los obligó a dar un largo rodeo. Fernanda ya no pensaba en la cumbre: solo pensaba en el siguiente paso, y luego en el siguiente.

Don Ricardo iba adelante, abriendo camino en la nieve. De vez en cuando volteaba y le hacía una señal con el pulgar. Ella respondía igual, aunque cada vez le costaba más levantar la mano.

A las seis y cuarto de la mañana, el cielo empezó a aclarar. El horizonte se pintó de naranja, luego de rosado y finalmente de dorado. Cuando llegaron a la cumbre Whymper, a 6263 metros, el sol salió justo por encima de un mar de nubes que cubría todo el país.

Fernanda lloró sin poder evitarlo. Desde ahí se veían otros volcanes asomando entre las nubes: el Cotopaxi, el Tungurahua, el Altar. Sacó de su chaqueta una foto de su papá, que había fallecido el año anterior, y la sostuvo frente al sol.

—Lo logramos, pa —dijo en voz baja—. Estamos más cerca del sol que nadie.

Bajaron con cuidado, porque don Ricardo siempre decía que la cumbre es solo la mitad del camino. Esa noche, en el refugio, Fernanda escribió en su diario: «La montaña me dio permiso. Y yo aprendí que rendirse también es una decisión que se puede cambiar».'),

(15, 1, 'Lunes', 'El lunes llega sin permiso,
como el café que se enfría
mientras busco las llaves
que siempre están en el último bolsillo.

Llega con la alarma gritando,
con el bus lleno de caras dormidas,
con la lista de pendientes
que el domingo prometí empezar.

El lunes no tiene la culpa,
lo sé, pobre lunes.
Le tocó ser el primero,
el que abre la puerta de la semana
y recibe todos los reclamos.

Pero hoy lo miré diferente.
Vi el sol entrando por la ventana del aula,
la risa de mi amiga en el pasillo,
el pan caliente de la tienda de la esquina.

Y pensé que tal vez el lunes
no es un castigo,
sino una hoja en blanco
que todavía no sabe
lo que vamos a escribir en ella.'),

(15, 2, 'Martes', 'El martes ya no duele tanto,
ya se aprendió el camino.
Los pies saben dónde pisar
y el corazón no se asusta
con cada notificación.

El martes es un día callado,
nadie lo espera ni lo odia.
No tiene la fama del viernes
ni el drama del lunes.
Solo pasa, tranquilo,
como un amigo que no necesita hablar.

En martes se terminan los libros,
se responden los mensajes olvidados,
se cocina sin prisa
y se llama a la abuela
solo para escuchar su voz.

Quizás la vida no está
en los días importantes,
sino en estos martes sencillos
donde nada pasa
y, sin embargo,
todo está bien.

Por eso hoy le escribo al martes,
para darle las gracias
por ser el día
que sostiene a la semana
sin pedir nada a cambio.');

-- ===== votos_prueba.sql =====
-- Votos de los usuarios de prueba (id 4 al 23) a otras obras
-- Nadie vota su propio libro. INSERT IGNORE salta los votos que ya existan.
INSERT IGNORE INTO calificaciones (idLibro, idUsuario, estrellas) VALUES
(1, 4, 4),
(1, 5, 5),
(1, 6, 5),
(1, 8, 4),
(1, 9, 5),
(1, 12, 4),
(1, 13, 5),
(1, 14, 4),
(1, 16, 4),
(1, 17, 4),
(1, 18, 5),
(1, 20, 4),
(2, 4, 4),
(2, 5, 4),
(2, 7, 3),
(2, 11, 4),
(2, 12, 4),
(2, 16, 3),
(2, 21, 4),
(2, 23, 3),
(4, 5, 5),
(4, 6, 5),
(4, 8, 5),
(4, 10, 5),
(4, 11, 5),
(4, 13, 5),
(4, 14, 5),
(4, 16, 5),
(4, 18, 5),
(4, 22, 5),
(4, 23, 5),
(5, 7, 4),
(5, 10, 3),
(5, 14, 4),
(5, 19, 4),
(5, 20, 3),
(5, 21, 3),
(6, 4, 4),
(6, 5, 4),
(6, 9, 5),
(6, 10, 4),
(6, 13, 4),
(6, 14, 4),
(6, 15, 4),
(6, 18, 5),
(6, 20, 4),
(6, 23, 5),
(7, 5, 4),
(7, 6, 5),
(7, 9, 4),
(7, 12, 5),
(7, 14, 5),
(7, 15, 5),
(7, 19, 4),
(7, 20, 5),
(7, 23, 4),
(8, 5, 4),
(8, 6, 5),
(8, 9, 4),
(8, 11, 5),
(8, 12, 5),
(8, 14, 5),
(8, 17, 5),
(8, 18, 5),
(8, 19, 5),
(8, 20, 5),
(8, 21, 5),
(8, 23, 4),
(9, 4, 3),
(9, 8, 4),
(9, 10, 3),
(9, 12, 2),
(9, 21, 3),
(10, 4, 5),
(10, 8, 5),
(10, 16, 3),
(10, 18, 4),
(11, 5, 4),
(11, 10, 5),
(11, 12, 4),
(11, 17, 4),
(11, 18, 4),
(11, 19, 4),
(11, 20, 4),
(11, 21, 4),
(11, 22, 5),
(11, 23, 4),
(12, 4, 3),
(12, 5, 4),
(12, 7, 4),
(12, 8, 5),
(12, 14, 5),
(12, 16, 3),
(12, 23, 4),
(13, 7, 3),
(13, 11, 2),
(13, 16, 3),
(13, 18, 2),
(13, 20, 3),
(13, 21, 3),
(14, 6, 4),
(14, 7, 4),
(14, 12, 5),
(14, 15, 4),
(14, 16, 5),
(14, 18, 4),
(14, 20, 4),
(14, 21, 5),
(15, 9, 3),
(15, 16, 2),
(15, 21, 3);

-- ===== palabras_prohibidas.sql =====
-- 100 palabras prohibidas para Tinta Libre
-- INSERT IGNORE: si una ya existe (tonto, idiota...), la salta sin dar error
INSERT IGNORE INTO palabras (palabra) VALUES
('estupido'),
('estupida'),
('estúpido'),
('estúpida'),
('imbecil'),
('imbécil'),
('tonta'),
('tarado'),
('tarada'),
('pendejo'),
('pendeja'),
('cabron'),
('cabrón'),
('cabrona'),
('mierda'),
('mierdero'),
('carajo'),
('coño'),
('joder'),
('jodido'),
('jodida'),
('hijueputa'),
('hijoeputa'),
('hijo de puta'),
('hija de puta'),
('puta'),
('putamadre'),
('puta madre'),
('malparido'),
('malparida'),
('gonorrea'),
('maricon'),
('maricón'),
('marica'),
('verga'),
('mamaverga'),
('vergazo'),
('huevon'),
('huevón'),
('huevona'),
('guevon'),
('cojudo'),
('cojuda'),
('chucha'),
('conchatumadre'),
('concha de tu madre'),
('gilipollas'),
('pajero'),
('pajera'),
('culero'),
('culera'),
('culiado'),
('culiao'),
('cagada'),
('cagon'),
('cagón'),
('mamon'),
('mamón'),
('mamona'),
('baboso'),
('babosa'),
('retrasado mental'),
('subnormal'),
('mongolico'),
('mongólico'),
('zopenco'),
('zoquete'),
('energumeno'),
('energúmeno'),
('desgraciado'),
('desgraciada'),
('lameculos'),
('chupamedias'),
('sinverguenza'),
('sinvergüenza'),
('basura humana'),
('escoria'),
('cerdo asqueroso'),
('pelotudo'),
('pelotuda'),
('boludo'),
('boluda'),
('mamada'),
('puñeta'),
('puñetero'),
('chingada'),
('chingado'),
('chingar'),
('pinche'),
('ojete'),
('fuck'),
('fucking'),
('shit'),
('bitch'),
('asshole'),
('bastard'),
('motherfucker'),
('dumbass'),
('cretino'),
('cretina');
