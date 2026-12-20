<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Maximum Video Upload Size (MB)
    |--------------------------------------------------------------------------
    |
    | Controls the maximum accepted MP4 upload size in megabytes. Ensure
    | Nginx (client_max_body_size) and PHP-FPM (upload_max_filesize and
    | post_max_size) are configured at least as high in production.
    |
    */

    'max_upload_mb' => (int) env('VIDEO_MAX_UPLOAD_MB', 200),

];
