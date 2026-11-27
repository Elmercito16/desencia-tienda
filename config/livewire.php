<?php

// Solo se cambia la subida temporal de archivos (lo demás usa los valores de Livewire).
// Se sube el límite a 40 MB para poder subir el video de "Así preparamos tu pedido".
// Importante: en el servidor, upload_max_filesize y post_max_size de PHP deben ser de al menos 40M.
return [
    'temporary_file_upload' => [
        'disk' => null,
        'rules' => ['required', 'file', 'max:40960'], // 40 MB
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 10, // minutos: un video grande puede tardar en subir
        'cleanup' => true,
    ],
];
