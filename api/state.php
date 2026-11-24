<?php
require_once __DIR__.'/../includes/state.php';
require_once __DIR__.'/../includes/notifications.php';
require_once __DIR__.'/../app/Services/FileStorageService.php';
$method=$_SERVER['REQUEST_METHOD'];
if($method==='GET'){
  $u=current_user(); json_response(load_state($u?'member':'public',$u));
}
if($method==='PUT' || $method==='POST'){
  $u=require_user(); $data=body_json(); $current=load_state('member',$u); $out=array();
  $storage=new FileStorageService();$oldContentFiles=array();$newContentFiles=array();
  if(hasPermission($u,'manage_content')){
    foreach(array('gallery','blogs','homeSections') as $k)$out[$k]=$data[$k]??$current[$k];
    foreach($current['gallery'] as $x)if(!empty($x['imageFileId']))$oldContentFiles[]=$x['imageFileId'];
    foreach($current['blogs'] as $x)if(!empty($x['thumbnailFileId']))$oldContentFiles[]=$x['thumbnailFileId'];
    foreach($current['homeSections'] as $x)foreach(($x['mediaFileIds']??array()) as $fid)if($fid)$oldContentFiles[]=$fid;
    foreach($out['gallery'] as $x){if(!empty($x['imageFileId'])){$storage->assertLink($x['imageFileId'],'gallery_image','gallery',$x['id']);$newContentFiles[]=$x['imageFileId'];}}
    foreach($out['blogs'] as $x){if(!empty($x['thumbnailFileId'])){$storage->assertLink($x['thumbnailFileId'],'blog_thumbnail','blog',$x['id']);$newContentFiles[]=$x['thumbnailFileId'];}}
    foreach($out['homeSections'] as $x){$purpose=(($x['type']??'')==='video')?'home_media_video':'home_media_image';foreach(($x['mediaFileIds']??array()) as $fid){if($fid){$storage->assertLink($fid,$purpose,'home_section',$x['id']);$newContentFiles[]=$fid;}}}
  }else{foreach(array('gallery','blogs','homeSections') as $k)$out[$k]=$current[$k];}
  /* Phase 12: research news is mutated only through /api/v1/research-news.php to preserve review, deduplication and scheduling metadata. */
  /* Phase 3: tasks are mutated only through /api/v1/tasks.php so history and authorization cannot be bypassed. */
  $out['tasks']=$current['tasks'];
  $out['settings']=$current['settings']; /* Phase 7: system config changes only through /api/v1/system-config.php. */
  save_state($out);
  if(hasPermission($u,'manage_content')){foreach(array_unique(array_diff($oldContentFiles,$newContentFiles)) as $removedId){try{$storage->deleteById($removedId);}catch(Throwable $e){error_log('[RDI file cleanup] '.$e->getMessage());}}}
  audit_log('state_updated','platform',null,'Authorized CMS/settings update',$u); json_response(array('ok'=>true));
}
json_response(array('error'=>'Method not allowed'),405);
