// Visor de fotos de las tarjetas de habitaciones (JavaScript puro, sin bibliotecas).
// El HTML lo genera htmlGaleria() en funciones/habitaciones.php: solo las tarjetas
// con más de una foto llevan el atributo data-galeria, las flechas y el contador.
(function () {
    'use strict';

    function iniciarGaleria(galeria) {
        var fotos = galeria.querySelectorAll('.galeria-foto');
        var anterior = galeria.querySelector('.galeria-anterior');
        var siguiente = galeria.querySelector('.galeria-siguiente');
        var contador = galeria.querySelector('.galeria-contador');
        var actual = 0;

        if (fotos.length < 2 || !anterior || !siguiente) return;

        function mostrar(indice) {
            // Recorrido circular: después de la última vuelve a la primera
            actual = (indice + fotos.length) % fotos.length;
            for (var i = 0; i < fotos.length; i++) {
                fotos[i].classList.toggle('activa', i === actual);
            }
            if (contador) contador.textContent = (actual + 1) + ' / ' + fotos.length;
        }

        anterior.addEventListener('click', function (e) {
            e.stopPropagation();
            mostrar(actual - 1);
        });
        siguiente.addEventListener('click', function (e) {
            e.stopPropagation();
            mostrar(actual + 1);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-galeria]').forEach(iniciarGaleria);
    });
})();
