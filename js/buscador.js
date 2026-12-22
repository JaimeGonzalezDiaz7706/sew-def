"use strict";

class Buscador {

    constructor() {
        const lupa = document.querySelector("search label img");
        lupa.addEventListener("click", this.buscar.bind(this));

        const entrada = document.querySelector("search input");
        entrada.addEventListener("keypress", (event) => {
            if (event.key === "Enter") {
                this.buscar(event);
            }
        });
    }

    buscar(event) {
        event.preventDefault(); // Evita que la lupa devuelva el foco al buscador.
        this.limpiar_busqueda();

        const resultados = [];
        const texto = document.querySelector("search input").value.trim();

        if (texto !== "") {
            // Buscamos literalmente los signos que tienen significado en una expresión regular.
            const especiales = ".*+?^${}()|[]\\";
            let escapado = "";
            for (const caracter of texto) {
                if (especiales.includes(caracter)) {
                    escapado += "\\";
                }
                escapado += caracter;
            }
            const busqueda = new RegExp(escapado, "i");
            const separador = new RegExp("(" + escapado + ")", "i");

            const recorrido = document.createTreeWalker(
                document.querySelector("body"), NodeFilter.SHOW_TEXT);

            let nodo = recorrido.nextNode();
            while (nodo) {
                if (busqueda.test(nodo.textContent)) {
                    resultados.push(nodo);
                }
                nodo = recorrido.nextNode();
            }

            resultados.forEach(nodo => {
                // Las posiciones impares contienen las coincidencias.
                const partes = nodo.textContent.split(separador);
                for (let i = 0; i < partes.length; i++) {
                    if (i % 2 === 0) {
                        nodo.before(partes[i]);
                    } else {
                        const marca = document.createElement("mark");
                        marca.textContent = partes[i];
                        nodo.before(marca);
                    }
                }
                nodo.remove();
            });

            const primeraCoincidencia = document.querySelector("mark");
            if (primeraCoincidencia !== null) {
                primeraCoincidencia.scrollIntoView({ block: "center" });
            }
        }
    }

    limpiar_busqueda() {
        document.querySelectorAll("mark").forEach(marca => {
            marca.replaceWith(document.createTextNode(marca.textContent));
        });
        document.body.normalize();
    }
}

const buscador = new Buscador();
