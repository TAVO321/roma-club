<?php

/**
 * Temática festiva de la tienda.
 *
 * El admin puede conmutar tema y fechas desde /admin/festividad; los
 * valores de este archivo son el fallback cuando no hay override guardado.
 * FESTIVITY_THEME (.env) sigue funcionando: vacío/automático = por fechas,
 * clave del tema = tema fijo, 'none' = sin festividad.
 */
return [

    'theme' => env('FESTIVITY_THEME'),

    // Activación automática por fecha (rangos inclusivos en formato MM-DD, con cruce de año).
    'schedule' => [
        'anio-nuevo' => ['start' => '12-31', 'end' => '01-02'],
        'san-valentin' => ['start' => '02-12', 'end' => '02-14'],
        'halloween' => ['start' => '10-25', 'end' => '11-02'],
        'navidad' => ['start' => '12-10', 'end' => '12-26'],
    ],

    'themes' => [
        'anio-nuevo' => [
            'name' => 'Año Nuevo',
            'message' => "¡Feliz Año Nuevo! Empezamos un nuevo ciclo en ROM'A CLUB.",
            'icons' => ['🎆', '✨', '🥂'],
            'decor' => ['particles' => null, 'count' => 0],
        ],
        'san-valentin' => [
            'name' => 'San Valentín',
            'message' => 'Feliz San Valentín. Comparte tu estilo con quien más quieres.',
            'icons' => ['❤️', '🌹', '💌'],
            'decor' => ['particles' => null, 'count' => 0],
        ],
        'dia-madre' => [
            'name' => 'Día de la Madre',
            'message' => 'Feliz Día de la Madre. Celebramos tu estilo e inspiración.',
            'icons' => ['🌸', '💐', '💝'],
            'decor' => ['particles' => null, 'count' => 0],
        ],
        'dia-padre' => [
            'name' => 'Día del Padre',
            'message' => 'Feliz Día del Padre. Celebramos tu estilo y tu apoyo.',
            'icons' => ['👔', '👟', '⭐'],
            'decor' => ['particles' => null, 'count' => 0],
        ],
        'dia-nino' => [
            'name' => 'Día del Niño',
            'message' => 'Feliz Día del Niño. Pequeños pasos, grandes aventuras.',
            'icons' => ['🎈', '🧸', '🌟'],
            'decor' => ['particles' => null, 'count' => 0],
        ],
        'vuelta-colegio' => [
            'name' => 'Vuelta al colegio',
            'message' => 'Todo listo para un nuevo ciclo. Elige tu estilo con confianza.',
            'icons' => ['🎒', '📚', '👟'],
            'decor' => ['particles' => null, 'count' => 0],
        ],
        'halloween' => [
            'name' => 'Halloween',
            'message' => '',
            'icons' => ['🎃', '👻', '🕸️'],
            'decor' => ['particles' => 'orbes', 'count' => 6],
        ],
        'blackfriday' => [
            'name' => 'Black Friday',
            'message' => "Black Friday en ROM'A CLUB · Ofertas por tiempo limitado ⚡",
            'icons' => ['🏷️', '⚡', '🔥'],
            'decor' => ['particles' => null, 'count' => 0],
        ],
        'navidad' => [
            'name' => 'Navidad',
            'message' => '🎄✨ Feliz Navidad desde ROM\'A CLUB.',
            'icons' => ['🎄', '❄️', '🎁'],
            'decor' => ['particles' => 'nieve', 'count' => 34],
        ],
    ],
];
