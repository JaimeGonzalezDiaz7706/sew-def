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
        // El sufijo _z devuelve imágenes de 640 px en el borde más grande
        this.fotografias = datos.items.slice(0, this.maximo + 1).map(item => ({
            url: item.media.m.replace(/_m\.(jpg|jpeg|png|gif)$/i, "_z.$1"),
            titulo: item.title.trim() !== "" ? item.title.trim() : "Fotografía de La Vuelta"
        }));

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