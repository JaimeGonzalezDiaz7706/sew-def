<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 * 
 * Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importación de datos desde
 * ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solís Martínez 
 * v2 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);
require_once 'scraper.php';

class GestorBaseDatos
{
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    private string $server;
    private string $user;
    private string $password;
    private string $database;

    public function __construct()
    {
        $this->server  = "localhost";
        $this->user   = "DBUSERSEW";
        $this->password  = "DBPSWDSEW";
        $this->database = "lavuelta2026";
    }
    
    /* Establece una conexión con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            return new mysqli($this->server, $this->user, $this->password);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }   

    /* Establece una conexión con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificación de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos '{$this->database}': " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        $ruta = __DIR__ . "/scripts-SQL/" . $nombreScript;

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    /* TODO: Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    /* Requiere control de excepciones y finally */
    public function crearBaseDatos(): string
    {
        $conexion=null;
        try {
            $sql=$this-> leerScriptSQL("crearBD-Lavuelta2026.sql");
            $conexion=$this->conectarServidor();
            $conexion->multi_query($sql);
            echo "Base de datos creada.";
            do{
                if($resultado = $conexion->store_result()) {
                    $resultado->free();
                }
            }while($conexion->more_results() && $conexion->next_result());
        } catch(mysqli_sql_exception $e){
            throw new Exception("Error al crear la base de datos: " . $e->getMessage());
        } finally {
            if ($conexion !== null) { 
                $conexion->close(); 
            }
        }
    }

    /* TODO: Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    /* Requiere control de excepciones y finally */
    public function borrarBaseDatos(): string
    {
        $conexion=null;
        try {
            $sql=$this-> leerScriptSQL("borrarBD-Lavuelta2026.sql");
            $conexion=$this->conectarServidor();
            $conexion->multi_query($sql);
            echo "Base de datos borrada.";
            do{
                if($resultado = $conexion->store_result()) {
                    $resultado->free();
                }
            }while($conexion->more_results() && $conexion->next_result());
        } catch(mysqli_sql_exception $e){
            throw new Exception("Error al borrar la base de datos: " . $e->getMessage());
        } finally {
            if ($conexion !== null) { 
                $conexion->close(); 
            }
        }
    }
    
    /* TODO: Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    /* Es necesario rereactivar las claves foráneas antes de finalizar el método */ 
    /* Requiere control de excepciones y finally */
    public function inicializarBaseDatos(): string
    {
        $conexion=null;
        try {
            $sql=$this-> leerScriptSQL("reinicializarBD-Lavuelta2026.sql");
            $conexion=$this->conectarServidor();
            $conexion->multi_query($sql);
            echo "Base de datos inicializada.";
            do{
                if($resultado = $conexion->store_result()) {
                    $resultado->free();
                }
            }while($conexion->more_results() && $conexion->next_result());
        } catch(mysqli_sql_exception $e){
            throw new Exception("Error al crear la base de datos: " . $e->getMessage());
        } finally {
            if ($conexion !== null) { 
                $conexion->close(); 
            }
        }
    }
    
    /* TODO: Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    /* Requiere control de excepciones y finally */
    public function cargarCSV(): string
    {
        $conexion = null; $fichero = null;
    try {
        $consulta = $this->leerScriptSQL("insertarEtapa.sql"); 
        $conexion = $this->conectarBaseDatos();
        $sentencia = $conexion->prepare($consulta);
        $fichero = fopen(__DIR__ . "/etapas.csv", "r");
        if ($fichero === false) { throw new Exception("No se puede abrir etapas.csv"); }
        fgetcsv($fichero, 0, ";");                 
        while (($fila = fgetcsv($fichero, 0, ";")) !== false) {
            $sentencia->execute($fila);                       
        }
        echo "Fichero csv cargado.";
    } catch (Exception $e) {
        throw new Exception("Error al cargar el CSV: " . $e->getMessage());
    } finally {
        if ($fichero) { fclose($fichero); }
        if ($conexion !== null) { $conexion->close(); }
    }
    }

