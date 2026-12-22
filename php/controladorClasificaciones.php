<?php
/*
 * Clase ControladorClasificaciones - Capa de Controlador (LaVuelta2026)
 * 
 * Coordina la obtención de los datos desde el modelo (Gestor) y prepara
 * el contenido HTML formateado y escapado para la vista pública (clasificaciones.php).
 *
 * v1 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);

require_once 'gestorBaseDatos.php';

class ControladorClasificaciones
{
    private GestorBaseDatos $gestor;

    public function __construct()
    {
        $this->gestor = new GestorBaseDatos();
    }

    /* Genera el HTML listo para insertar dentro de <main> sin lógica en la vista */
    public function obtenerContenidoMain(): string
    {
        try {
            $datos = $this->gestor->obtenerDatosClasificaciones();
        } catch (Exception $e) {
            $errorSeguro = htmlspecialchars($e->getMessage());
            return "<h2>Clasificaciones Oficiales</h2>\n"
                 . "<section>\n"
                 . "    <h3>Aviso</h3>\n"
                 . "    <p>No se pudieron cargar las clasificaciones: $errorSeguro</p>\n"
                 . "</section>\n";
        }

        $etapa = $datos['etapaActual'];

        if ($etapa === 0) {
            return "<h2>Clasificaciones Oficiales</h2>\n"
                 . "<section>\n"
                 . "    <h3>Sin datos disponibles</h3>\n"
                 . "    <p>Aún no se han cargado clasificaciones en la base de datos.</p>\n"
                 . "</section>\n";
        }

        $titulo = "Clasificaciones Oficiales - Etapa $etapa";
        if ($datos['infoEtapa'] !== '') {
            $titulo .= " (" . htmlspecialchars($datos['infoEtapa']) . ")";
        }

        $html = "<h2>$titulo</h2>\n";

        $corredores = [
            'posicion' => 'Puesto', 'dorsal' => 'Dorsal', 'ciclista' => 'Ciclista',
            'nacionalidad' => 'País', 'equipo' => 'Equipo', 'tiempo' => 'Tiempo'
        ];
        $equipos = [
            'posicion' => 'Puesto', 'codigo_uci' => 'UCI',
            'equipo' => 'Equipo', 'tiempo' => 'Tiempo total'
        ];

        $html .= $this->crearSeccion("etapa", "Clasificación de la etapa $etapa",
            $datos['etapa'], $corredores);
        $html .= $this->crearSeccion("general", "Clasificación general individual (tras etapa $etapa)",
            $datos['general'], $corredores);
        $html .= $this->crearSeccion("equipos", "Clasificación general por equipos (tras etapa $etapa)",
            $datos['equipos'], $equipos);
        return $html;
    }

    private function crearSeccion(string $id, string $titulo, array $filas, array $columnas): string
    {
        $html = "<section><h3 id=\"$id\">$titulo</h3>\n";
        if (empty($filas)) {
            return $html . "<p>No hay datos disponibles.</p></section>\n";
        }

        $html .= "<table aria-labelledby=\"$id\"><thead><tr>";
        foreach ($columnas as $nombre) {
            $html .= "<th scope=\"col\">$nombre</th>";
        }
        $html .= "</tr></thead><tbody>\n";

        foreach ($filas as $fila) {
            $html .= "<tr>";
            foreach ($columnas as $campo => $nombre) {
                $valor = htmlspecialchars((string) $fila[$campo]);
                if ($campo === 'posicion') {
                    $html .= "<th scope=\"row\">$valor</th>";
                } else {
                    $html .= "<td>$valor</td>";
                }
            }
            $html .= "</tr>\n";
        }
        $html .= "</tbody></table>\n";
        return $html . "<p><a href=\"#top\">Volver arriba</a></p></section>\n";
    }
}
