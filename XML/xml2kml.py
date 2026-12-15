# -*- coding: utf-8 -*-
"""
xml2kml.py - Conversión de etapaEsquema.xml a etapa.kml
Universidad de Oviedo - Software y Estándares para la Web

Genera el archivo KML con la planimetría de la etapa a partir del XML,
obteniendo la información mediante expresiones XPath.
Código de colores: rojo (salida/meta), verde (puertos de montaña),
azul (sprints/puntos intermedios), amarillo (puntos anónimos).
"""

import re
import sys
import xml.etree.ElementTree as ET


class Kml:
    """
    Clase para construir la estructura KML usando ElementTree
    (Basada en la plantilla de teoría 02020-KML.py del Tema 6)
    """

    ICONO = "http://maps.google.com/mapfiles/kml/pushpin/wht-pushpin.png"

    def __init__(self):
        self.raiz = ET.Element("kml", xmlns="http://www.opengis.net/kml/2.2")
        self.doc = ET.SubElement(self.raiz, "Document")
        ET.SubElement(self.doc, "name").text = "Planimetría de la Etapa"

        # Estilos de marcadores (color en formato aabbggrr)
        self.add_estilo_punto("redPin", "ff0000ff", "1.2")  # Rojo
        self.add_estilo_punto("greenPin", "ff00ff00", "1.1")  # Verde
        self.add_estilo_punto("bluePin", "ffff0000", "1.1")  # Azul
        self.add_estilo_punto("yellowPin", "ff00ffff", "0.9")  # Amarillo

    def add_estilo_punto(self, id_estilo, color, escala):
        """Añade un elemento <Style> para personalizar marcadores"""
        estilo = ET.SubElement(self.doc, "Style", id=id_estilo)
        icon_style = ET.SubElement(estilo, "IconStyle")
        ET.SubElement(icon_style, "color").text = color
        ET.SubElement(icon_style, "scale").text = escala
        icono = ET.SubElement(icon_style, "Icon")
        ET.SubElement(icono, "href").text = self.ICONO

    def addPlacemark(
        self,
        nombre,
        descripcion,
        long,
        lat,
        alt,
        modoAltitud="clampToGround",
        estilo="yellowPin",
    ):
        """Añade un punto geométrico <Point>"""
        pm = ET.SubElement(self.doc, "Placemark")
        ET.SubElement(pm, "name").text = nombre
        if descripcion:
            ET.SubElement(pm, "description").text = descripcion
        ET.SubElement(pm, "styleUrl").text = f"#{estilo}"

        punto = ET.SubElement(pm, "Point")
        ET.SubElement(punto, "altitudeMode").text = modoAltitud
        ET.SubElement(punto, "coordinates").text = f"{long},{lat},{alt}"

    def addLineString(
        self, nombre, lista_coordenadas, modoAltitud="clampToGround"
    ):
        """Añade el trazado <LineString> uniendo todos los puntos de la etapa"""
        if not lista_coordenadas:
            return

        pm = ET.SubElement(self.doc, "Placemark")
        ET.SubElement(pm, "name").text = nombre

        estilo = ET.SubElement(pm, "Style")
        line_style = ET.SubElement(estilo, "LineStyle")
        ET.SubElement(line_style, "color").text = "ff0000ff"
        ET.SubElement(line_style, "width").text = "5"

        linea = ET.SubElement(pm, "LineString")
        ET.SubElement(linea, "tessellate").text = "1"
        ET.SubElement(linea, "altitudeMode").text = modoAltitud
        ET.SubElement(linea, "coordinates").text = "\n".join(lista_coordenadas)

    def escribir(self, nombreArchivoKML):
        """Genera el archivo KML indentado con declaración XML"""
        arbol = ET.ElementTree(self.raiz)
        ET.indent(arbol)
        arbol.write(nombreArchivoKML, encoding="utf-8", xml_declaration=True)


