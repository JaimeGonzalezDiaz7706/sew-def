<?php
declare(strict_types=1);
require_once __DIR__ . '/php/controladorClasificaciones.php';
$controlador = new ControladorClasificaciones();
$contenidoMain = $controlador->obtenerContenidoMain();
?>
<!DOCTYPE HTML>

<html lang="es">
<head>
    <!-- Datos que describen el documento -->
    <meta charset="UTF-8" />
    <title>LaVuelta2026: Clasificaciones</title>

    <meta name="author" content="Jaime González Díaz" />
    <meta name="description" content="Documento clasificaciones del proyecto LaVuelta2026" />

    <meta name ="viewport" content ="width=device-width, initial-scale=1.0" />
    <script src="js/menu.js" defer></script>
    <script src="js/buscador.js?v=<?= filemtime(__DIR__ . '/js/buscador.js') ?>" defer></script>
    <!--Enlace a las hojas de estilo-->
    <link rel="stylesheet" type="text/css" href="estilo/estilo.css?v=<?= filemtime(__DIR__ . '/estilo/estilo.css') ?>" />
    <link rel="stylesheet" type="text/css" href="estilo/layout.css?v=<?= filemtime(__DIR__ . '/estilo/layout.css') ?>" />
    <link rel="icon" href="multimedia/FaviconProyecto.ico"/>
</head>

<body>
   <!-- contenido de clasificaciones.html  -->
    <header>
        <h1>
            <a href="index.html">LaVuelta2026</a>
        </h1>
        <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>
        <nav>
            <a href="index.html" title="Página inicial de La Vuelta 2026">Inicio</a> 
            <a href="ciclista.html" title ="Página del ciclista asignado de La Vuelta 2026">Ciclista</a> 
            <a href="equipo.html" title="Página del equipo del ciclista asignado de La Vuelta 2026">Equipo</a>
            <a href="etapa.html" title="Página de la etapa asignada de La Vuelta 2026">Etapa</a>
            <a href="meteorologia.html" title="Página de información meteorológica de La Vuelta 2026">Meteorología</a> 
            <a href="clasificaciones.php" aria-current="page" title="Página de las clasificaciones de La Vuelta 2026">Clasificaciones</a> 
            <a href="juegos.html" title ="Página de los juegos de La Vuelta 2026">Juegos</a> 
            <a href="ayuda.html" title ="Página de ayuda de La Vuelta 2026">Ayuda</a>  
        </nav>
    </header>
    <!-- Herramientas -->
    <div>
        <search aria-label="Buscador">
            <label for="busqueda"><img src="multimedia/buscador.png" alt="icono lupa" width="16" height="16" /></label>
            <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar…" />
        </search>
        <a href="php/admin.php" title="Zona de administración de La Vuelta 2026"><img src="multimedia/admin.png" alt="icono admin" width="16" height="16" /> Admin</a>
    </div>
    <nav aria-label="migas">
        <ol>
            <li>
                <a href="index.html">Inicio</a>
            </li>
            <li>
                &gt;&gt;
            </li>
            <li>
                Clasificaciones
            </li>
        </ol>
    </nav>
    <main>
        <?= $contenidoMain ?>
    </main>

    <footer>
        <p>Jaime González Díaz</p>
        <address>
            <a href="mailto:UO306054@uniovi.es">UO306054@uniovi.es</a>
        </address>
    </footer>
</body>
</html>
