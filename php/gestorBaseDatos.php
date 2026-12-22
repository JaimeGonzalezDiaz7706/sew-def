<?php
/*
- Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
- 
- Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
- base de datos en Tercera Forma Normal (3FN), la importación de datos desde
- ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
- y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
- v1 - Jaime Solís Martínez 
- v2 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);

require_once __DIR__ . '/scraper.php';

class GestorBaseDatos
{
    private string $server = "localhost";
    private string $username = "DBUSERSEW";
    private string $password = "DBPSWDSEW";
    private string $database = "lavuelta2026";
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    /* Conexión con MySQL. Para crear o borrar la BD no seleccionamos ninguna BD. */
    private function conectar(bool $usarBaseDatos = true): mysqli
    {
        if (!class_exists("mysqli")) {
            throw new Exception("La extensión mysqli de PHP no está activada.");
        }

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        if ($usarBaseDatos) {
            $conexion = new mysqli($this->server, $this->username,
                $this->password, $this->database);
        } else {
            $conexion = new mysqli($this->server, $this->username,
                $this->password);
        }

        try {
            $conexion->set_charset("utf8mb4");
            return $conexion;
        } catch (Exception $e) {
            $conexion->close();
            throw $e;
        }
    }

    /* Lee un archivo de texto. Las rutas parten de la carpeta de este PHP. */
    private function leerArchivo(string $ruta): string
    {
        if (!is_readable($ruta)) {
            throw new Exception("No se encuentra o no se puede leer " . basename($ruta) . ".");
        }

        $contenido = @file_get_contents($ruta);

        if ($contenido === false) {
            throw new Exception("No se puede leer " . basename($ruta) . ".");
        }

        // Algunos archivos de texto empiezan por un BOM UTF-8.
        if (substr($contenido, 0, 3) === "\xEF\xBB\xBF") {
            $contenido = substr($contenido, 3);
        }

        return $contenido;
    }

    private function leerScriptSQL(string $nombre): string
    {
        $contenido = $this->leerArchivo(__DIR__ . "/scripts-SQL/" . $nombre);

        // Quitamos las líneas de comentarios que tienen nuestros archivos SQL.
        $sql = "";
        foreach (explode("\n", $contenido) as $linea) {
            if (strpos(trim($linea), "--") !== 0) {
                $sql .= $linea . "\n";
            }
        }

        return trim($sql);
    }

    /* Los scripts del proyecto separan sus sentencias mediante punto y coma.
       Ejecutamos cada sentencia individualmente con query(). */
    private function ejecutarScript(mysqli $conexion, string $sql): void
    {
        $consultas = explode(";", $sql);

        foreach ($consultas as $consulta) {
            $consulta = trim($consulta);

            if ($consulta !== "") {
                $conexion->query($consulta);
            }
        }
    }

    public function crearBaseDatos(): string
    {
        $conexion = null;

        try {
            $sql = $this->leerScriptSQL("crearBD-Lavuelta2026.sql");
            $conexion = $this->conectar(false);
            $this->ejecutarScript($conexion, $sql);

            return "Base de datos creada.";
        } catch (Exception $e) {
            return "Error al crear la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    public function borrarBaseDatos(): string
    {
        $conexion = null;

        try {
            $sql = $this->leerScriptSQL("borrarBD-Lavuelta2026.sql");
            $conexion = $this->conectar(false);
            $this->ejecutarScript($conexion, $sql);

            return "Base de datos borrada.";
        } catch (Exception $e) {
            return "Error al borrar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    public function inicializarBaseDatos(): string
    {
        $conexion = null;

        try {
            $sql = $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql");
            $conexion = $this->conectar();
            $this->ejecutarScript($conexion, $sql);

            return "Base de datos reinicializada: tablas vacías.";
        } catch (Exception $e) {
            return "Error al reinicializar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                try {
                    $conexion->query("SET FOREIGN_KEY_CHECKS = 1");
                } catch (Exception $e) {
                    // Al cerrar la conexión también se descarta su configuración.
                } finally {
                    $conexion->close();
                }
            }
        }
    }

    /* IMPORTACIÓN DEL CSV DE ETAPAS */

    public function cargarCSV(): string
    {
        $conexion = null;
        $fichero = false;
        $transaccion = false;

        try {
            $fichero = @fopen(__DIR__ . "/etapas.csv", "r");

            if ($fichero === false) {
                throw new Exception("No se puede abrir etapas.csv.");
            }

            // Saltamos la cabecera, incluido el posible BOM del CSV.
            if (fgetcsv($fichero, 0, ";", '"', "") === false) {
                throw new Exception("etapas.csv está vacío.");
            }

            $conexion = $this->conectar();
            $sentencia = $conexion->prepare($this->leerScriptSQL("insertarEtapa.sql"));

            $etapa = 0;
            $fecha = "";
            $salida = "";
            $llegada = "";
            $km = 0.0;

            $sentencia->bind_param("isssd", $etapa, $fecha, $salida, $llegada, $km);

            $conexion->begin_transaction();
            $transaccion = true;
            $total = 0;

            while (($fila = fgetcsv($fichero, 0, ";", '"', "")) !== false) {
                if (count($fila) === 1 && trim((string) $fila[0]) === "") {
                    continue;
                }

                if (count($fila) < 5) {
                    throw new Exception("Hay una fila incompleta en etapas.csv.");
                }

                $etapa = (int) $fila[0];
                $fecha = $this->normalizarFecha($fila[1]);
                $salida = trim($fila[2]);
                $llegada = trim($fila[3]);

                // La distancia del CSV tiene el formato "214.3 km".
                $distancia = trim(str_replace("km", "", $fila[4]));
                $distancia = str_replace(",", ".", $distancia);

                if ($etapa < 1 || $etapa > 21 || !is_numeric($distancia)) {
                    throw new Exception("Datos incorrectos en la etapa " . $fila[0] . ".");
                }

                $km = (float) $distancia;

                if ($salida === "" || $llegada === "" || $km <= 0) {
                    throw new Exception("Datos incompletos de la etapa $etapa.");
                }

                $sentencia->execute();
                $total++;
            }

            if ($total === 0) {
                throw new Exception("No hay etapas en el CSV.");
            }

            $sentencia->close();
            $conexion->commit();
            $transaccion = false;

            return "Etapas cargadas desde el CSV: $total.";
        } catch (Exception $e) {
            if ($transaccion) {
                $conexion->rollback();
            }

            return "Error al cargar el CSV: " . $e->getMessage();
        } finally {
            if ($fichero !== false) {
                fclose($fichero);
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* IMPORTACIÓN DE EQUIPOS Y CORREDORES DEL JSON */

    public function cargarJSON(): string
    {
        $conexion = null;
        $transaccion = false;

        try {
            $contenido = $this->leerArchivo(__DIR__ . "/../js/lavuelta.json");
            $datos = json_decode($contenido, true);

            if (!is_array($datos) || !isset($datos["equipos"]) ||
                !is_array($datos["equipos"]) || count($datos["equipos"]) === 0) {
                throw new Exception("El JSON no contiene una lista de equipos válida.");
            }

            $conexion = $this->conectar();
            $insEquipo = $conexion->prepare($this->leerScriptSQL("insertarEquipo.sql"));
            $insCorredor = $conexion->prepare($this->leerScriptSQL("insertarCorredor.sql"));

            $idEquipo = 0;
            $codigo = "";
            $nombreEquipo = "";
            $dorsal = 0;
            $nombre = "";
            $nacionalidad = "";

            $insEquipo->bind_param("iss", $idEquipo, $codigo, $nombreEquipo);
            $insCorredor->bind_param("issi", $dorsal, $nombre, $nacionalidad, $idEquipo);

            $conexion->begin_transaction();
            $transaccion = true;
            $totalEquipos = 0;
            $totalCorredores = 0;

            foreach ($datos["equipos"] as $equipo) {
                if (!isset($equipo["codigo_uci"], $equipo["nombre"], $equipo["corredores"]) ||
                    !is_array($equipo["corredores"])) {
                    throw new Exception("Hay un equipo con datos incompletos en el JSON.");
                }

                $idEquipo++;
                $codigo = trim($equipo["codigo_uci"]);
                $nombreEquipo = trim($equipo["nombre"]);

                $insEquipo->execute();
                $totalEquipos++;

                foreach ($equipo["corredores"] as $corredor) {
                    if (!isset($corredor["dorsal"], $corredor["nombre"],
                        $corredor["apellidos"], $corredor["nacionalidad_codigo"])) {
                        throw new Exception("Hay un corredor con datos incompletos en el JSON.");
                    }

                    $dorsal = (int) $corredor["dorsal"];
                    $nombre = trim($corredor["nombre"] . " " . $corredor["apellidos"]);
                    $nacionalidad = trim($corredor["nacionalidad_codigo"]);

                    if ($dorsal <= 0 || $nombre === "" || $nacionalidad === "") {
                        throw new Exception("Datos incorrectos de un corredor del equipo $nombreEquipo.");
                    }

                    $insCorredor->execute();
                    $totalCorredores++;
                }
            }

            if ($totalCorredores === 0) {
                throw new Exception("El JSON no contiene corredores.");
            }

            $insEquipo->close();
            $insCorredor->close();
            $conexion->commit();
            $transaccion = false;

            return "Equipos cargados: $totalEquipos. Corredores cargados: $totalCorredores.";
        } catch (Exception $e) {
            if ($transaccion) {
                $conexion->rollback();
            }

            return "Error al cargar el JSON: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* IMPORTACIÓN DE ABANDONOS DEL XML */

    public function cargarXML(): string
    {
        $conexion = null;
        $transaccion = false;

        try {
            if (!function_exists("simplexml_load_string")) {
                throw new Exception("La extensión SimpleXML de PHP no está activada.");
            }

            $contenido = $this->leerArchivo(__DIR__ . "/abandonos.xml");
            $xml = @simplexml_load_string($contenido, "SimpleXMLElement", LIBXML_NONET);

            if ($xml === false || $xml->getName() !== "abandonos") {
                throw new Exception("abandonos.xml no tiene el formato esperado.");
            }

            $conexion = $this->conectar();
            $sentencia = $conexion->prepare($this->leerScriptSQL("insertarAbandono.sql"));

            $dorsal = 0;
            $etapa = 0;
            $motivo = "";

            $sentencia->bind_param("iis", $dorsal, $etapa, $motivo);

            $conexion->begin_transaction();
            $transaccion = true;
            $total = 0;

            foreach ($xml->etapa as $nodoEtapa) {
                $etapa = (int) $nodoEtapa["numero"];

                foreach ($nodoEtapa->abandono as $abandono) {
                    $dorsal = (int) $abandono["dorsal"];
                    $motivo = trim((string) $abandono);

                    if ($dorsal <= 0 || $etapa < 1 || $etapa > 21 || $motivo === "") {
                        throw new Exception("Hay un abandono con datos incorrectos.");
                    }

                    $sentencia->execute();
                    $total++;
                }
            }

            $sentencia->close();
            $conexion->commit();
            $transaccion = false;

            return "Abandonos cargados: $total.";
        } catch (Exception $e) {
            if ($transaccion) {
                $conexion->rollback();
            }

            return "Error al cargar el XML: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* OBTENCIÓN DE CLASIFICACIONES */

    // Las etapas 1 a 20 se leen con el scraper. La 21, desde el CSV.
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa !== 21) {
            if (!class_exists("DOMDocument")) {
                throw new Exception("La extensión DOM de PHP no está activada.");
            }

            $scraper = new ScraperVuelta($this->urlBaseEtapa . $numEtapa);

            // El scraper ya lanza una excepción si falla la descarga.
            return @$scraper->procesar();
        }

        $fichero = @fopen(__DIR__ . "/etapa21.csv", "r");

        if ($fichero === false) {
            throw new Exception("No se puede abrir etapa21.csv.");
        }

        $corredores = [];

        try {
            fgetcsv($fichero, 0, ";", '"', "");

            while (($fila = fgetcsv($fichero, 0, ";", '"', "")) !== false) {
                if (count($fila) === 1 && trim((string) $fila[0]) === "") {
                    continue;
                }

                if (count($fila) < 8) {
                    throw new Exception("Hay una fila incompleta en etapa21.csv.");
                }

                $corredores[] = new Corredor(
                    (string) $fila[0],
                    (string) $fila[1],
                    (string) $fila[2],
                    (string) $fila[3],
                    (string) $fila[4],
                    (string) $fila[5],
                    (string) $fila[6],
                    (string) $fila[7]
                );
            }
        } finally {
            fclose($fichero);
        }

        return $corredores;
    }

    /* Sustituye la clasificación antigua solo si la nueva carga puede completarse. */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        if ($etapa < 1 || $etapa > 21) {
            return "Introduce una etapa entre 1 y 21.";
        }

        set_time_limit(300);

        $conexion = null;
        $transaccion = false;
        $nEtapa = 1;

        try {
            $conexion = $this->conectar();

            // Comprobamos los dorsales que existen antes de cargar clasificaciones.
            $validos = [];
            $resultado = $conexion->query("SELECT dorsal FROM corredores");

            while ($fila = $resultado->fetch_assoc()) {
                $validos[(int) $fila["dorsal"]] = true;
            }

            $resultado->free();

            if (count($validos) === 0) {
                throw new Exception("Primero debes cargar el JSON de equipos y corredores.");
            }

            // Comprobamos que se han cargado las etapas del CSV.
            $etapas = [];
            $resultado = $conexion->query("SELECT etapa FROM etapas");

            while ($fila = $resultado->fetch_assoc()) {
                $etapas[(int) $fila["etapa"]] = true;
            }

            $resultado->free();

            for ($nEtapa = 1; $nEtapa <= $etapa; $nEtapa++) {
                if (!isset($etapas[$nEtapa])) {
                    throw new Exception("Primero debes cargar el CSV de etapas. Falta la etapa $nEtapa.");
                }
            }

            // Descargamos primero, sin borrar todavía ninguna clasificación.
            $datosEtapas = [];

            for ($nEtapa = 1; $nEtapa <= $etapa; $nEtapa++) {
                $datosEtapas[$nEtapa] = $this->descargarDatosEtapa($nEtapa);
            }

            $sentencia = $conexion->prepare(
                $this->leerScriptSQL("insertarClasificacionEtapa.sql")
            );

            $nEtapa = 0;
            $dorsal = 0;
            $posicion = 0;
            $tiempo = 0;
            $bonificacion = 0;
            $penalizacion = 0;

            $sentencia->bind_param("iiiiii", $nEtapa, $dorsal, $posicion,
                $tiempo, $bonificacion, $penalizacion);

            $conexion->begin_transaction();
            $transaccion = true;

            // DELETE permite deshacer el borrado si la carga falla.
            // TRUNCATE (el script vaciarClasificacionEtapa.sql) no lo permite.
            $conexion->query("DELETE FROM clasificacion_etapa");

            $total = 0;
            $omitidos = 0;
            $sinDatos = [];

            for ($nEtapa = 1; $nEtapa <= $etapa; $nEtapa++) {
                $tiempoGanador = 0;
                $hayClasificacion = false;

                // Buscamos el ganador antes de descartar dorsales desconocidos.
                foreach ($datosEtapas[$nEtapa] as $corredor) {
                    if ((int) $corredor->dorsal > 0 && (int) $corredor->puesto > 0) {
                        $hayClasificacion = true;
                    }

                    if ((int) $corredor->puesto === 1 && (int) $corredor->dorsal > 0) {
                        if (strpos($corredor->tiempo, "+") === false) {
                            $tiempoGanador = $this->tiempoEnSegundos($corredor->tiempo);
                        }
                        break;
                    }
                }

                // Ejemplo: el scraper devuelve "Sin datos" para la etapa 3.
                if (!$hayClasificacion) {
                    if ($nEtapa === 21) {
                        throw new Exception("etapa21.csv no contiene corredores clasificados.");
                    }

                    $sinDatos[] = $nEtapa;
                    continue;
                }

                if ($tiempoGanador <= 0) {
                    throw new Exception("No se pudo leer el tiempo del ganador de la etapa $nEtapa.");
                }

                $totalEtapa = 0;

                foreach ($datosEtapas[$nEtapa] as $corredor) {
                    $dorsal = (int) $corredor->dorsal;
                    $posicion = (int) $corredor->puesto;

                    if ($dorsal <= 0 || $posicion <= 0) {
                        continue;
                    }

                    if (!isset($validos[$dorsal])) {
                        $omitidos++;
                        continue;
                    }

                    $tiempo = $this->calcularSegundos($corredor, $tiempoGanador);
                    $bonificacion = $this->tiempoEnSegundos($corredor->bonificacion);
                    $penalizacion = $this->tiempoEnSegundos($corredor->penalizacion);

                    $sentencia->execute();
                    $total++;
                    $totalEtapa++;
                }

                if ($totalEtapa === 0) {
                    throw new Exception("Ningún dorsal de la etapa $nEtapa coincide con el JSON.");
                }
            }

            if ($total === 0) {
                throw new Exception("No se encontró ninguna clasificación para cargar.");
            }

            $sentencia->close();
            $conexion->commit();
            $transaccion = false;

            $mensaje = "Clasificaciones cargadas hasta la etapa $etapa ($total registros).";

            if (count($sinDatos) > 0) {
                $mensaje .= " Etapas sin clasificación disponible: " . implode(", ", $sinDatos) . ".";
            }

            if ($omitidos > 0) {
                $mensaje .= " Registros omitidos por dorsales no presentes en el JSON: $omitidos.";
            }

            return $mensaje;
        } catch (Exception $e) {
            if ($transaccion) {
                $conexion->rollback();
            }

            return "Error al obtener las clasificaciones: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* CONSULTAS PARA LA PÁGINA clasificaciones.php */

    public function obtenerDatosClasificaciones(): array
    {
        $conexion = null;

        try {
            $conexion = $this->conectar();

            $resultado = $conexion->query(
                $this->leerScriptSQL("consultarUltimaEtapa.sql")
            );

            $fila = $resultado->fetch_assoc();
            $ultima = (int) $fila["ultima"];
            $resultado->free();

            // Las claves del array son las que utiliza ControladorClasificaciones.
            $datos = [
                "etapaActual" => $ultima,
                "infoEtapa" => "",
                "etapa" => [],
                "general" => [],
                "equipos" => []
            ];

            if ($ultima > 0) {
                $datos["infoEtapa"] = $this->obtenerInfoEtapa($conexion, $ultima);
                $datos["etapa"] = $this->obtenerClasificacionEtapaIndividual($conexion, $ultima);
                $datos["general"] = $this->obtenerClasificacionGeneral($conexion, $ultima);
                $datos["equipos"] = $this->obtenerClasificacionEquipos($conexion, $ultima);
            }

            return $datos;
        } catch (Exception $e) {
            throw new Exception("Error al consultar las clasificaciones: " . $e->getMessage());
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarInfoEtapa.sql"));
        $sentencia->bind_param("i", $etapa);
        $sentencia->execute();

        // bind_result permite leer sin depender de get_result() ni de mysqlnd.
        $sentencia->bind_result($salida, $llegada, $fecha);

        $info = "";

        if ($sentencia->fetch()) {
            $fechaFormateada = date("d/m/Y", strtotime($fecha));
            $info = $salida . " > " . $llegada . " – " . $fechaFormateada;
        }

        $sentencia->close();

        return $info;
    }

    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $sentencia = $conexion->prepare(
            $this->leerScriptSQL("consultarClasificacionEtapa.sql")
        );

        $sentencia->bind_param("i", $etapa);
        $sentencia->execute();
        $sentencia->bind_result($posicion, $dorsal, $ciclista, $nacionalidad, $equipo, $tiempo);

        $lista = [];

        while ($sentencia->fetch()) {
            $lista[] = [
                "posicion" => $posicion,
                "dorsal" => $dorsal,
                "ciclista" => $ciclista,
                "nacionalidad" => $nacionalidad,
                "equipo" => $equipo,
                "tiempo" => $tiempo
            ];
        }

        $sentencia->close();

        return $lista;
    }

    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = $conexion->prepare(
            $this->leerScriptSQL("consultarClasificacionGeneral.sql")
        );

        // Esta consulta utiliza dos interrogaciones.
        $sentencia->bind_param("ii", $hastaEtapa, $hastaEtapa);
        $sentencia->execute();
        $sentencia->bind_result($dorsal, $ciclista, $nacionalidad,
            $equipo, $totalSegundos, $tiempo);

        $lista = [];
        $posicion = 1;

        while ($sentencia->fetch()) {
            $lista[] = [
                "posicion" => $posicion,
                "dorsal" => $dorsal,
                "ciclista" => $ciclista,
                "nacionalidad" => $nacionalidad,
                "equipo" => $equipo,
                "tiempo" => $tiempo
            ];

            $posicion++;
        }

        $sentencia->close();

        return $lista;
    }

    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = $conexion->prepare(
            $this->leerScriptSQL("consultarClasificacionEquipos.sql")
        );

        $sentencia->bind_param("i", $hastaEtapa);
        $sentencia->execute();
        $sentencia->bind_result($etapa, $idEquipo, $codigo, $equipo, $segundos);

        $contadores = [];
        $tiemposEtapa = [];
        $totales = [];
        $codigos = [];
        $nombres = [];
        $etapasCompletas = [];
        $etapasConDatos = [];

        // El SQL devuelve los tiempos ordenados por etapa, equipo y tiempo.
        while ($sentencia->fetch()) {
            $clave = $etapa . "-" . $idEquipo;
            $etapasConDatos[$etapa] = true;

            if (!isset($contadores[$clave])) {
                $contadores[$clave] = 0;
                $tiemposEtapa[$clave] = 0;
            }

            if ($contadores[$clave] < 3) {
                $contadores[$clave]++;
                $tiemposEtapa[$clave] += (int) $segundos;

                // Solo sumamos una etapa al equipo si tiene tres tiempos.
                if ($contadores[$clave] === 3) {
                    if (!isset($totales[$idEquipo])) {
                        $totales[$idEquipo] = 0;
                        $etapasCompletas[$idEquipo] = 0;
                    }

                    $totales[$idEquipo] += $tiemposEtapa[$clave];
                    $etapasCompletas[$idEquipo]++;
                    $codigos[$idEquipo] = $codigo;
                    $nombres[$idEquipo] = $equipo;
                }
            }
        }

        $sentencia->close();

        // Ordena los valores de menor a mayor y conserva el ID de cada equipo.
        asort($totales, SORT_NUMERIC);

        $lista = [];
        $posicion = 1;

        foreach ($totales as $idEquipo => $total) {
            if ($etapasCompletas[$idEquipo] !== count($etapasConDatos)) {
                continue;
            }

            $lista[] = [
                "posicion" => $posicion,
                "codigo_uci" => $codigos[$idEquipo],
                "equipo" => $nombres[$idEquipo],
                "tiempo" => $this->formatearSegundos($total)
            ];

            $posicion++;
        }

        return $lista;
    }

    /* MÉTODOS AUXILIARES */

    private function normalizarFecha(string $fecha): string
    {
        $fecha = trim($fecha);
        $formatos = ["Y-m-d", "d/m/Y", "d-m-Y"];

        foreach ($formatos as $formato) {
            $objeto = DateTime::createFromFormat($formato, $fecha);

            if ($objeto !== false && $objeto->format($formato) === $fecha) {
                return $objeto->format("Y-m-d");
            }
        }

        throw new Exception("Fecha incorrecta: $fecha.");
    }

    // Ejemplos: 02h 54' 08'', + 00h 01' 49'', B : 6'', 00:01:49, -
    private function tiempoEnSegundos(string $tiempo): int
    {
        preg_match_all("/[0-9]+/", $tiempo, $coincidencias);
        $partes = $coincidencias[0];

        if (count($partes) === 3) {
            return (int) $partes[0] * 3600 + (int) $partes[1] * 60 + (int) $partes[2];
        }

        if (count($partes) === 2) {
            return (int) $partes[0] * 60 + (int) $partes[1];
        }

        if (count($partes) === 1) {
            return (int) $partes[0];
        }

        return 0;
    }

    private function calcularSegundos(Corredor $corredor, int $tiempoGanador): int
    {
        $tiempo = $this->tiempoEnSegundos($corredor->tiempo);

        // Si el tiempo es relativo, hay que sumarlo al del ganador.
        if (strpos($corredor->tiempo, "+") !== false) {
            return $tiempoGanador + $tiempo;
        }

        // Si el tiempo está vacío, utilizamos la diferencia con el ganador.
        if ($tiempo === 0) {
            $diferencia = $this->tiempoEnSegundos($corredor->diferencia);
            return $tiempoGanador + $diferencia;
        }

        // Si el tiempo ya es completo, no volvemos a sumar la diferencia.
        return $tiempo;
    }

    private function formatearSegundos(int $segundos): string
    {
        $horas = intdiv($segundos, 3600);
        $minutos = intdiv($segundos % 3600, 60);
        $resto = $segundos % 60;

        return sprintf("%02d:%02d:%02d", $horas, $minutos, $resto);
    }
}
