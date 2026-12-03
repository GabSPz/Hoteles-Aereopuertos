// Carrito de reservaciones: se guarda EXCLUSIVAMENTE en la cookie carrito_aeropuerto
// mediante JavaScript (agregar, cambiar cantidades, quitar, subtotales y total).
// No se usa $_SESSION para nada de esto.
const NOMBRE_COOKIE = 'carrito_aeropuerto';
// Raíz del sitio entregada por PHP (includes/encabezado.php): ninguna ruta escrita a mano
const RAIZ_CARRITO = window.RAIZ_SITIO || '';
const IMAGEN_RESPALDO_CARRITO = RAIZ_CARRITO + 'imagenes/habitaciones/sin_imagen.jpg';

// Importes con separador de miles, igual que el catálogo: $1,399.00
const FORMATO_MONEDA = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', minimumFractionDigits: 2, maximumFractionDigits: 2 });
function formatearMoneda(cantidad) {
    return FORMATO_MONEDA.format(cantidad);
}

// "1 noche" / "5 noches"
function textoNochesCarrito(n) {
    return n + (n === 1 ? ' noche' : ' noches');
}

// Fecha local en formato AAAA-MM-DD (el mismo de <input type="date">)
function fechaIsoLocal(fecha) {
    const mes = String(fecha.getMonth() + 1).padStart(2, '0');
    const dia = String(fecha.getDate()).padStart(2, '0');
    return `${fecha.getFullYear()}-${mes}-${dia}`;
}