    /* TODO: Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    /* Requiere control de excepciones y finally */
    public function cargarJSON(): string
    {
        $conexion = null;
    try {
        $datos = json_decode(file_get_contents(__DIR__ . "/../js/lavuelta.json"), true);
        $conexion = $this->conectarBaseDatos();
        $insEquipo   = $conexion->prepare($this->leerScriptSQL("insertarEquipo.sql"));    
        $insCorredor = $conexion->prepare($this->leerScriptSQL("insertarCorredor.sql"));  
        foreach ($datos["equipos"] as $e) {
            $insEquipo->execute([$e["codigo_uci"], $e["nombre"], $e["ficha_url"]]);
            foreach ($e["corredores"] as $c) {
                $fecha = DateTime::createFromFormat("d/m/Y", $c["fecha_nacimiento"])->format("Y-m-d");
                $insCorredor->execute([$c["dorsal"], $c["nombre"], $c["apellidos"], $fecha,
                    $c["nacionalidad"], $c["nacionalidad_codigo"], $e["codigo_uci"]]);
            }
        }
        echo "Fichero JSON cargado.";
    } catch (Exception $e) {
        throw new Exception("Error al cargar el JSON: " . $e->getMessage());
    } finally {
        if ($conexion !== null) { $conexion->close(); }
    }
    }

    /* TODO: Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    /* Requiere control de excepciones y finally */
    public function cargarXML(): string
    {
        $conexion = null;
        try {
            $xml = new SimpleXMLElement(file_get_contents(__DIR__ . "/abandonos.xml"));
            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($this->leerScriptSQL("insertarAbandono.sql"));
            foreach ($xml->abandono as $a) {                                               
                $sentencia->execute([(string)$a["dorsal"], (string)$a["etapa"], (string)$a["motivo"]]); //TODO adaptarlo bien
            }
            echo "Fichero XML cargado.";
        } catch (Exception $e) {
            throw new Exception("Error al cargar el XML: " . $e->getMessage());
        } finally {
            if ($conexion !== null) { $conexion->close(); }
        }
    }

    /* TODO */
    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    /* Requiere control de excepciones y finally en la lectura del fichero csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            /* Lee la información de la etapa 21 desde el fichero etapa21.csv y la devuelve */
        }

        /* Procesa la información de la etapa desde ScraperVuelta y la devuelve */
        //TODO hacerlo xd
        return [];
    }
    
    /* TODO: Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    /* Se debe configurar el tiempo limite con set_time_limit para evitar el limite de tiempo de PHP para operaciones largas */
    /* Requiere control de excepciones y finally */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        $conexion = null;
        try {
            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($this->leerScriptSQL("insertarClasificacionEtapa.sql")); // ADAPTAR
            for ($n = 1; $n <= $etapaAsignada; $n++) {
                foreach ($this->descargarDatosEtapa($n) as $c) {
                    // ADAPTAR: atributos/getters reales de la clase Corredor
                    $sentencia->execute([$n, $c->puesto, $c->dorsal, $c->equipo,
                                        $c->tiempo, $c->diferencia, $c->bonificacion, $c->penalizacion]);
                }
            }
        } catch (Exception $e) {
            throw new Exception("Error al obtener las clasificaciones: " . $e->getMessage());
        } finally {
            if ($conexion !== null) { $conexion->close(); }
        }
    }
    
    /* TODO: Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    /* Requiere control de excepciones y finally */
    public function obtenerDatosClasificaciones(): array
    {
        return [
            'etapaActual' => 0,
            'infoEtapa'   => [],
            'etapa'       => [],
            'general'     => [],
            'equipos'     => []
        ];
    }

    /* TODO: Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $conexion = null;
        try {
            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($this->leerScriptSQL("consultarInfoEtapa.sql"));
            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();
            $fila = $sentencia->get_result()->fetch_assoc();
            $fecha = DateTime::createFromFormat("Y-m-d", $fila["fecha"])->format("d/m/Y"); // ADAPTAR columnas
            return $fila["salida"] . " > " . $fila["llegada"] . " – " . $fecha;
        } catch (Exception $e) {
            throw new Exception("Error al consultar la etapa: " . $e->getMessage());
        } finally {
            if ($conexion !== null) { $conexion->close(); }
        }
    }

    /* TODO: Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        return [];
    }

    /* TODO: Clasificación general individual acumulada hasta $hastaEtapa */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        return [];
    }

    /* TODO: Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        return [];
    }


    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(['B :', 'P :', '+', 'h', "''", "'"], ' ', $tiempo));

        if ($limpio === '' || $limpio === '-') {
            return 0;
        }

        $partes = array_map('intval', preg_split('/\s+/', $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }

} // Fin de la clase GestorBaseDatos
