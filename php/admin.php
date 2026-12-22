<?php
declare(strict_types=1);
//Cargar controladorClasificaciones.php
require_once __DIR__ . '/controladorAdmin.php';
//Crear instancia de la clase ControladorClasificaciones
$controlador = new ControladorAdmin();
//Invocar al metodo para obtener el contenido completo que se incorpora a <main> de Clasificaciones
$contenidoMain = $controlador->obtenerContenidoMain();
?>

<!DOCTYPE HTML>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>LaVuelta2026: Administración</title>

    <!-- AÑADIR 
          metadatos author y description del proyecto 
    <meta name="author" content="AÑADIR REALES">
    <meta name="description" content="AÑADIR METADATOS REALES"> -->
    <meta name="author" content="Jaime González Díaz" />
    <meta name="description" content="Documento admin del proyecto LaVuelta2026" />
    
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- COMPROBAR  
          ENLACES -->
    <link rel="icon" href="../multimedia/FaviconProyecto.ico">
    <link rel="stylesheet" type="text/css" href="../estilo/estilo.css">
    <link rel="stylesheet" type="text/css" href="../estilo/layout.css">

    <script src="../js/buscador.js" defer></script>
    <script src="../js/menu.js" defer></script>
</head>

<body>

<header>
<h1>
    <a href="../index.html">LaVuelta2026</a>
    </h1>
    <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>
    <nav>
        <a href="../index.html" title="Página inicial de La Vuelta 2026">Inicio</a>
        <a href="../ciclista.html" title="Página del ciclista asignado de La Vuelta 2026">Ciclista</a>
        <a href="../equipo.html" title="Página del equipo del ciclista asignado de La Vuelta 2026">Equipo</a>
        <a href="../etapa.html" title="Página de la etapa asignada de La Vuelta 2026">Etapa</a>
        <a href="../meteorologia.html" title="Página de información meteorológica de La Vuelta 2026">Meteorología</a>
        <a href="../clasificaciones.php" title="Página de las clasificaciones de La Vuelta 2026">Clasificaciones</a>
        <a href="../juegos.html" title="Página de los juegos de La Vuelta 2026">Juegos</a>
        <a href="../ayuda.html" title="Página de ayuda de La Vuelta 2026">Ayuda</a>
    </nav>
</header>
<!--herramientas -->
<div>
    <search aria-label="Buscador">
        <label for="busqueda"><img src="../multimedia/buscador.png" alt="icono lupa" width="16" height="16" /></label>
        <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar…" />
    </search>
    <a href="admin.php" aria-current="page" title="Zona de administración de La Vuelta 2026"><img src="../multimedia/admin.png" alt="icono admin" width="16" height="16"/>Admin</a>   
</div>
<nav aria-label="migas">
    <!-- COPIAR LAS MIGAS DEL PROYECTO 
     
    ACTUALIZAR EL ENLACE A LA PÁGINA PRINCIPAL 
        href="../index.html" 
    AÑADIR "Admin"         
    -->
    <ol>
        <li>
            <a href="../index.html">Inicio</a>
        </li>
        <li>
            &gt;&gt;
        </li>
        <li>
            Admin
        </li>   
    </ol>
</nav>

<main>
    <!--Muestra el resultado obtenido de la invocación del método obtenerContenidoMain() de la Clase ControladorClasificaciones-->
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
