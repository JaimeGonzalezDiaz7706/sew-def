"use strict";

class Buscador {

    constructor() {
        const lupa = document.querySelector("search label img");
        lupa.addEventListener("click", this.buscar.bind(this));

        const entrada = document.querySelector("search input");
        entrada.addEventListener("keypress", (event) => {
            if (event.key === "Enter") {
                this.buscar();
            }
        });
    }

    buscar() {
        this.limpiar_busqueda();

        const resultados = [];
        const texto = document.querySelector("search input").value.trim();

        if (texto !== "") {
            // Se escapan los caracteres especiales para que "(" o "." no rompan la RegExp
            const escapado = texto.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
            const regexp = new RegExp(escapado, "gi");

            const recorrido = document.createTreeWalker(
                document.querySelector("body"), NodeFilter.SHOW_TEXT);

            let nodo = recorrido.nextNode();
            while (nodo) {
                regexp.lastIndex = 0; // con la bandera 'g', test() conserva estado
                if (regexp.test(nodo.textContent)) {
                    resultados.push(nodo);
                }
                nodo = recorrido.nextNode();
            }

            resultados.forEach(n => {
                const nuevoTexto = n.textContent.replaceAll(regexp, "<mark>$&</mark>");
                n.parentElement.innerHTML = nuevoTexto;
            });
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