class Xml2Kml:
    """
    Clase para procesar etapaEsquema.xml mediante expresiones XPath
    y coordinar la generación del KML.
    """

    NS = {"u": "http://www.uniovi.es"}

    # Expresiones XPath (las rutas de los hijos son relativas a <etapa>)
    XPATH_ETAPA = ".//u:etapa"
    XPATH_LONGITUD = "u:longitud"
    XPATH_SALIDA = "u:lugarSalida"
    XPATH_META = "u:lugarMeta"
    XPATH_HITOS = "u:hitos/*"
    XPATH_ANONIMOS = "u:puntosAnonimos/u:puntoAnonimo"

    MAX_ANONIMOS = 30
    MIN_ANONIMOS = 20

    def __init__(self, archivoXML, archivoKML="etapa.kml"):
        self.archivoXML = archivoXML
        self.archivoKML = archivoKML
        self.arbol = None
        self.raiz = None
        self.etapa = None
        self.kml = Kml()

    def leerXML(self):
        """Carga el árbol DOM en memoria y localiza la etapa con XPath"""
        try:
            self.arbol = ET.parse(self.archivoXML)
            self.raiz = self.arbol.getroot()
        except IOError:
            print("No se encuentra el archivo", self.archivoXML)
            sys.exit(1)
        except ET.ParseError:
            print("Error procesando el archivo XML =", self.archivoXML)
            sys.exit(1)

        self.etapa = self.raiz.find(self.XPATH_ETAPA, self.NS)
        if self.etapa is None:
            print("El archivo XML no contiene ningún elemento <etapa>")
            sys.exit(1)

    def limpiar_texto(self, elemento, por_defecto):
        """Devuelve el texto del elemento sin saltos de línea ni espacios sobrantes"""
        if elemento is None or elemento.text is None:
            return por_defecto
        texto = " ".join(elemento.text.split())
        return texto if texto else por_defecto

    def obtener_coordenadas_atributo(self, elemento):
        """Extrae longitud, latitud y altitud desde los atributos del elemento"""
        if elemento is None:
            return None

        lat = elemento.attrib.get("gradosLatitud")
        lon = elemento.attrib.get("gradosLongitud")
        alt = elemento.attrib.get("metrosAltitud", "0")

        if lat and lon:
            return lon.strip(), lat.strip(), alt.strip()
        return None

    def obtener_distancia(self, elemento, por_defecto=float("inf")):
        """Distancia en km desde la salida: atributo distanciakm o 'km X' del texto"""
        dist = elemento.attrib.get("distanciakm")
        if dist is None and elemento.text:
            m = re.search(r"km\s*([\d.]+)", elemento.text)
            if m:
                dist = m.group(1)
        try:
            return float(dist)
        except (TypeError, ValueError):
            return por_defecto

    def obtener_longitud_etapa(self):
        """Longitud total de la etapa (km), obtenida con XPath"""
        longitud = self.etapa.find(self.XPATH_LONGITUD, self.NS)
        try:
            return float(longitud.text.strip())
        except (AttributeError, ValueError):
            return float("inf")

    def clasificar_hito(self, hito, nombre):
        """Verde para puertos de montaña, azul para sprints / puntos intermedios"""
        etiqueta = hito.tag.split("}")[-1]
        clave = f"{etiqueta} {nombre}".lower()
        if any(p in clave for p in ("puerto", "montaña", "montana", "categor")):
            return "greenPin"
        return "bluePin"

    def procesar(self):
        """Recorre la etapa con XPath, genera los placemarks y la ruta ordenada"""
        # Cada elemento: (distancia_km, orden_de_lectura, "lon,lat,alt")
        puntos_ruta = []

        def registrar_ruta(distancia, lon, lat, alt):
            puntos_ruta.append(
                (distancia, len(puntos_ruta), f"{lon},{lat},{alt}")
            )

        # 1. Salida (Rojo) -> distancia 0
        salida = self.etapa.find(self.XPATH_SALIDA, self.NS)
        coords = self.obtener_coordenadas_atributo(salida)
        if coords:
            lon, lat, alt = coords
            nombre = self.limpiar_texto(salida, "Salida")
            registrar_ruta(0.0, lon, lat, alt)
            self.kml.addPlacemark(
                f"Salida: {nombre}",
                "Punto de inicio de la etapa",
                lon,
                lat,
                alt,
                estilo="redPin",
            )

        # 2. Hitos (Verde puertos de montaña, Azul sprints / puntos intermedios)
        for hito in self.etapa.findall(self.XPATH_HITOS, self.NS):
            coords = self.obtener_coordenadas_atributo(hito)
            if coords:
                lon, lat, alt = coords
                nombre = self.limpiar_texto(hito, "Punto Intermedio")
                registrar_ruta(self.obtener_distancia(hito), lon, lat, alt)
                self.kml.addPlacemark(
                    nombre,
                    "",
                    lon,
                    lat,
                    alt,
                    estilo=self.clasificar_hito(hito, nombre),
                )

        # 3. Puntos anónimos (Amarillo), limitados a 20-30 puntos
        anonimos = self.etapa.findall(self.XPATH_ANONIMOS, self.NS)
        if len(anonimos) > self.MAX_ANONIMOS:
            print(f"Aviso: se usarán solo {self.MAX_ANONIMOS} puntos anónimos")
        elif len(anonimos) < self.MIN_ANONIMOS:
            print(f"Aviso: hay menos de {self.MIN_ANONIMOS} puntos anónimos")

        for pa in anonimos[: self.MAX_ANONIMOS]:
            coords = self.obtener_coordenadas_atributo(pa)
            if coords:
                lon, lat, alt = coords
                nombre = self.limpiar_texto(pa, "Punto Anónimo")
                registrar_ruta(self.obtener_distancia(pa), lon, lat, alt)
                self.kml.addPlacemark(
                    nombre, "", lon, lat, alt, estilo="yellowPin"
                )

        # 4. Meta (Rojo) -> distancia = longitud total de la etapa
        meta = self.etapa.find(self.XPATH_META, self.NS)
        coords = self.obtener_coordenadas_atributo(meta)
        if coords:
            lon, lat, alt = coords
            nombre = self.limpiar_texto(meta, "Meta")
            registrar_ruta(self.obtener_longitud_etapa(), lon, lat, alt)
            self.kml.addPlacemark(
                f"Meta: {nombre}",
                "Punto final de la etapa",
                lon,
                lat,
                alt,
                estilo="redPin",
            )

        # 5. Ordenar por distancia desde la salida y generar la línea completa
        puntos_ruta.sort(key=lambda p: (p[0], p[1]))
        lista_coordenadas_ruta = [p[2] for p in puntos_ruta]

        self.kml.addLineString("Recorrido de la Etapa", lista_coordenadas_ruta)
        self.kml.escribir(self.archivoKML)
        print(f"¡El archivo '{self.archivoKML}' se ha generado con éxito!")

    def ejecutar(self):
        """Punto de entrada: lee el XML y genera el KML"""
        self.leerXML()
        self.procesar()


if __name__ == "__main__":
    Xml2Kml("etapaEsquema.xml").ejecutar()