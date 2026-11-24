<?php
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../app/Services/FileStorageService.php';
$u=require_user();
if($_SERVER['REQUEST_METHOD']==='GET')json_response(array('ok'=>true,'user'=>$u));
if($_SERVER['REQUEST_METHOD']!=='POST')json_response(array('error'=>'Method not allowed'),405);
$d=body_json();
$name=trim($d['name']??'');if(!$name)json_response(array('error'=>'Full name is required.'),422);
$department=trim($d['department']??'');$team=trim($d['team']??'');$storage=new FileStorageService();
$current=user_row_by_id($u['id']);$oldFile=$current['profile_file_id']??null;$newFile=$oldFile;
if(array_key_exists('profileFileId',$d)){
  $newFile=trim((string)$d['profileFileId']);if($newFile==='')$newFile=null;
  if($newFile)$storage->assertLink($newFile,'profile_picture','user',$u['id']);
}
$legacyImage=$newFile?null:($current['profile_image']??null);
$st=db()->prepare("UPDATE users SET name=?,department=?,team=?,profile_image=?,profile_file_id=? WHERE id=?");$st->execute(array($name,$department,$team,$legacyImage,$newFile,$u['id']));
if($oldFile&&$oldFile!==$newFile)$storage->deleteById($oldFile);
audit_log('profile_updated','user',$u['id'],$oldFile!==$newFile?'Profile picture changed':null,$u);
json_response(array('ok'=>true,'user'=>user_row_by_id($u['id'])));
