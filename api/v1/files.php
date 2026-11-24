<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../app/Services/FileStorageService.php';
require_once __DIR__ . '/../../app/Services/FilePolicyService.php';

$id=trim($_GET['id']??'');if($id===''){http_response_code(400);exit('File id required.');}
$storage=new FileStorageService();$policy=new FilePolicyService();$file=$storage->find($id);if(!$file){http_response_code(404);exit('File not found.');}
$user=current_user();if(!$policy->canView($user,$file)){http_response_code($user?403:401);exit('File access denied.');}
try{$path=$storage->absolutePath($file);}catch(Throwable $e){error_log('[RDI file serve] '.$e->getMessage());http_response_code(404);exit('Stored file is unavailable.');}
$download=!empty($_GET['download']);$safe=preg_replace('/[\r\n"]+/','_',basename($file['original_name']));
header('X-Content-Type-Options: nosniff');
header('Content-Type: '.$file['mime_type']);
header('Content-Length: '.filesize($path));
header('Content-Disposition: '.($download?'attachment':'inline').'; filename="'.$safe.'"; filename*=UTF-8\'\''.rawurlencode($safe));
header('Cache-Control: '.(!empty($file['is_public'])?'public, max-age=3600':'private, no-store, max-age=0'));
readfile($path);exit;
