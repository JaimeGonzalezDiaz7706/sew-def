"use strict";

class Formulario {
    puntuacion;
    dureza;
    descripcion;
    usuario;

    constructor() {
        this.puntuacion = 0;
        this.dureza = "";
        this.descripcion = "";
        this.usuario = "";
        document.querySelector('button[type="submit"]')
                .addEventListener("click", this.analizar.bind(this));
    }

    analizar(event) {
        event.preventDefault();
        const form = event.target.closest("form");
        if (!form.reportValidity()) {
            return;
        }
        this.puntuacion = 0;

        // Preguntas de texto/selección: se comparan como cadena
        const textuales = [
            'select[name="lugar-salida"]',
            'select[name="lugar-llegada"]'
        ];
        textuales.forEach(selector => {
            const campo = form.querySelector(selector);
            if (campo.value === campo.dataset.respuesta) {
                this.puntuacion++;
            }
        });

        // Preguntas numéricas y fecha
        const numericas = [
            'input[name="numero-etapa"]',
            'input[name="distancia-etapa"]',
            'input[name="desnivel-etapa"]'
        ];
        numericas.forEach(selector => {
            const campo = form.querySelector(selector);
            if (Number(campo.value) === Number(campo.dataset.respuesta)) {
                this.puntuacion++;
            }
        });

        const fecha = form.querySelector('input[name="fecha-etapa"]');
        if (fecha.value === fecha.dataset.respuesta) {
            this.puntuacion++;
        }

        // Radios: la respuesta correcta está en el fieldset que agrupa los radios
        const tipo = form.querySelector('input[name="tipo-etapa"]:checked');
        const grupoTipo = form.querySelector("fieldset[data-respuesta]");
        if (tipo !== null && tipo.value === grupoTipo.dataset.respuesta) {
            this.puntuacion++;
        }

        // Respuestas que no puntúan pero se usan en el mensaje
        this.dureza = form.querySelector('input[name="dificultad-etapa"]').value;
        this.descripcion = form.querySelector('textarea[name="descripcion-etapa"]').value;
        this.usuario = form.querySelector('input[name="nombre-participante"]').value;

        this.calificar(form);
    }

    calificar(form) {
        const anterior = document.getElementById("calificacion");
        if (anterior !== null) {
            anterior.remove();
        }
        const parrafo = document.createElement("p");
        parrafo.id = "calificacion";
        parrafo.textContent = `${this.usuario} has obtenido ${this.puntuacion} puntos, ` +
            `la dureza que has asignado a la etapa es ${this.dureza} y tu descripción ${this.descripcion}`;
        form.insertAdjacentElement("afterend", parrafo);
    }
}

const formulario = new Formulario();