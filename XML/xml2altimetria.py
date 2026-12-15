# -*- coding: utf-8 -*-
"""
xml2altimetria.py - Conversión de etapaEsquema.xml a altimetria.svg
Universidad de Oviedo - Software y Estándares para la Web

Genera el perfil altimétrico de la etapa como polilínea SVG, obteniendo
las distancias y altitudes del XML mediante expresiones XPath.
(Basado en la plantilla de teoría 02030-SVG.py)
"""

import math
import re
import sys
import xml.etree.ElementTree as ET


class Svg:
    """
    Genera archivos SVG con rectángulos, círculos, líneas, polilíneas y texto.
    Los atributos se pasan como diccionario para poder usar nombres con guion
    (stroke-width, font-family, font-size...), que son los válidos en SVG.
    """

    def __init__(self, ancho, alto):
        """Crea el elemento raíz, el espacio de nombres y la versión"""
        self.raiz = ET.Element(
            "svg",
            {
                "xmlns": "http://www.w3.org/2000/svg",
                "version": "1.1",
                "viewBox": f"0 0 {ancho} {alto}",
                "width": "640",
                "height": f"{alto / (ancho / 640):.2f}".rstrip("0").rstrip("."),
            },
        )

    def addRect(self, x, y, width, height, fill, strokeWidth, stroke):
        """Añade un elemento rect"""
        ET.SubElement(
            self.raiz,
            "rect",
            {
                "x": str(x),
                "y": str(y),
                "width": str(width),
                "height": str(height),
                "fill": fill,
                "stroke-width": str(strokeWidth),
                "stroke": stroke,
            },
        )

    def addCircle(self, cx, cy, r, fill, stroke="black", strokeWidth="1"):
        """Añade un elemento circle"""
        ET.SubElement(
            self.raiz,
            "circle",
            {
                "cx": f"{cx:.2f}",
                "cy": f"{cy:.2f}",
                "r": str(r),
                "fill": fill,
                "stroke": stroke,
                "stroke-width": str(strokeWidth),
            },
        )

    def addLine(self, x1, y1, x2, y2, stroke, strokeWidth, dash=None):
        """Añade un elemento line (opcionalmente discontinuo)"""
        atributos = {
            "x1": f"{x1:.2f}",
            "y1": f"{y1:.2f}",
            "x2": f"{x2:.2f}",
            "y2": f"{y2:.2f}",
            "stroke": stroke,
            "stroke-width": str(strokeWidth),
        }
        if dash:
            atributos["stroke-dasharray"] = dash
        ET.SubElement(self.raiz, "line", atributos)

    def addPolyline(self, points, stroke, strokeWidth, fill):
        """Añade un elemento polyline"""
        ET.SubElement(
            self.raiz,
            "polyline",
            {
                "points": points,
                "stroke": stroke,
                "stroke-width": str(strokeWidth),
                "stroke-linejoin": "round",
                "fill": fill,
            },
        )

    def addText(
        self,
        texto,
        x,
        y,
        fontFamily,
        fontSize,
        anchor="start",
        rotacion=None,
        fill="black",
        peso="normal",
    ):
        """Añade un elemento text (horizontal o rotado)"""
        atributos = {
            "x": f"{x:.2f}",
            "y": f"{y:.2f}",
            "font-family": fontFamily,
            "font-size": str(fontSize),
            "font-weight": peso,
            "text-anchor": anchor,
            "fill": fill,
        }
        if rotacion is not None:
            atributos["transform"] = f"rotate({rotacion} {x:.2f} {y:.2f})"
        ET.SubElement(self.raiz, "text", atributos).text = texto

    def escribir(self, nombreArchivoSVG):
        """Escribe el archivo SVG con declaración y codificación"""
        arbol = ET.ElementTree(self.raiz)
        ET.indent(arbol)
        arbol.write(nombreArchivoSVG, encoding="utf-8", xml_declaration=True)

    def ver(self):
        """Muestra los elementos del SVG. Se utiliza para depurar"""
        print("\nElemento raiz = ", self.raiz.tag)
        print("Atributos = ", self.raiz.attrib)
        for hijo in self.raiz.findall(".//*"):  # Expresión XPath
            print("Elemento = ", hijo.tag, hijo.attrib)


