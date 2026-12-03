// Validaciones del lado del cliente para TODOS los formularios del sistema:
//  - Inicio de sesión (login.php)                    -> #login_form
//  - Búsquedas (index.php y resultados.php)          -> #form_busqueda
//  - Alta y edición de habitaciones (admin/)         -> #crear_form y #editar_form
//  - Reservación / pago (carrito.php)                -> .form-fechas
// Además pide confirmación antes de las acciones críticas (crear, editar, pagar).
// El servidor repite todas estas validaciones: esto solo evita envíos incorrectos.
(function () {
    'use strict';

    // Límites compartidos con funciones/habitaciones.php
    var EXTENSIONES_IMAGEN = ['jpg', 'jpeg', 'png', 'webp'];
    var TIPOS_IMAGEN = ['image/jpeg', 'image/png', 'image/webp'];
    var MAX_BYTES_IMAGEN = 2 * 1024 * 1024;   // 2 MB
    var MAX_IMAGENES = 10;

    // ---------------------------------------------------------------
    // Utilidades
    // ---------------------------------------------------------------
    function quitarAviso(form) {
        var aviso = form.querySelector('.aviso-validacion');
        if (aviso) aviso.parentNode.removeChild(aviso);
        form.querySelectorAll('.campo-invalido').forEach(function (campo) {
            campo.classList.remove('campo-invalido');
        });
    }

    // Muestra un aviso claro dentro del formulario, marca el campo y cancela el envío
    function rechazar(evento, form, mensaje, campo) {
        evento.preventDefault();
        quitarAviso(form);
        var aviso = document.createElement('div');
        aviso.className = 'aviso-validacion';
        aviso.setAttribute('role', 'alert');
        aviso.textContent = mensaje;
        form.insertBefore(aviso, form.firstChild);
        if (campo) {
            campo.classList.add('campo-invalido');
            if (typeof campo.focus === 'function') campo.focus();
        }
        aviso.scrollIntoView({ block: 'nearest' });
        return false;
    }

    function texto(campo) {
        return campo ? campo.value.trim() : '';
    }

    function esEntero(valor) {
        return /^\d+$/.test(valor);
    }

    // Fecha local de hoy en formato AAAA-MM-DD (el mismo formato que <input type="date">)
    function hoyLocal() {
        var hoy = new Date();
        var mes = String(hoy.getMonth() + 1).padStart(2, '0');
        var dia = String(hoy.getDate()).padStart(2, '0');
        return hoy.getFullYear() + '-' + mes + '-' + dia;
    }

    function textoImagenes(n) {
        return n + (n === 1 ? ' imagen' : ' imágenes');
    }

    function textoNoches(n) {
        return n + (n === 1 ? ' noche' : ' noches');
    }

    // ---------------------------------------------------------------
    // Limpieza mientras se escribe
    // ---------------------------------------------------------------
    function limpiarTextoSimple(input) {
        // Letras (con acentos), números, espacios y puntuación mínima
        input.addEventListener('input', function () {
            this.value = this.value.replace(/[^a-zA-Z0-9áéíóúÁÉÍÓÚüÜñÑ\s.,\-]/g, '');
        });
    }

    function limpiarDescripcion(textarea) {
        textarea.addEventListener('input', function () {
            // Solo se impiden los signos < y > (el servidor además escapa todo al mostrarlo)
            this.value = this.value.replace(/[<>]/g, '');
        });
    }

    function limpiarCodigo(input) {
        if (input.readOnly) return;
        input.addEventListener('input', function () {
            this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 5);
        });
    }

    // ---------------------------------------------------------------
    // 1. Inicio de sesión
    // ---------------------------------------------------------------
    function validarLogin(e) {
        var form = e.currentTarget;
        var usuario = form.querySelector('#usuario');
        var contrasena = form.querySelector('#contrasena');

        if (texto(usuario) === '') {
            return rechazar(e, form, 'Escribe tu nombre de usuario.', usuario);
        }
        if (texto(usuario).length > 50) {
            return rechazar(e, form, 'El nombre de usuario no puede tener más de 50 caracteres.', usuario);
        }
        if (!contrasena || contrasena.value === '') {
            return rechazar(e, form, 'Escribe tu contraseña.', contrasena);
        }
        usuario.value = texto(usuario);
        quitarAviso(form);
        return true;
    }

    // ---------------------------------------------------------------
    // 2. Búsquedas (inicio y resultados)
    // ---------------------------------------------------------------
    function validarBusqueda(e) {
        var form = e.currentTarget;
        var campo = form.querySelector('.txt_busqueda');
        var termino = texto(campo).replace(/\s+/g, ' ');

        if (termino === '') {
            return rechazar(e, form, 'Escribe lo que deseas buscar; la búsqueda no puede estar vacía ni contener solo espacios.', campo);
        }
        if (termino.length < 2) {
            return rechazar(e, form, 'Escribe al menos 2 caracteres para buscar (por ejemplo, «Lujo» o «EST01»).', campo);
        }
        if (termino.length > 100) {
            return rechazar(e, form, 'El texto de búsqueda no puede tener más de 100 caracteres.', campo);
        }
        campo.value = termino;
        quitarAviso(form);
        return true;
    }

    // ---------------------------------------------------------------
    // 3. Alta y edición de habitaciones
    // ---------------------------------------------------------------
    // Revisa las imágenes elegidas; devuelve un mensaje de error o cadena vacía
    function revisarImagenes(input) {
        if (!input || !input.files || input.files.length === 0) return '';
        if (input.files.length > MAX_IMAGENES) {
            return 'Puedes subir como máximo ' + MAX_IMAGENES + ' imágenes a la vez.';
        }
        for (var i = 0; i < input.files.length; i++) {
            var archivo = input.files[i];
            var partes = archivo.name.split('.');
            var extension = partes.length > 1 ? partes.pop().toLowerCase() : '';
            if (EXTENSIONES_IMAGEN.indexOf(extension) === -1 || TIPOS_IMAGEN.indexOf(archivo.type) === -1) {
                return 'El archivo «' + archivo.name + '» no es válido. Solo se permiten imágenes JPG, PNG o WEBP.';
            }
            if (archivo.size > MAX_BYTES_IMAGEN) {
                return 'La imagen «' + archivo.name + '» supera el tamaño permitido (2 MB).';
            }
        }
        return '';
    }

    function validarHabitacion(e) {
        var form = e.currentTarget;
        var esAlta = form.id === 'crear_form';
        var campo = function (id) { return form.querySelector('#' + id); };

        var codigo = campo('codigo');
        var categoria = campo('categoria');
        var precio = campo('precio');
        var capacidad = campo('capacidad');
        var disponibles = campo('disponibles');
        var superficie = campo('superficie');
        var camas = campo('camas');
        var descripcion = campo('descripcion');
        var imagenes = campo('imagenes');

        // Campos obligatorios y rangos (los mismos que valida el servidor)
        if (codigo && !/^[A-Z0-9]{1,5}$/.test(texto(codigo).toUpperCase())) {
            return rechazar(e, form, 'El código es obligatorio: solo letras y números, máximo 5 caracteres.', codigo);
        }
        if (categoria && texto(categoria) === '') {
            return rechazar(e, form, 'Selecciona una categoría.', categoria);
        }
        var nprecio = Number(texto(precio));
        if (texto(precio) === '' || isNaN(nprecio) || nprecio <= 0 || nprecio > 999999) {
            return rechazar(e, form, 'El precio por noche es obligatorio y debe ser un número mayor a 0.', precio);
        }
        if (!esEntero(texto(capacidad)) || Number(texto(capacidad)) < 1 || Number(texto(capacidad)) > 10) {
            return rechazar(e, form, 'La capacidad debe ser un número entero entre 1 y 10 personas.', capacidad);
        }
        if (!esEntero(texto(disponibles)) || Number(texto(disponibles)) > 999) {
            return rechazar(e, form, 'Las habitaciones disponibles deben ser un número entero entre 0 y 999.', disponibles);
        }
        if (!esEntero(texto(superficie)) || Number(texto(superficie)) < 1 || Number(texto(superficie)) > 500) {
            return rechazar(e, form, 'La superficie debe ser un número entero entre 1 y 500 m².', superficie);
        }
        if (texto(camas).length < 3 || texto(camas).length > 100) {
            return rechazar(e, form, 'Indica el tipo de camas (entre 3 y 100 caracteres).', camas);
        }
        if (texto(descripcion).length < 10 || texto(descripcion).length > 2000) {
            return rechazar(e, form, 'La descripción debe tener entre 10 y 2000 caracteres.', descripcion);
        }

        // Imágenes: extensiones y tipos permitidos, tamaño y cantidad
        var errorImagenes = revisarImagenes(imagenes);
        if (errorImagenes !== '') {
            return rechazar(e, form, errorImagenes, imagenes);
        }
        var nnuevas = imagenes && imagenes.files ? imagenes.files.length : 0;

        // Edición: coherencia entre la imagen principal y las imágenes a eliminar
        var aEliminar = form.querySelectorAll('.chk-eliminar-imagen:checked');
        var principal = form.querySelector('input[name="rdo_principal"]:checked');
        if (principal && principal.value === 'nueva' && nnuevas === 0) {
            return rechazar(e, form, 'Elegiste usar una imagen nueva como principal, pero no seleccionaste ninguna imagen nueva.', imagenes);
        }
        if (principal && principal.value !== 'nueva') {
            for (var i = 0; i < aEliminar.length; i++) {
                if (aEliminar[i].value === principal.value) {
                    return rechazar(e, form, 'No puedes eliminar la imagen que marcaste como principal. Elige otra imagen principal o desmarca su eliminación.', aEliminar[i]);
                }
            }
        }

        // Confirmación explícita de la acción
        var clave = codigo ? texto(codigo).toUpperCase() : '';
        var mensaje;
        if (esAlta) {
            mensaje = '¿Deseas registrar la habitación ' + clave + ' con ' + textoImagenes(nnuevas) + '?';
            if (nnuevas === 0) mensaje += '\nSe mostrará la imagen de respaldo hasta que agregues alguna.';
        } else {
            mensaje = '¿Deseas guardar los cambios de la habitación ' + clave + '?';
            if (nnuevas > 0) mensaje += '\nSe agregarán ' + textoImagenes(nnuevas) + '.';
            if (aEliminar.length > 0) mensaje += '\nSe eliminarán ' + textoImagenes(aEliminar.length) + ' de forma permanente.';
        }
        if (!confirm(mensaje)) {
            e.preventDefault();
            return false;
        }
        quitarAviso(form);
        return true;
    }

    // Miniaturas de las imágenes seleccionadas (solo vista previa local, no se suben aún)
    function mostrarVistaPrevia(input) {
        var contenedor = document.getElementById('vista_previa');
        if (!contenedor || !window.URL) return;
        input.addEventListener('change', function () {
            contenedor.innerHTML = '';
            Array.prototype.forEach.call(input.files || [], function (archivo) {
                if (TIPOS_IMAGEN.indexOf(archivo.type) === -1) return;
                var img = document.createElement('img');
                img.alt = archivo.name;
                img.title = archivo.name;
                img.src = URL.createObjectURL(archivo);
                img.onload = function () { URL.revokeObjectURL(img.src); };
                contenedor.appendChild(img);
            });
        });
    }

    // ---------------------------------------------------------------
    // 4. Reservación / pago en el carrito
    // ---------------------------------------------------------------
    function validarReservacion(e) {
        var form = e.currentTarget;
        var llegada = form.querySelector('#checkin');
        var salida = form.querySelector('#checkout');
        var carrito = (typeof Carrito !== 'undefined') ? Carrito.obtener() : [];

        if (!Array.isArray(carrito) || carrito.length === 0) {
            return rechazar(e, form, 'Tu carrito está vacío: agrega al menos una habitación antes de reservar.', null);
        }
        if (texto(llegada) === '') {
            return rechazar(e, form, 'Selecciona la fecha de llegada.', llegada);
        }
        if (texto(llegada) < hoyLocal()) {
            return rechazar(e, form, 'La fecha de llegada no puede ser anterior a hoy.', llegada);
        }
        if (texto(salida) === '') {
            return rechazar(e, form, 'Selecciona la fecha de salida.', salida);
        }
        if (texto(salida) <= texto(llegada)) {
            return rechazar(e, form, 'La fecha de salida debe ser posterior a la fecha de llegada.', salida);
        }

        // Asegura que el campo oculto lleve el contenido actual del carrito
        if (typeof Carrito !== 'undefined') Carrito.renderizarTabla();

        var noches = Math.round((new Date(texto(salida) + 'T00:00:00') - new Date(texto(llegada) + 'T00:00:00')) / 86400000);
        var total = document.getElementById('total-estancia');
        var mensaje = '¿Confirmas el pago de tu reservación por ' + textoNoches(noches)
                    + (total && total.textContent !== '—' ? ' con un total de ' + total.textContent : '') + '?'
                    + '\nAl aceptar, también aceptas nuestros términos y condiciones.';
        if (!confirm(mensaje)) {
            e.preventDefault();
            return false;
        }
        quitarAviso(form);
        return true;
    }

    // ---------------------------------------------------------------
    // 5. Confirmación de acciones críticas y cancelaciones
    //    Cualquier enlace o botón con data-confirmar="mensaje" pide confirmación
    //    (cerrar sesión, eliminar habitación, cancelar formularios, etc.).
    // ---------------------------------------------------------------
    document.addEventListener('click', function (e) {
        var elemento = e.target.closest('[data-confirmar]');
        if (elemento && !confirm(elemento.getAttribute('data-confirmar'))) {
            e.preventDefault();
            e.stopImmediatePropagation();
        }
    });

    // Botones "Imprimir reporte" / "Imprimir comprobante"
    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-imprimir]')) {
            e.preventDefault();
            window.print();
        }
    });

    // ---------------------------------------------------------------
    // Enlazar validaciones cuando el documento esté listo
    // ---------------------------------------------------------------
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('input[type="text"]').forEach(function (input) {
            if (input.id === 'codigo') {
                limpiarCodigo(input);
            } else if (input.id !== 'usuario') {
                limpiarTextoSimple(input);
            }
        });
        document.querySelectorAll('textarea').forEach(limpiarDescripcion);

        var login = document.getElementById('login_form');
        if (login) login.addEventListener('submit', validarLogin);

        var busqueda = document.getElementById('form_busqueda');
        if (busqueda) {
            busqueda.addEventListener('submit', validarBusqueda);
            // El botón "Cancelar" (type="reset") limpia el texto y el aviso
            busqueda.addEventListener('reset', function () { quitarAviso(busqueda); });
        }

        ['crear_form', 'editar_form'].forEach(function (id) {
            var form = document.getElementById(id);
            if (form) form.addEventListener('submit', validarHabitacion);
        });

        var imagenes = document.getElementById('imagenes');
        if (imagenes) mostrarVistaPrevia(imagenes);

        var reservacion = document.querySelector('.form-fechas');
        if (reservacion) reservacion.addEventListener('submit', validarReservacion);
    });
})();
