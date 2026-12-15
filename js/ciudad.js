"use strict";

class Ciudad {
    nombre;
    pais;
    gentilicio;
    cantidadPoblacion;
    coordenadas;
    latitudSalida;
    longitudSalida;
    apiKey;
    xml;

    constructor(nombre, pais, gentilicio) {
        this.nombre = nombre;
        this.pais = pais;
        this.gentilicio = gentilicio;
        this.cantidadPoblacion = "";
        this.coordenadas = "";
        // Coordenadas de la zona de salida de la etapa (lugarSalida del XML)
        this.latitudSalida = 43.739711;
        this.longitudSalida = 7.427342;
        this.apiKey = "TU_API_KEY"; // appid obtenido en https://openweathermap.org/
        this.xml = null;
    }

    rellenarAtributos(cantidadPoblacion, coordenadas) {
        this.cantidadPoblacion = cantidadPoblacion;
        this.coordenadas = coordenadas;
    }

    getCiudad() {
        return this.nombre;
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return `<ul>
            <li>Gentilicio: ${this.gentilicio}</li>
            <li>Población: ${this.cantidadPoblacion} habitantes</li>
        </ul>`;
    }

    escribeCoordenadas() {
        let seccion = document.querySelector("section");
        let parrafo = document.createElement("p");
        parrafo.textContent = "Coordenadas de " + this.nombre + ": " + this.coordenadas;
        seccion.appendChild(parrafo);
    }

    getMeteorologia() {
        $.ajax({
            url: "https://api.openweathermap.org/data/2.5/weather",
            dataType: "xml",
            method: "GET",
            data: {
                lat: this.latitudSalida,
                lon: this.longitudSalida,
                mode: "xml",
                units: "metric",
                lang: "es",
                appid: this.apiKey
            },
            success: function (datos) {
                this.xml = datos;
                this.procesarXML();
            }.bind(this),
            error: function () {
                console.error("No se ha podido obtener la información meteorológica");
            }
        });
    }

    procesarXML() {
        const datos = $(this.xml);
        const meteo = {
            temperatura: datos.find("temperature").attr("value"),
            sensacion: datos.find("feels_like").attr("value"),
            humedad: datos.find("humidity").attr("value"),
            presion: datos.find("pressure").attr("value"),
            velocidadViento: datos.find("wind speed").attr("value"),
            direccionViento: datos.find("wind direction").attr("value"),
            amanecer: datos.find("sun").attr("rise"),
            atardecer: datos.find("sun").attr("set"),
            icono: datos.find("weather").attr("icon"),
            descripcion: datos.find("weather").attr("value")
        };
        this.mostrarMeteorologia(meteo);
    }

    formatearHora(fechaUTC) {
        // OpenWeatherMap devuelve la hora de sol en UTC, sin indicador de zona
        return new Date(fechaUTC + "Z").toLocaleTimeString("es-ES", {
            timeZone: "Europe/Monaco",
            hour: "2-digit",
            minute: "2-digit"
        });
    }

    mostrarMeteorologia(meteo) {
        const hoy = new Date().toLocaleDateString("es-ES", {
            day: "2-digit",
            month: "2-digit",
            year: "numeric"
        });

        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("El tiempo meteorológico hoy (" + hoy + ")"));
        seccion.append($("<img>").attr({
            src: "https://openweathermap.org/img/wn/" + meteo.icono + "@2x.png",
            alt: "Icono del tiempo: " + meteo.descripcion
        }));

        const lista = $("<ul></ul>");
        lista.append($("<li></li>").text("Temperatura actual: " + meteo.temperatura + " °C"));
        lista.append($("<li></li>").text("Sensación térmica: " + meteo.sensacion + " °C"));
        lista.append($("<li></li>").text("Humedad: " + meteo.humedad + " %"));
        lista.append($("<li></li>").text("Presión atmosférica: " + meteo.presion + " hPa"));
        lista.append($("<li></li>").text("Velocidad del viento: " + meteo.velocidadViento + " m/s"));
        lista.append($("<li></li>").text("Dirección del viento: " + meteo.direccionViento + " °"));
        lista.append($("<li></li>").text("Salida del sol: " + this.formatearHora(meteo.amanecer)));
        lista.append($("<li></li>").text("Puesta del sol: " + this.formatearHora(meteo.atardecer)));
        seccion.append(lista);

        $("main").append(seccion);
    }
}

const ciudad = new Ciudad("Mónaco", "Mónaco", "monegasco");
ciudad.rellenarAtributos(39150, "43.7384, 7.4246");

let seccionCiudad = document.createElement("section");

let h3 = document.createElement("h3");
h3.textContent = ciudad.getCiudad() + " (" + ciudad.getPais() + ")";
seccionCiudad.appendChild(h3);

seccionCiudad.insertAdjacentHTML("beforeend", ciudad.getInformacionSecundaria());

document.querySelector("h2").insertAdjacentElement("afterend", seccionCiudad);

ciudad.escribeCoordenadas();
ciudad.getMeteorologia();