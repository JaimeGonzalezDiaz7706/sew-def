"use strict";

class Carrusel {
    busqueda;
    actual;
    maximo;
    fotografias;

    constructor(busqueda) {
        this.busqueda = busqueda;
        this.actual = 0;
        this.maximo = 4;
        this.fotografias = [];
    }

    getFotografias() {
        $.ajax({
            url: "https://www.flickr.com/services/feeds/photos_public.gne",
            dataType: "jsonp",
            jsonp: "jsoncallback",
            data: {
                tags: this.busqueda,
                tagmode: "any",
                format: "json"
            },
            success: this.procesarJSONFotografias.bind(this),
            error: function () {
                console.error("No se han podido obtener las fotografías de Flickr");
            }
        });
    }

    procesarJSONFotografias(datos) {
        this.fotografias = [];
        for (let i = 0; i <= this.maximo && i < datos.items.length; i++) {
            const foto = datos.items[i];
            // Flickr usa el sufijo _z para las fotos de 640 px.
            let url = foto.media.m;
            const punto = url.lastIndexOf(".");
            const nombre = url.substring(0, punto);
            const extension = url.substring(punto);
            const formatos = [".jpg", ".jpeg", ".png", ".gif"];
            if (nombre.toLowerCase().endsWith("_m") && formatos.includes(extension.toLowerCase())) {
                url = nombre.substring(0, nombre.length - 2) + "_z" + extension;
            }
            let titulo = foto.title.trim();
            if (titulo === "") {
                titulo = "Fotografía de La Vuelta";
            }
            this.fotografias.push({ url: url, titulo: titulo });
        }

        if (this.fotografias.length === 0) {
            return;
        }
        this.maximo = this.fotografias.length - 1;
        this.mostrarFotografias();
    }

    mostrarFotografias() {
        const primera = this.fotografias[this.actual];
        const articulo = $("<article></article>");
        const encabezado = $("<h2></h2>").text("Instantáneas de LaVuelta");
        const imagen = $("<img>").attr({
            src: primera.url,
            alt: primera.titulo
        });

        articulo.append(encabezado, imagen);
        $("main > h2").first().after(articulo);

        setInterval(this.cambiarFotografia.bind(this), 3000);
    }

    cambiarFotografia() {
        this.actual = this.actual < this.maximo ? this.actual + 1 : 0;
        const foto = this.fotografias[this.actual];
        $("article h2 + img").attr({
            src: foto.url,
            alt: foto.titulo
        });
    }
}

const carrusel = new Carrusel("lavuelta");
carrusel.getFotografias();