"use strict";

class Noticias {
    busqueda;
    url;
    apiKey;

    constructor(busqueda) {
        this.busqueda = busqueda;
        this.url = "https://api.thenewsapi.com/v1/news/all";
        this.apiKey = "w9DJsFtL8NVfE14vHjkdqjsiBxzEFlis8KixJQng";
    }

    buscar() {
        const parametros = new URLSearchParams({
            api_token: this.apiKey,
            search: this.busqueda,
            language: "es,en",
            limit: 3
        });
        return fetch(this.url + "?" + parametros.toString())
            .then(respuesta => {
                if (!respuesta.ok) {
                    throw new Error("Error " + respuesta.status + " al consultar TheNewsApi");
                }
                return respuesta.json();
            });
    }

    procesarInformacion(json) {
        const seccion = $("<section></section>");
        seccion.append($("<h2></h2>").text("Noticias"));

        const noticias = Array.isArray(json.data) ? json.data : [];
        if (noticias.length === 0) {
            seccion.append($("<p></p>").text("No se han encontrado noticias."));
        }

        noticias.forEach(noticia => {
            const articulo = $("<article></article>");
            articulo.append($("<h3></h3>").text(noticia.title));
            articulo.append($("<p></p>").text(noticia.description));
            const enlace = $("<a></a>")
                .attr({ href: noticia.url, target: "_blank" })
                .text("Fuente: " + noticia.source);
            articulo.append($("<p></p>").append(enlace));
            seccion.append(articulo);
        });

        $("main").append(seccion);
    }

    mostrarError() {
        const seccion = $("<section></section>");
        seccion.append($("<h2></h2>").text("Noticias"));
        seccion.append($("<p></p>").text("No se han podido cargar las noticias."));
        $("main").append(seccion);
    }
}

const noticias = new Noticias('"vuelta a españa" | "bahrain victorious"');
noticias.buscar()
    .then(json => noticias.procesarInformacion(json))
    .catch(error => {
        console.error(error);
        noticias.mostrarError();
    });