// Ventana emergente con la información sintetizada de una habitación ("Más detalles").
//
// - Los datos llegan en atributos data-* del botón (generados por atributosHabitacion() en PHP),
//   así una comilla en la descripción nunca rompe el JavaScript.
// - Primero intenta abrir una ventana emergente con window.open. Si el navegador la bloquea
//   (window.open devuelve null), muestra un modal accesible dentro de la misma página.
// - La raíz del sitio llega desde PHP en window.RAIZ_SITIO: no hay rutas escritas a mano.
(function () {
    'use strict';

    var RAIZ = window.RAIZ_SITIO || (document.baseURI || '');
    var IMAGEN_RESPALDO = RAIZ + 'imagenes/habitaciones/sin_imagen.jpg';
    var elementoPrevio = null;   // botón que abrió el modal (para regresarle el foco)

    // ---------------------------------------------------------------
    // Utilidades
    // ---------------------------------------------------------------
    function escaparHtml(texto) {
        return String(texto)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function plural(n, singular, pluralTexto) {
        return n + ' ' + (n === 1 ? singular : pluralTexto);
    }

    function formatoPrecio(valor) {
        var numero = parseFloat(valor);
        if (isNaN(numero)) numero = 0;
        return '$' + numero.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MXN';
    }

    // Lee los atributos data-* del botón y los convierte en un objeto con textos listos para mostrar
    function leerDatos(boton) {
        var d = boton.dataset;
        var capacidad = parseInt(d.capacidad, 10) || 0;
        var disponibles = parseInt(d.disponibles, 10) || 0;
        return {
            codigo: d.codigo || '',
            categoria: d.categoria || '',
            imagen: d.imagen || IMAGEN_RESPALDO,
            filas: [
                ['Categoría', d.categoria || ''],
                ['Superficie', (parseInt(d.superficie, 10) || 0) + ' m²'],
                ['Capacidad', 'Hasta ' + plural(capacidad, 'persona', 'personas')],
                ['Camas', d.camas || ''],
                ['Disponibilidad', disponibles > 0
                    ? plural(disponibles, 'habitación disponible', 'habitaciones disponibles')
                    : 'Sin disponibilidad por el momento']
            ],
            precio: formatoPrecio(d.precio),
            descripcion: d.descripcion || ''
        };
    }

    // ---------------------------------------------------------------
    // 1. Ventana emergente (window.open)
    // ---------------------------------------------------------------
    function htmlVentana(datos) {
        var filas = datos.filas.map(function (fila) {
            return '<div class="modal-info"><span class="modal-etiqueta">' + escaparHtml(fila[0]) + ':</span> '
                 + '<span>' + escaparHtml(fila[1]) + '</span></div>';
        }).join('');

        return '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
            + '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            + '<title>Detalles de la habitación ' + escaparHtml(datos.codigo) + ' - Hotel Terminal Aérea</title>'
            + '<link rel="stylesheet" href="' + escaparHtml(RAIZ + 'estilos/modal.css') + '">'
            + '</head><body>'
            + '<div class="contenedor-modal">'
            + '<div class="modal-header"><p class="modal-hotel">Hotel Terminal Aérea</p>'
            + '<h1>' + escaparHtml(datos.categoria) + ' ' + escaparHtml(datos.codigo) + '</h1></div>'
            + '<div class="modal-imagen"><img src="' + escaparHtml(datos.imagen) + '" alt="Habitación ' + escaparHtml(datos.codigo) + '"'
            + ' onerror="this.onerror=null;this.src=\'' + escaparHtml(IMAGEN_RESPALDO) + '\';"></div>'
            + '<div class="modal-precio">' + escaparHtml(datos.precio) + ' por noche</div>'
            + filas
            + '<div class="modal-info modal-descripcion"><span class="modal-etiqueta">Descripción:</span>'
            + '<p>' + escaparHtml(datos.descripcion) + '</p></div>'
            + '<div class="modal-footer"><button type="button" class="btn-cerrar" onclick="window.close();">Cerrar</button></div>'
            + '</div></body></html>';
    }

    function abrirVentana(datos) {
        var ventana = null;
        try {
            ventana = window.open('', 'DetallesHabitacion', 'width=680,height=780,resizable=yes,scrollbars=yes');
        } catch (e) {
            ventana = null;
        }
        if (!ventana) return false;   // bloqueada por el navegador

        ventana.document.open();
        ventana.document.write(htmlVentana(datos));
        ventana.document.close();
        ventana.focus();
        return true;
    }

    // ---------------------------------------------------------------
    // 2. Respaldo: modal accesible dentro de la misma página
    // ---------------------------------------------------------------
    function obtenerModal() {
        var capa = document.getElementById('modal-detalles');
        if (capa) return capa;

        capa = document.createElement('div');
        capa.id = 'modal-detalles';
        capa.className = 'modal-capa';
        capa.hidden = true;
        capa.innerHTML =
            '<div class="modal-dialogo" role="dialog" aria-modal="true" aria-labelledby="modal-detalles-titulo" tabindex="-1">'
            + '<button type="button" class="modal-cerrar-x" aria-label="Cerrar">&times;</button>'
            + '<p class="modal-hotel">Hotel Terminal Aérea</p>'
            + '<h2 id="modal-detalles-titulo"></h2>'
            + '<img class="modal-dialogo-imagen" alt="">'
            + '<p class="modal-dialogo-precio"></p>'
            + '<dl class="modal-dialogo-datos"></dl>'
            + '<p class="modal-dialogo-descripcion"></p>'
            + '<div class="botones-formulario"><button type="button" class="btn btn-primario modal-cerrar">Cerrar</button></div>'
            + '</div>';
        document.body.appendChild(capa);

        // Cerrar con los botones, al hacer clic fuera del cuadro o con la tecla Escape
        capa.addEventListener('click', function (e) {
            if (e.target === capa || e.target.closest('.modal-cerrar, .modal-cerrar-x')) cerrarModal();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !capa.hidden) cerrarModal();
        });
        // Si la imagen no existe, se usa la de respaldo
        capa.querySelector('.modal-dialogo-imagen').addEventListener('error', function () {
            if (this.src !== IMAGEN_RESPALDO) this.src = IMAGEN_RESPALDO;
        });
        return capa;
    }

    function abrirModal(datos) {
        var capa = obtenerModal();
        var lista = capa.querySelector('.modal-dialogo-datos');

        // textContent evita interpretar como HTML cualquier dato de la habitación
        capa.querySelector('#modal-detalles-titulo').textContent = datos.categoria + ' ' + datos.codigo;
        var imagen = capa.querySelector('.modal-dialogo-imagen');
        imagen.src = datos.imagen;
        imagen.alt = 'Habitación ' + datos.codigo;
        capa.querySelector('.modal-dialogo-precio').textContent = datos.precio + ' por noche';
        capa.querySelector('.modal-dialogo-descripcion').textContent = datos.descripcion;

        lista.innerHTML = '';
        datos.filas.forEach(function (fila) {
            var dt = document.createElement('dt');
            var dd = document.createElement('dd');
            dt.textContent = fila[0];
            dd.textContent = fila[1];
            lista.appendChild(dt);
            lista.appendChild(dd);
        });

        elementoPrevio = document.activeElement;
        capa.hidden = false;
        document.body.classList.add('modal-abierto');
        capa.querySelector('.modal-cerrar').focus();
    }

    function cerrarModal() {
        var capa = document.getElementById('modal-detalles');
        if (!capa) return;
        capa.hidden = true;
        document.body.classList.remove('modal-abierto');
        if (elementoPrevio && typeof elementoPrevio.focus === 'function') elementoPrevio.focus();
    }

    // ---------------------------------------------------------------
    // Botones "Más detalles" (delegación de eventos)
    // ---------------------------------------------------------------
    function abrirDetalles(boton) {
        var datos = leerDatos(boton);
        if (!abrirVentana(datos)) {
            abrirModal(datos);
        }
    }

    document.addEventListener('click', function (e) {
        var boton = e.target.closest('[data-detalles]');
        if (boton) {
            e.preventDefault();
            abrirDetalles(boton);
        }
    });

    // Acceso público por si se necesita desde otra parte
    window.Modal = { abrirDetalles: abrirDetalles, abrirModal: abrirModal, cerrar: cerrarModal };
})();