class Xml2Altimetria:
    """
    Procesa etapaEsquema.xml mediante expresiones XPath y dibuja
    el perfil altimétrico de la etapa en altimetria.svg
    """

    NS = {"u": "http://www.uniovi.es"}

    # Expresiones XPath (relativas a <etapa>)
    XPATH_ETAPA = ".//u:etapa"
    XPATH_NOMBRE = "u:nombre"
    XPATH_LONGITUD = "u:longitud"
    XPATH_SALIDA = "u:lugarSalida"
    XPATH_META = "u:lugarMeta"
    XPATH_HITOS = "u:hitos/*"
    XPATH_ANONIMOS = "u:puntosAnonimos/u:puntoAnonimo"

    # Dimensiones del dibujo (px)
    ANCHO = 1100
    ALTO = 520
    MARGEN_IZQ = 80
    MARGEN_DER = 40
    MARGEN_SUP = 90
    MARGEN_INF = 80

    FUENTE = "Verdana, Arial, sans-serif"

    def __init__(self, archivoXML, archivoSVG="altimetria.svg"):
        self.archivoXML = archivoXML
        self.archivoSVG = archivoSVG
        self.raiz = None
        self.etapa = None
        self.svg = Svg(self.ANCHO, self.ALTO)
        self.puntos = []  # (distancia_km, altitud_m, nombre, es_hito)
        self.longitud = 0.0
        self.alt_min = 0.0
        self.alt_max = 0.0
        self.paso_alt = 10

    # ------------------------------------------------------------------
    # Lectura del XML
    # ------------------------------------------------------------------
    def leerXML(self):
        """Carga el árbol DOM en memoria y localiza la etapa con XPath"""
        try:
            arbol = ET.parse(self.archivoXML)
            self.raiz = arbol.getroot()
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

    def limpiar_texto(self, elemento, por_defecto=""):
        """Texto del elemento sin saltos de línea ni espacios sobrantes"""
        if elemento is None or elemento.text is None:
            return por_defecto
        texto = " ".join(elemento.text.split())
        return texto if texto else por_defecto

    def obtener_altitud(self, elemento):
        """Altitud en metros (atributo metrosAltitud)"""
        try:
            return float(elemento.attrib.get("metrosAltitud", "0"))
        except ValueError:
            return 0.0

    def obtener_distancia(self, elemento):
        """Distancia en km desde la salida: atributo distanciakm o 'km X' del texto"""
        dist = elemento.attrib.get("distanciakm")
        if dist is None and elemento.text:
            m = re.search(r"km\s*([\d.]+)", elemento.text)
            if m:
                dist = m.group(1)
        try:
            return float(dist)
        except (TypeError, ValueError):
            return None

    def obtener_longitud_etapa(self):
        """Longitud total de la etapa en km, obtenida con XPath"""
        longitud = self.etapa.find(self.XPATH_LONGITUD, self.NS)
        try:
            return float(longitud.text.strip())
        except (AttributeError, ValueError):
            return None

    def obtener_puntos(self):
        """Extrae con XPath todos los puntos (distancia, altitud) de la etapa"""
        puntos = []

        # Salida -> km 0
        salida = self.etapa.find(self.XPATH_SALIDA, self.NS)
        if salida is not None:
            puntos.append(
                (0.0, self.obtener_altitud(salida),
                 self.limpiar_texto(salida, "Salida"), False)
            )

        # Hitos (puerto, sprint, punto intermedio...)
        for hito in self.etapa.findall(self.XPATH_HITOS, self.NS):
            dist = self.obtener_distancia(hito)
            if dist is None:
                print("Aviso: hito sin distancia, se ignora")
                continue
            puntos.append(
                (dist, self.obtener_altitud(hito),
                 self.limpiar_texto(hito, "Hito"), True)
            )

        # Puntos anónimos
        for pa in self.etapa.findall(self.XPATH_ANONIMOS, self.NS):
            dist = self.obtener_distancia(pa)
            if dist is None:
                print("Aviso: punto anónimo sin distancia, se ignora")
                continue
            puntos.append(
                (dist, self.obtener_altitud(pa),
                 self.limpiar_texto(pa, "Punto"), False)
            )

        # Meta -> longitud de la etapa
        meta = self.etapa.find(self.XPATH_META, self.NS)
        longitud = self.obtener_longitud_etapa()
        if meta is not None:
            if longitud is None:
                longitud = max([p[0] for p in puntos], default=0.0)
            puntos.append(
                (longitud, self.obtener_altitud(meta),
                 self.limpiar_texto(meta, "Meta"), False)
            )

        puntos.sort(key=lambda p: p[0])
        self.puntos = puntos
        self.longitud = longitud if longitud else max(p[0] for p in puntos)

    # ------------------------------------------------------------------
    # Escalas
    # ------------------------------------------------------------------
    def calcular_escalas(self):
        """Calcula el rango de altitudes y el paso de las líneas horizontales"""
        alts = [p[1] for p in self.puntos]
        minimo, maximo = min(alts), max(alts)
        rango = max(maximo - minimo, 1.0)

        self.paso_alt = 10
        for paso in (5, 10, 20, 50, 100, 200, 500):
            self.paso_alt = paso
            if rango / paso <= 6:
                break

        self.alt_min = math.floor(minimo / self.paso_alt) * self.paso_alt
        self.alt_max = math.ceil(maximo / self.paso_alt) * self.paso_alt
        if self.alt_max == self.alt_min:
            self.alt_max = self.alt_min + self.paso_alt

    def paso_km(self):
        """Separación de las líneas verticales según la longitud de la etapa"""
        if self.longitud <= 15:
            return 1
        if self.longitud <= 60:
            return 5
        return 10

    def x(self, distancia):
        """Convierte kilómetros a coordenada X del SVG"""
        ancho_util = self.ANCHO - self.MARGEN_IZQ - self.MARGEN_DER
        return self.MARGEN_IZQ + distancia / self.longitud * ancho_util

    def y(self, altitud):
        """Convierte metros a coordenada Y del SVG (el eje crece hacia abajo)"""
        alto_util = self.ALTO - self.MARGEN_SUP - self.MARGEN_INF
        fraccion = (altitud - self.alt_min) / (self.alt_max - self.alt_min)
        return self.MARGEN_SUP + (1 - fraccion) * alto_util

    # ------------------------------------------------------------------
    # Dibujo
    # ------------------------------------------------------------------
    def dibujar_fondo_y_titulo(self):
        """Fondo blanco y títulos"""
        self.svg.addRect(0, 0, self.ANCHO, self.ALTO, "white", 0, "white")

        nombre = self.limpiar_texto(
            self.etapa.find(self.XPATH_NOMBRE, self.NS), "Etapa"
        )
        numero = self.limpiar_texto(self.etapa.find("u:numero", self.NS), "")
        titulo = f"Etapa {numero}: {nombre}" if numero else nombre

        self.svg.addText(titulo, self.ANCHO / 2, 35, self.FUENTE, 22,
                         anchor="middle", peso="bold")
        self.svg.addText(
            f"Altimetría - {self.longitud:g} km", self.ANCHO / 2, 60,
            self.FUENTE, 15, anchor="middle", fill="#555555",
        )

    def dibujar_ejes(self):
        """Líneas horizontales (altitud) y verticales (kilómetros) con sus textos"""
        izq = self.MARGEN_IZQ
        der = self.ANCHO - self.MARGEN_DER
        arriba = self.MARGEN_SUP
        abajo = self.ALTO - self.MARGEN_INF

        # Líneas horizontales y etiquetas de altitud
        alt = self.alt_min
        while alt <= self.alt_max + 1e-9:
            y = self.y(alt)
            self.svg.addLine(izq, y, der, y, "#cccccc", 1, dash="4,3")
            self.svg.addText(f"{alt:g} m", izq - 10, y + 4, self.FUENTE, 12,
                             anchor="end")
            alt += self.paso_alt

        # Líneas verticales y etiquetas de kilómetros
        paso = self.paso_km()
        km = 0
        while km <= self.longitud + 1e-9:
            x = self.x(km)
            self.svg.addLine(x, arriba, x, abajo, "#cccccc", 1, dash="4,3")
            self.svg.addText(f"{km:g}", x, abajo + 20, self.FUENTE, 12,
                             anchor="middle")
            km += paso

        # Marco de ejes
        self.svg.addLine(izq, arriba, izq, abajo, "black", 2)
        self.svg.addLine(izq, abajo, der, abajo, "black", 2)

        # Títulos de ejes (el vertical va rotado)
        self.svg.addText("Distancia (km)", (izq + der) / 2, abajo + 50,
                         self.FUENTE, 14, anchor="middle")
        self.svg.addText("Altitud (m)", 22, (arriba + abajo) / 2,
                         self.FUENTE, 14, anchor="middle", rotacion=-90)

    def dibujar_perfil(self):
        """Polilínea cerrada con relleno (efecto suelo) y línea del perfil"""
        abajo = self.ALTO - self.MARGEN_INF
        vertices = [(self.x(p[0]), self.y(p[1])) for p in self.puntos]

        # Polilínea cerrada para el relleno
        cerrada = (
            [(vertices[0][0], abajo)] + vertices + [(vertices[-1][0], abajo)]
        )
        puntos_relleno = " ".join(f"{x:.2f},{y:.2f}" for x, y in cerrada)
        self.svg.addPolyline(puntos_relleno, "none", 0, "#c8e6c9")

        # Línea superior del perfil
        puntos_linea = " ".join(f"{x:.2f},{y:.2f}" for x, y in vertices)
        self.svg.addPolyline(puntos_linea, "#1b5e20", 3, "none")

    def dibujar_hitos(self):
        """Marca los hitos sobre el perfil con un círculo y una etiqueta"""
        for dist, alt, nombre, es_hito in self.puntos:
            if not es_hito:
                continue
            x, y = self.x(dist), self.y(alt)
            self.svg.addLine(x, y, x, y - 30, "#1565c0", 1)
            self.svg.addCircle(x, y, 5, "#1565c0", "white", 2)
            etiqueta = nombre.split(" - ")[0]
            self.svg.addText(f"{etiqueta} (km {dist:g})", x, y - 36,
                             self.FUENTE, 12, anchor="middle", peso="bold",
                             fill="#1565c0")

    def dibujar_salida_meta(self):
        """Etiquetas de salida y meta en los extremos del perfil"""
        abajo = self.ALTO - self.MARGEN_INF
        primero, ultimo = self.puntos[0], self.puntos[-1]
        self.svg.addText("SALIDA", self.x(primero[0]) + 6, abajo - 8,
                         self.FUENTE, 11, peso="bold", fill="#b71c1c")
        self.svg.addText("META", self.x(ultimo[0]) - 6, abajo - 8,
                         self.FUENTE, 11, anchor="end", peso="bold",
                         fill="#b71c1c")

    # ------------------------------------------------------------------
    # Ejecución
    # ------------------------------------------------------------------
    def procesar(self):
        """Extrae los datos, calcula escalas y dibuja el perfil"""
        self.obtener_puntos()
        if len(self.puntos) < 2 or self.longitud <= 0:
            print("No hay datos suficientes para generar la altimetría")
            sys.exit(1)

        self.calcular_escalas()
        self.dibujar_fondo_y_titulo()
        self.dibujar_ejes()
        self.dibujar_perfil()
        self.dibujar_hitos()
        self.dibujar_salida_meta()

        self.svg.escribir(self.archivoSVG)
        print(f"¡El archivo '{self.archivoSVG}' se ha generado con éxito!")

    def ejecutar(self):
        """Punto de entrada: lee el XML y genera el SVG"""
        self.leerXML()
        self.procesar()


if __name__ == "__main__":
    Xml2Altimetria("etapaEsquema.xml").ejecutar()