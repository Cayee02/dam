<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Idiomas soportados
    |--------------------------------------------------------------------------
    |
    | El idioma predeterminado de la instalación se guarda en el perfil del
    | restaurante. El usuario puede cambiar el idioma de la interfaz; la
    | preferencia se mantiene en sesión.
    |
    */

    'locales' => [
        'es' => [
            'label' => 'Español',
            'native' => 'Español',
            'short' => 'ES',
            'html' => 'es',
        ],
        'en' => [
            'label' => 'English',
            'native' => 'English',
            'short' => 'EN',
            'html' => 'en',
        ],
        'ko' => [
            'label' => '한국어',
            'native' => '한국어',
            'short' => 'KO',
            'html' => 'ko',
        ],
    ],

    'default_locale' => 'es',

    /*
    |--------------------------------------------------------------------------
    | Zonas horarias sugeridas
    |--------------------------------------------------------------------------
    |
    | La validación acepta cualquier identificador válido de PHP. Esta lista
    | se usa para el selector del panel y evita mostrar cientos de opciones.
    |
    */

    'timezones' => [
        'America/Asuncion' => 'Asunción (Paraguay)',
        'America/Sao_Paulo' => 'São Paulo (Brasil)',
        'America/Argentina/Buenos_Aires' => 'Buenos Aires (Argentina)',
        'America/Montevideo' => 'Montevideo (Uruguay)',
        'America/La_Paz' => 'La Paz (Bolivia)',
        'America/Lima' => 'Lima (Perú)',
        'America/Bogota' => 'Bogotá (Colombia)',
        'America/Mexico_City' => 'Ciudad de México (México)',
        'America/New_York' => 'Nueva York (EE. UU.)',
        'America/Los_Angeles' => 'Los Ángeles (EE. UU.)',
        'Europe/Madrid' => 'Madrid (España)',
        'Asia/Seoul' => 'Seúl (Corea del Sur)',
        'UTC' => 'UTC',
    ],

    /*
    |--------------------------------------------------------------------------
    | Branding por defecto
    |--------------------------------------------------------------------------
    |
    | Son valores iniciales; el administrador puede cambiarlos desde el panel.
    | La paleta evoca la calidez de la cocina coreana sin impedir el white label.
    |
    */

    'branding' => [
        'primary_color' => '#B83A2D',
        'secondary_color' => '#24564E',
        'accent_color' => '#D9A441',
        'background_color' => '#FAF7F0',
        'surface_color' => '#FFFFFF',
        'ink_color' => '#1F1B16',
    ],

    /*
    |--------------------------------------------------------------------------
    | Operación
    |--------------------------------------------------------------------------
    */

    'pagination' => [
        'users' => 12,
        'audit_logs' => 20,
    ],

    'uploads' => [
        'logo_max_kb' => 2048,
        'logo_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Menú en PDF
    |--------------------------------------------------------------------------
    |
    | Ruta relativa a public/. Se mantiene fija para que el archivo viaje con
    | el proyecto en cada despliegue y el enlace del portal no cambie.
    |
    */
    'menu_pdf' => [
        'path' => 'menus/menu.pdf',
        'max_kb' => 102400,
    ],
];
