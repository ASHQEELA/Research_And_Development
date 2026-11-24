<?php
require_once __DIR__ . '/../includes/env.php';
rdi_env_load(__DIR__ . '/../.env');

$projectRoot=realpath(__DIR__.'/..');
$defaultBase=$projectRoot ? dirname($projectRoot).DIRECTORY_SEPARATOR.'..'.DIRECTORY_SEPARATOR.'rdi-private'.DIRECTORY_SEPARATOR.'uploads' : sys_get_temp_dir().DIRECTORY_SEPARATOR.'rdi-private'.DIRECTORY_SEPARATOR.'uploads';
$path=rdi_env('RDI_STORAGE_PATH',$defaultBase);

return array(
    'path'=>$path,
    'image_max_bytes'=>max(1,(int)rdi_env('RDI_UPLOAD_IMAGE_MAX_MB','8'))*1024*1024,
    'document_max_bytes'=>max(1,(int)rdi_env('RDI_UPLOAD_DOCUMENT_MAX_MB','20'))*1024*1024,
    'video_max_bytes'=>max(1,(int)rdi_env('RDI_UPLOAD_VIDEO_MAX_MB','60'))*1024*1024,
);
