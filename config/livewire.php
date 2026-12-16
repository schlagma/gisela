<?php

return [

    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        'rules' => null,
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'avif'],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],

];
