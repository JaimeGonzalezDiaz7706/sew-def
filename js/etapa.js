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

    dosCifras(numero) {
        if (numero < 10) {
            return "0" + numero;
        }
        return String(numero);
    }

    formatearDuracion(iso) {
        const duracion = iso.trim();
        if (!duracion.startsWith("PT")) {
            return iso;
        }

        // En PT10M57S faltan las horas, así que se muestran como 00.
        let resto = duracion.substring(2);
        let horas = 0;
        let minutos = 0;
        let segundos = 0;
        if (/^\d+H/.test(resto)) {
            horas = parseInt(resto, 10);
            resto = resto.substring(resto.indexOf("H") + 1);
        }
        if (/^\d+M/.test(resto)) {
            minutos = parseInt(resto, 10);
            resto = resto.substring(resto.indexOf("M") + 1);
        }
        if (resto !== "") {
            if (!/^\d+(\.\d+)?S$/.test(resto)) {
                return iso;
            }
            segundos = parseInt(resto, 10);
        }
        return this.dosCifras(horas) + ":" + this.dosCifras(minutos) + ":" + this.dosCifras(segundos);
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
        const rutas = [];
        for (const texto of this.texto(selector).split(",")) {
            const ruta = texto.trim();
            if (ruta !== "") {
                rutas.push(ruta);
            }
        }
        return rutas;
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
            src: "XML/altimetria.svg",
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
        this.ruta_kml = "XML/etapa.kml";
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

    leerPunto(coordenadas) {
        // En KML la longitud aparece antes que la latitud.
        const valores = coordenadas.trim().split(",");
        return {
            lon: Number(valores[0]),
            lat: Number(valores[1]),
            alt: Number(valores[2])
        };
    }

    procesarArchivoKML() {
        const kml = $($.parseXML(this.xml));

        // La línea del recorrido (LineString) contiene todos los puntos ordenados por distancia
        const recorrido = kml.find("LineString > coordinates").text().trim();
        this.puntos_kml = [];
        for (const punto of recorrido.split(/\s+/)) {
            this.puntos_kml.push(this.leerPunto(punto));
        }

        const placemarkSalida = kml.find("Placemark").filter(function () {
            return $(this).find("name").first().text().startsWith("Salida");
        }).first();
        this.salida = this.leerPunto(placemarkSalida.find("coordinates").text());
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