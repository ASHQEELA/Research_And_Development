<?php
require_once __DIR__ . '/../includes/env.php';
rdi_env_load(__DIR__ . '/../.env');

function out($ok,$label,$detail=''){
    echo ($ok?'PASS':'FAIL').'  '.$label.($detail!==''?' — '.$detail:'').PHP_EOL;
}
function bytes_from_ini($value){
    $v=trim((string)$value); if($v==='') return 0; $last=strtolower(substr($v,-1)); $n=(float)$v;
    if($last==='g')$n*=1024; if($last==='m'||$last==='g')$n*=1024; if($last==='k'||$last==='m'||$last==='g')$n*=1024;
    return (int)$n;
}

echo "RDI Phase 4 storage diagnostic\n";
echo "==============================\n";
out(PHP_VERSION_ID>=70100,'PHP version',PHP_VERSION);
out(extension_loaded('fileinfo'),'fileinfo extension',extension_loaded('fileinfo')?'enabled':'enable extension=fileinfo');
out(function_exists('random_bytes'),'cryptographic random filenames','random_bytes available');

$cfg=require __DIR__ . '/../config/storage.php';
$path=rtrim((string)$cfg['path'],'/\\');
$outside=true;$project=realpath(__DIR__.'/..');
if($project){
    $normPath=strtolower(str_replace('\\','/',realpath($path)?:$path));
    $normProject=strtolower(str_replace('\\','/',$project));
    $outside=strpos($normPath,$normProject)!==0;
}
out($path!=='','RDI_STORAGE_PATH',$path?:'not configured');
if($path!=='' && !is_dir($path)) @mkdir($path,0700,true);
out(is_dir($path),'protected storage directory',is_dir($path)?$path:'could not create directory');
out(is_dir($path)&&is_writable($path),'protected storage writable',is_writable($path)?'writable':'grant Apache/PHP write permission');
out($outside,'storage outside project web root',$outside?'yes':'move RDI_STORAGE_PATH outside htdocs/rdi');

$uploadIni=bytes_from_ini(ini_get('upload_max_filesize'));
$postIni=bytes_from_ini(ini_get('post_max_size'));
$maxConfigured=max((int)$cfg['image_max_bytes'],(int)$cfg['document_max_bytes'],(int)$cfg['video_max_bytes']);
out($uploadIni>=$maxConfigured,'PHP upload_max_filesize',ini_get('upload_max_filesize').' (largest RDI limit '.round($maxConfigured/1048576).' MB)');
out($postIni>=$maxConfigured,'PHP post_max_size',ini_get('post_max_size').' (largest RDI limit '.round($maxConfigured/1048576).' MB)');

try{
    require_once __DIR__ . '/../includes/db.php';
    $pdo=db();
    out(true,'MySQL connection','connected');
    $tables=array('uploaded_files','users','gallery','blogs','home_sections','project_files','project_papers','task_attachments','hr_documents');
    foreach($tables as $t){
        $st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");$st->execute(array($t));
        $exists=(bool)$st->fetchColumn(); out($exists,'table '.$t,$exists?'present':'missing');
    }
    $checks=array(
      array('users','profile_file_id'),array('gallery','image_file_id'),array('blogs','thumbnail_file_id'),array('home_sections','media_file_ids'),
      array('project_files','uploaded_file_id'),array('project_papers','pdf_file_id'),array('task_attachments','uploaded_file_id'),array('hr_documents','uploaded_file_id')
    );
    foreach($checks as $c){$st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");$st->execute($c);$exists=(bool)$st->fetchColumn();out($exists,$c[0].'.'.$c[1],$exists?'present':'run database/migrate.php');}
}catch(Throwable $e){out(false,'database/migration check',$e->getMessage());}