// Evita que un dato guardado en la cookie se interprete como HTML
function escaparHtmlCarrito(texto) {
    return String(texto)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

const Carrito = {
    //Obtener datos de la cookie (si no existe o está dañada, el carrito está vacío)
    obtener: function() {
        const cookies = document.cookie.split('; ');
        const cookie = cookies.find(c => c.startsWith(NOMBRE_COOKIE + '='));
        if (cookie) {
            try {
                const datos = JSON.parse(decodeURIComponent(cookie.substring(NOMBRE_COOKIE.length + 1)));
                return Array.isArray(datos) ? datos : [];
            } catch(e) { return []; }
        }
        return [];
    },

    //Guardar datos en la cookie (1 día de duración). Un carrito vacío no se guarda como "[]": se borra la cookie
    guardar: function(carrito) {
        if (!Array.isArray(carrito) || carrito.length === 0) {
            this.borrarCookie();
            return;
        }
        const str = encodeURIComponent(JSON.stringify(carrito));
        document.cookie = `${NOMBRE_COOKIE}=${str}; path=/; max-age=86400; SameSite=Lax`;
        this.actualizarContador();
    },

    //Borra la cookie del carrito (mismo path "/", max-age=0 y fecha de expiración en el pasado)
    borrarCookie: function() {
        document.cookie = `${NOMBRE_COOKIE}=; path=/; max-age=0; expires=Thu, 01 Jan 1970 00:00:00 GMT; SameSite=Lax`;
        this.actualizarContador();
    },

    //Número total de habitaciones en el carrito (se muestra en el botón Carrito de la barra y en "Ver carrito" del menú Reservaciones)
    actualizarContador: function() {
        const total = this.obtener().reduce((suma, item) => suma + (parseInt(item.cantidad, 10) || 0), 0);
        document.querySelectorAll('[data-contador-carrito]').forEach(el => { el.textContent = total; });
    },

    agregar: function(id, numero, precio, categoria, imagen) {
        let carrito = this.obtener();
        //Verificar si ya está en el carrito
        let existe = carrito.find(item => item.id === id);

        if (existe) {
            if (existe.cantidad >= 50) {
                alert('No puedes reservar más de 50 habitaciones del mismo tipo.');
                return;
            }
            existe.cantidad++;
            alert(`Se aumentó la cantidad de la habitación ${numero}.`);
        } else {
            carrito.push({ id, numero, precio, categoria, imagen, cantidad: 1 });
            alert(`Habitación ${numero} agregada al carrito.`);
        }

        this.guardar(carrito);
    },

    //Métodos para la página del carrito (carrito.php)
    cambiarCantidad: function(id, delta) {
        let carrito = this.obtener();
        let item = carrito.find(item => item.id === id);
        if (item) {
            if (item.cantidad + delta > 50) {
                alert('No puedes reservar más de 50 habitaciones del mismo tipo.');
                return;
            }
            item.cantidad += delta;
            if (item.cantidad <= 0) this.eliminar(id);
            else {
                this.guardar(carrito);
                this.renderizarTabla();
            }
        }
    },

    eliminar: function(id) {
        if(!confirm("¿Deseas quitar esta habitación del carrito?")) return;
        let carrito = this.obtener();
        carrito = carrito.filter(item => item.id !== id);
        this.guardar(carrito);
        this.renderizarTabla();
    },

    vaciar: function() {
        if (this.obtener().length === 0) {
            alert('Tu carrito ya está vacío.');
            return;
        }
        if (!confirm('¿Deseas vaciar el carrito? Se quitarán todas las habitaciones seleccionadas.')) return;
        // Borra la cookie del carrito
        this.borrarCookie();
        this.renderizarTabla();
    },

    //Tarjeta "Resumen de tu reservación": sin fechas válidas muestra "—" y una indicación
    mostrarResumen: function(totalPorNoche, noches) {
        const totalNoche = document.getElementById('total-noche');
        const diasEstancia = document.getElementById('dias-estancia');
        const totalEstancia = document.getElementById('total-estancia');
        const notaFechas = document.getElementById('nota-fechas');
        if (!totalNoche || !diasEstancia || !totalEstancia) return;

        totalNoche.textContent = formatearMoneda(totalPorNoche);
        if (noches > 0) {
            diasEstancia.textContent = textoNochesCarrito(noches);
            totalEstancia.textContent = formatearMoneda(totalPorNoche * noches) + ' MXN';
            if (notaFechas) notaFechas.hidden = true;
        } else {
            diasEstancia.textContent = '—';
            totalEstancia.textContent = '—';
            if (notaFechas) notaFechas.hidden = false;
        }
    },

    //Calcula subtotales, noches y total de la estancia
    renderizarTabla: function() {
        const tbody = document.getElementById('tabla-carrito');
        const thead = document.querySelector('table.carrito thead');

        if (!tbody) return;

        //Referencias a los elementos del DOM
        const inputData = document.getElementById('datos_reserva_input');
        const accionesCarrito = document.querySelector('.carrito-acciones');
        const checkinInput = document.getElementById('checkin');
        const checkoutInput = document.getElementById('checkout');

        let carrito = this.obtener();
        let html = '';
        let totalPorNoche = 0;

        // "Vaciar carrito" solo se muestra cuando hay habitaciones
        if (accionesCarrito) accionesCarrito.hidden = (carrito.length === 0);

        // Sin habitaciones: se ocultan los encabezados y se muestra el aviso de carrito vacío
        if (carrito.length === 0) {
            if(thead) thead.style.display = 'none';

            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="carrito-vacio">
                        <p>Tu carrito está vacío.</p>
                        <a href="${escaparHtmlCarrito(RAIZ_CARRITO + 'index.php#habitaciones')}" class="btn btn-primario">Ver habitaciones</a>
                    </td>
                </tr>`;

            this.mostrarResumen(0, 0);
            if(inputData) inputData.value = '';
            return;
        } else {
            if(thead) thead.style.display = '';
        }

        //Renderizar filas de la tabla
        carrito.forEach(item => {
            const id = parseInt(item.id, 10) || 0;
            const cantidad = parseInt(item.cantidad, 10) || 0;
            const precio = parseFloat(item.precio) || 0;
            let subtotal = precio * cantidad;
            totalPorNoche += subtotal;

            // Respaldo por si el elemento no tiene imagen
            let imgUrl = item.imagen ? item.imagen : IMAGEN_RESPALDO_CARRITO;

            html += `
                <tr>
                    <td class="col-imagen">
                        <img src="${escaparHtmlCarrito(imgUrl)}" alt="Habitación ${escaparHtmlCarrito(item.numero)}" onerror="this.onerror=null;this.src='${escaparHtmlCarrito(IMAGEN_RESPALDO_CARRITO)}'">
                    </td>
                    <td>
                        <div class="info-hab">
                            <strong>${escaparHtmlCarrito(item.categoria)}</strong>
                            <span class="num-hab">${escaparHtmlCarrito(item.numero)}</span>
                        </div>
                    </td>
                    <td class="precio-unitario">${formatearMoneda(precio)}</td>
                    <td class="centrado">
                        <div class="controles-cantidad">
                            <button type="button" onclick="Carrito.cambiarCantidad(${id}, -1)" aria-label="Disminuir cantidad">-</button>
                            <span>${cantidad}</span>
                            <button type="button" onclick="Carrito.cambiarCantidad(${id}, 1)" aria-label="Aumentar cantidad">+</button>
                        </div>
                    </td>
                    <td class="subtotal">${formatearMoneda(subtotal)}</td>
                    <td class="centrado">
                        <button type="button" onclick="Carrito.eliminar(${id})" class="btn-icono btn-icono-eliminar btn-eliminar" title="Quitar del carrito" aria-label="Quitar del carrito">
                            <img src="${escaparHtmlCarrito(RAIZ_CARRITO + 'imagenes/borrar.svg')}" class="icono-accion" width="20" height="20" alt="">
                        </button>
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = html;

        // Cálculo de noches de estancia
        let dias = 0;
        if (checkinInput && checkoutInput && checkinInput.value && checkoutInput.value) {
            const date1 = new Date(checkinInput.value + 'T00:00:00');
            const date2 = new Date(checkoutInput.value + 'T00:00:00');
            if (date2 > date1) {
                dias = Math.round((date2.getTime() - date1.getTime()) / (1000 * 60 * 60 * 24));
            }
        }

        //Actualizar el resumen de la reservación
        this.mostrarResumen(totalPorNoche, dias);

        //Actualizar input oculto
        if(inputData) inputData.value = JSON.stringify(carrito);
    }
};

// Botones "Agregar al carrito": los datos llegan en atributos data-* (sin concatenar cadenas en onclick)
document.addEventListener('click', (e) => {
    const boton = e.target.closest('[data-agregar-carrito]');
    if (!boton || boton.disabled) return;
    const d = boton.dataset;
    Carrito.agregar(parseInt(d.id, 10), d.codigo, parseFloat(d.precio), d.categoria, d.imagen);
});

//Inicializar contador, tabla y fechas
document.addEventListener('DOMContentLoaded', () => {
    Carrito.actualizarContador();

    if(document.getElementById('tabla-carrito')) {
        const checkin = document.getElementById('checkin');
        const checkout = document.getElementById('checkout');

        //La llegada mínima es hoy y la salida mínima es el día siguiente a la llegada
        const hoy = new Date();
        const manana = new Date(hoy.getFullYear(), hoy.getMonth(), hoy.getDate() + 1);
        if (checkin) checkin.min = fechaIsoLocal(hoy);
        if (checkout && !(checkin && checkin.value)) checkout.min = fechaIsoLocal(manana);

        const actualizarFechas = function() {
            if (checkin.value) {
                const fechaLlegada = new Date(checkin.value + 'T00:00:00');
                const fechaMinSalida = new Date(fechaLlegada);
                fechaMinSalida.setDate(fechaLlegada.getDate() + 1);
                const minStr = fechaIsoLocal(fechaMinSalida);

                checkout.min = minStr;

                //Si la fecha de salida es menor a la nueva mínima, se ajusta
                if(checkout.value && checkout.value < minStr) {
                    checkout.value = minStr;
                }
            }
            Carrito.renderizarTabla();
        };

        if(checkin) {
            checkin.addEventListener('change', actualizarFechas);
            checkin.addEventListener('input', actualizarFechas);
        }

        if(checkout) {
            checkout.addEventListener('change', () => Carrito.renderizarTabla());
            checkout.addEventListener('input', () => Carrito.renderizarTabla());
        }

        //Renderizar tabla inicial
        Carrito.renderizarTabla();
    }
});
