<?php

return [

    /*
    |---------------------------------------------------------------------------
    | Temporary File Uploads
    |---------------------------------------------------------------------------
    |
    | Por defecto Livewire acepta cualquier tipo de archivo hasta 12 MB en el
    | almacenamiento temporal, antes de que corra la validación final de cada
    | formulario (logo, portada, foto de producto y menú en PDF). Eso rechazaba
    | PDFs de más de 12 MB aunque `/settings` permita hasta 100 MB, y aceptaba
    | cualquier extensión en el paso temporal. Restringimos ambas cosas aquí;
    | el límite real por campo sigue estando en cada formulario.
    |
    */

    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        'rules' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:102400'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],

];
