<?php

return [
    'setup_token' => env('DATAHORT_SETUP_TOKEN', ''),
    'file_disk' => env('DATAHORT_FILE_DISK', 'local'),
    'file_directory' => env('DATAHORT_FILE_DIRECTORY', 'datahort-files'),
    'max_upload_bytes' => (int) env('DATAHORT_MAX_UPLOAD_BYTES', 25 * 1024 * 1024),
];
