<?php

return [
    'nombre' => 'Pastelería Bomberry',
    'eslogan' => 'Dulzura artesanal en cada bocado',

    'logo' => 'cake/images/bomberry.png',

    // Paleta de marca (logo: #FFFFFF / #1F1F1F / #FDB900)
    'paleta' => [
        'fondo' => '#F7F4EA',
        'primario' => '#FDB900',
        'oscuro' => '#1F1F1F',
        'caramelo' => '#E1B382',
        'burdeo' => '#763932',
        'blanco' => '#FFFFFF',
    ],

    'whatsapp' => [
        // Número en formato internacional para wa.me (sin + ni espacios)
        'numero' => '51908854280',
        'numero_visible' => '908 854 280',
    ],

    'telefonos' => [
        '908 854 280',
        '926 827 444',
    ],

    'correos' => [
        'pasteleriabomberry02@gmail.com',
        'corporacionbomberry@gmail.com',
    ],

    'redes' => [
        'instagram' => 'https://www.instagram.com/bomberry_oficial',
        'tiktok' => 'https://www.tiktok.com/@bomberryoficial',
    ],

    // Horario de atención (hora de Lima). 0 = domingo ... 6 = sábado.
    // Poner null en un día para indicar que no atiende.
    'horario' => [
        'timezone' => 'America/Lima',
        'semana' => [
            0 => ['apertura' => '09:00', 'cierre' => '14:00'],
            1 => ['apertura' => '09:00', 'cierre' => '20:00'],
            2 => ['apertura' => '09:00', 'cierre' => '20:00'],
            3 => ['apertura' => '09:00', 'cierre' => '20:00'],
            4 => ['apertura' => '09:00', 'cierre' => '20:00'],
            5 => ['apertura' => '09:00', 'cierre' => '20:00'],
            6 => ['apertura' => '09:00', 'cierre' => '20:00'],
        ],
    ],

    'locales' => [
        [
            'nombre' => 'Merino',
            'direccion' => 'Av. Merino Reyna N° 106, Urb. Raúl Porras Barnechea',
        ],
        [
            'nombre' => 'Velazco',
            'direccion' => 'Av. Miguel Grau N° 215, Mz. M9',
        ],
        [
            'nombre' => 'Belaunde',
            'direccion' => 'Av. Belaunde Oeste 169',
        ],
        [
            'nombre' => 'Puno',
            'direccion' => 'Av. Túpac Amarú Nº 1452, Km 11',
        ],
    ],

    // Hero (efecto Bruma): sabores destacados con su imagen principal y
    // sus ingredientes orbitando. Las imágenes están en public/cake/bruma/img/*.webp
    // Ingrediente: [nombre archivo, x, y, tamaño %, giro] (x,y en radios desde el centro)
    'hero' => [
        'Chocoberry' => [
            'imagen' => 'torta-chocoberry',
            'ingredientes' => [
                ['fresa', -1.06, -.28, 26, -20],
                ['chocolate', 1.04, -.5, 32, 30],
                ['berrys', .86, .74, 26, 40],
                ['canela', -.84, .8, 26, 60],
            ],
        ],
        'Chocomenta' => [
            'imagen' => 'torta-chocomenta',
            'ingredientes' => [
                ['menta', -1.12, -.2, 36, -15],
                ['chocolate', 1.06, -.46, 22, 20],
                ['fresa', .92, .66, 26, 10],
                ['galletas-oreo', -.72, .88, 19, 80],
            ],
        ],
        'Torta Oreo' => [
            'imagen' => 'torta-oreo',
            'ingredientes' => [
                ['galletas-oreo', -1.1, -.3, 32, -25],
                ['chocolate', 1.06, .36, 22, 30],
                ['fresa', .72, -.96, 22, 70],
                ['menta', -.8, .84, 20, -40],
            ],
        ],
        'Tres Leches Lucuma' => [
            'imagen' => 'torta-tres-leches-lucuma',
            'ingredientes' => [
                ['durazno', -1.08, -.36, 30, -20],
                ['canela', 1.06, -.4, 24, 25],
                ['medialuna', .9, .7, 30, -35],
                ['alfajor', -.82, .82, 26, 40],
            ],
        ],
    ],

    // Categorías públicas de la pastelería.
    // pos_id = cat_id en la tabla `categoria` (POS/ERP) desde donde se agrupan los sabores.
    'categorias' => [
        [
            'slug' => 'tortas',
            'nombre' => 'Tortas',
            'pos_id' => 12,
            'icono' => 'fa-birthday-cake',
            'color' => '#763932',
            'descripcion' => 'Tortas artesanales en distintos tamaños y sabores.',
            'orden' => 1,
        ],
        [
            'slug' => 'kekes',
            'nombre' => 'Kekes',
            'pos_id' => 6,
            'icono' => 'fa-bread-slice',
            'color' => '#C47A45',
            'descripcion' => 'Kekes caseros recién horneados.',
            'orden' => 2,
        ],
        [
            'slug' => 'postres-cheesecakes',
            'nombre' => 'Postres y Cheesecakes',
            'pos_id' => 13,
            'icono' => 'fa-ice-cream',
            'color' => '#E1B382',
            'descripcion' => 'Cheesecakes, gelatinas, pies y más.',
            'orden' => 3,
        ],
        [
            'slug' => 'panaderia-pasteleria',
            'nombre' => 'Panadería y Pastelería',
            'pos_id' => 14,
            'icono' => 'fa-croissant',
            'color' => '#B5653D',
            'descripcion' => 'Panadería y pastelería tradicional.',
            'orden' => 4,
        ],
        [
            'slug' => 'bocaditos',
            'nombre' => 'Bocaditos',
            'pos_id' => 10,
            'icono' => 'fa-cookie-bite',
            'color' => '#8A5A44',
            'descripcion' => 'Bocaditos dulces y salados para toda ocasión.',
            'orden' => 5,
        ],
        [
            'slug' => 'porciones-extras',
            'nombre' => 'Porciones y Extras',
            'pos_id' => 15,
            'icono' => 'fa-cake-candles',
            'color' => '#FDB900',
            'descripcion' => 'Porciones individuales, cajas y extras.',
            'orden' => 6,
        ],
    ],
];
