"use strict";

class Ciclista {
    nombre;
    apellidos;
    dorsal;
    fechaNacimiento;
    nacionalidad;
    nacionalidadCodigo;

    constructor(nombre, apellidos, dorsal, fechaNacimiento, nacionalidad, nacionalidadCodigo) {
        this.nombre = nombre;
        this.apellidos = apellidos;
        this.dorsal = dorsal;
        this.fechaNacimiento = fechaNacimiento;
        this.nacionalidad = nacionalidad;
        this.nacionalidadCodigo = nacionalidadCodigo;
    }

    getNombreCompleto() {
        return `${this.nombre} - ${this.apellidos}`;
    }

    getDorsal() {
        return this.dorsal;
    }

    getInformacionAdicional() {
        return `${this.fechaNacimiento}, ${this.nacionalidad}`;
    }
}

class Equipo {
    nombre;
    codigoUci;
    pais;
    gerente;
    categoria;
    paginaWeb;
    alineacion;

    constructor(nombre, codigoUci, pais) {
        this.nombre = nombre;
        this.codigoUci = codigoUci;
        this.pais = pais;
        this.gerente = "";
        this.categoria = "";
        this.paginaWeb = "";
        this.alineacion = [];
    }

    rellenarAtributos(gerente, categoria, paginaWeb) {
        this.gerente = gerente;
        this.categoria = categoria;
        this.paginaWeb = paginaWeb;
    }

    datosBasicos() {
        return this.nombre + " (" + this.codigoUci + ")";
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return `<ul>
            <li>Director: ${this.gerente}</li>
            <li>Categoría: ${this.categoria}</li>
        </ul>`;
    }

    getPaginaWeb() {
        let seccion = document.querySelector("main > section");
        let parrafo = document.createElement("p");
        let enlace = document.createElement("a");
        enlace.href = this.paginaWeb;
        enlace.textContent = "Ficha oficial del equipo en La Vuelta";
        enlace.target = "_blank";
        parrafo.appendChild(enlace);
        seccion.appendChild(parrafo);
    }

    async leerEquipo() {
        const respuesta = await fetch("js/lavuelta.json");
        const datos = await respuesta.json();
        const equipoLeido = datos.equipos.find(e => e.codigo_uci === this.codigoUci);
        this.alinearCiclistas(equipoLeido);
        this.mostrarAlineacion();
    }

    alinearCiclistas(equipoLeido) {
        equipoLeido.corredores.forEach(c => {
            this.alineacion.push(new Ciclista(
                c.nombre,
                c.apellidos,
                c.dorsal,
                c.fecha_nacimiento,
                c.nacionalidad,
                c.nacionalidad_codigo
            ));
        });
    }

    mostrarAlineacion() {
        const ordenados = this.alineacion.slice();
        ordenados.sort(function (primero, segundo) {
            return primero.getDorsal() - segundo.getDorsal();
        });
        let html = "";
        ordenados.forEach(c => {
            html += `<article>
                <h4>${c.getNombreCompleto()}</h4>
                <img src="multimedia/FaviconCiclista.png" width="128" height="128"
                        alt="Imagen genérica que representa a un ciclista."/>
                <p>Dorsal nº${c.getDorsal()}</p>
                <p>${c.getInformacionAdicional()}</p>
            </article>`;
        });
        document.querySelector("main > section:last-of-type")
                .insertAdjacentHTML("beforeend", html);
    }
}

const equipo = new Equipo("Bahrain Victorious", "TBV", "Baréin");
equipo.rellenarAtributos("Vladimir Miholjević", "UCI WorldTeam", "https://www.lavuelta.es/es/equipo/TBV/bahrain-victorious");

let seccionEquipo = document.createElement("section");

let h3 = document.createElement("h3");
h3.textContent = equipo.datosBasicos() + " - " + equipo.getPais();
seccionEquipo.appendChild(h3);

seccionEquipo.insertAdjacentHTML("beforeend", equipo.getInformacionSecundaria());

document.querySelector("h2").insertAdjacentElement("afterend", seccionEquipo);

equipo.getPaginaWeb();
equipo.leerEquipo();