"use strict";

class Etapa {
    xml;
    datos;

    constructor() {
        this.xml = "";
        this.datos = null;
        document.querySelector("#archivoXML")
            .addEventListener("change", this.cargarArchivo.bind(this));
    }

    cargarArchivo(evento) {
        const archivo = evento.target.files[0];
        if (!archivo || !archivo.name.toLowerCase().endsWith(".xml")) {
            return;
        }
        const lector = new FileReader();
        lector.onload = () => {
            this.xml = lector.result;
            this.procesarXML();
        };
        lector.readAsText(archivo);
    }

    procesarXML() {
        this.datos = $($.parseXML(this.xml));
        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();
        const cargador = new CargadorKML();
        cargador.leerArchivoKML();
        this.limpiarSelector();
    }

    // ---------- utilidades ----------
    texto(selector) {
        return this.datos.find(selector).first().text().trim();
    }

    formatearFecha(fechaISO) {
        const [anio, mes, dia] = fechaISO.split("-");
        return dia + "/" + mes + "/" + anio;
    }

    formatearDuracion(iso) {
        const partes = /^PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+(?:\.\d+)?)S)?$/.exec(iso.trim());
        if (partes === null) {
            return iso;
        }
        const dos = n => String(Math.floor(Number(n || 0))).padStart(2, "0");
        return dos(partes[1]) + ":" + dos(partes[2]) + ":" + dos(partes[3]);
    }

    coordenadas(selector) {
        const lugar = this.datos.find(selector).first();
        return lugar.attr("gradosLatitud") + ", " + lugar.attr("gradosLongitud") +
            " (altitud " + lugar.attr("metrosAltitud") + " m)";
    }

    // ---------- secciones ----------
    actualizarTitulo() {
        const numero = this.texto("etapa > numero");
        const salida = this.texto("etapa > ciudadInicial");
        const meta = this.texto("etapa > ciudadFinal");
        const fecha = this.formatearFecha(this.texto("etapa > fecha"));
        $("main > h2").first().text("Etapa " + numero + ": " + salida + " a " + meta + " (" + fecha + ")");
    }

    generarInformacionGeneral() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Datos"));

        const lista = $("<ul></ul>");
        lista.append($("<li></li>").text("Longitud: " + this.texto("etapa > longitud") + " km"));
        lista.append($("<li></li>").text("Desnivel: " + this.texto("etapa > desnivel") + " m"));
        lista.append($("<li></li>").text("Coordenadas de la salida: " + this.coordenadas("etapa > lugarSalida")));
        lista.append($("<li></li>").text("Coordenadas de la meta: " + this.coordenadas("etapa > lugarMeta")));
        lista.append($("<li></li>").text("Tiempo del ganador (" + this.texto("etapa > ganador") + "): " +
            this.formatearDuracion(this.texto("etapa > tiempo"))));
        seccion.append(lista);

        seccion.append($("<h4></h4>").text("Referencias"));
        const referencias = $("<ul></ul>");
        this.datos.find("referencias > referencia").each(function () {
            const url = $(this).text().trim();
            const enlace = $("<a></a>").attr({ href: url, target: "_blank" }).text(url);
            referencias.append($("<li></li>").append(enlace));
        });
        seccion.append(referencias);

        $("main > h2").first().after(seccion);
    }

    generarClasificaciones() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Clasificaciones"));

        const crearLista = (titulo, selector) => {
            seccion.append($("<h4></h4>").text(titulo));
            const lista = $("<ol></ol>");
            this.datos.find(selector + " > clasificado").each(function () {
                lista.append($("<li></li>").text($(this).text().trim()));
            });
            seccion.append(lista);
        };
        crearLista("Clasificación de la etapa", "tresPrimerosEtapa");
        crearLista("Clasificación general", "tresPrimerosGeneral");

        seccion.append($("<h4></h4>").text("Clasificación general por equipos"));
        const equipos = $("<ol></ol>");
        const clase = this;
        this.datos.find("tresPrimerosEquipos > equipo").each(function () {
            const equipo = $(this);
            const nombre = equipo.find("nombreEquipo").text().trim();
            const tiempo = clase.formatearDuracion(equipo.find("tiempoEquipo").text());
            const diferencia = clase.formatearDuracion(equipo.find("diferenciaEquipo").text());
            equipos.append($("<li></li>").text(nombre + " - " + tiempo + " (+" + diferencia + ")"));
        });
        seccion.append(equipos);

        $("main").append(seccion);
    }

    listaRutas(selector) {
        return this.texto(selector).split(",").map(ruta => ruta.trim()).filter(ruta => ruta !== "");
    }

    generarMultimedia() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Multimedia"));

        this.listaRutas("etapa > fotos").forEach((ruta, indice) => {
            seccion.append($("<img>").attr({
                src: ruta,
                alt: "Fotografía " + (indice + 1) + " de la etapa"
            }));
        });
        this.listaRutas("etapa > videos").forEach(ruta => {
            seccion.append($("<video></video>").attr({ src: ruta, controls: "controls" }));
        });
        this.listaRutas("etapa > sonidos").forEach(ruta => {
            seccion.append($("<audio></audio>").attr({ src: ruta, controls: "controls" }));
        });

        $("main").append(seccion);
    }

    generarAltimetria() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Altimetría"));
        seccion.append($("<img>").attr({
            src: "xml/altimetria.svg",
            alt: "Gráfico de la altimetría de la etapa"
        }));
        $("main").append(seccion);
    }

    limpiarSelector() {
        $("label[for='archivoXML']").remove();
        $("#archivoXML").remove();
    }
}

class CargadorKML {
    ruta_kml;
    xml;
    puntos_kml;
    salida;

    constructor() {
        this.ruta_kml = "xml/etapa.kml";
        this.xml = "";
        this.puntos_kml = [];
        this.salida = null;
    }

    async leerArchivoKML() {
        try {
            const respuesta = await fetch(this.ruta_kml);
            if (!respuesta.ok) {
                throw new Error("Error " + respuesta.status + " al leer " + this.ruta_kml);
            }
            this.xml = await respuesta.text();
            this.procesarArchivoKML();
            this.insertarCapaKML();
        } catch (error) {
            console.error(error);
        }
    }

    procesarArchivoKML() {
        const kml = $($.parseXML(this.xml));

        // La línea del recorrido (LineString) contiene todos los puntos ordenados por distancia
        this.puntos_kml = kml.find("LineString > coordinates").text().trim().split(/\s+/)
            .map(punto => {
                const [lon, lat, alt] = punto.split(",").map(Number);
                return { lat: lat, lon: lon, alt: alt };
            });

        const placemarkSalida = kml.find("Placemark").filter(function () {
            return $(this).find("name").first().text().startsWith("Salida");
        }).first();
        const [lon, lat, alt] = placemarkSalida.find("coordinates").text().trim().split(",").map(Number);
        this.salida = { lat: lat, lon: lon, alt: alt };
    }

    insertarCapaKML() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Mapa dinámico"));
        const contenedor = $("<div></div>");
        seccion.append(contenedor);
        $("main").append(seccion);

        const mapa = L.map(contenedor[0]).setView([this.salida.lat, this.salida.lon], 15);
        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap contributors"
        }).addTo(mapa);

        L.marker([this.salida.lat, this.salida.lon]).addTo(mapa);

        const linea = L.polyline(this.puntos_kml.map(p => [p.lat, p.lon]), { color: "red", weight: 4 }).addTo(mapa);
        mapa.fitBounds(linea.getBounds()); // zoom adecuado para ver todo el recorrido
    }
}

const etapa = new Etapa();