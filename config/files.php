<?php

return [
    'allowed_image_ext' => env('ALLOWED_IMAGE_EXT', 'jpg,jpeg,png,gif,bmp,webp'),
    'allowed_video_ext' => env('ALLOWED_VIDEO_EXT', 'mp4,avi,mov,wmv,mkv'),
    'allowed_doc_ext' => env('ALLOWED_DOC_EXT', 'pdf,doc,docx'),
    'max_image_size' => env('MAX_IMAGE_SIZE', 2048),
    'max_video_size' => env('MAX_VIDEO_SIZE', 102400),
    'max_doc_size' => env('MAX_DOC_SIZE', 1024),
];
