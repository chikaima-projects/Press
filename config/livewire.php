<?php

use App\Http\Middleware\LimitTemporaryUploads;

/*
 * Only the settings Press by C changes; everything else keeps Livewire's
 * defaults (the package merges its own config under this one).
 */
return [

    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        // The ceiling for every upload field: Livewire's 12 MB, or the media
        // limit when that is larger. LimitTemporaryUploads raises it for super
        // admins only, whose website imports can be far bigger.
        'rules' => ['required', 'file', 'max:'.max(12288, (int) env('CMS_MEDIA_MAX_UPLOAD_KB', 10240))],
        'directory' => null,
        'middleware' => ['throttle:60,1', LimitTemporaryUploads::class],
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 15,
        'cleanup' => true,
    ],

];
