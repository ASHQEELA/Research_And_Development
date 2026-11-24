<?php
require_once __DIR__.'/../includes/db.php';
$u=require_user();if($_SERVER['REQUEST_METHOD']!=='POST')json_response(array('error'=>'Method not allowed'),405);
$d=body_json();$current=(string)($d['currentPassword']??'');$new=(string)($d['newPassword']??'');rdi_require_strong_password($new,array('email'=>$u['email']??'','name'=>$u['name']??'','memberId'=>$u['rdi_member_id']??''));
$st=db()->prepare("SELECT password_hash FROM users WHERE id=?");$st->execute(array($u['id']));$hash=$st->fetchColumn();if(!$hash||!password_verify($current,$hash))json_response(array('error'=>'Current password is incorrect.'),401);
db()->prepare("UPDATE users SET password_hash=?,failed_login_count=0,locked_at=NULL,locked_until=NULL WHERE id=?")->execute(array(password_hash($new,PASSWORD_DEFAULT),$u['id']));audit_log('password_changed','user',$u['id'],null,$u);json_response(array('ok'=>true));
