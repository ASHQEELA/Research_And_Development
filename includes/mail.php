<?php
require_once __DIR__ . '/../app/Services/MailService.php';
function rdi_mail_service(){static $svc=null;if($svc===null)$svc=new MailService();return $svc;}
function rdi_mail_safely($callback){try{return call_user_func($callback,rdi_mail_service());}catch(Throwable $e){error_log('[RDI mail queue] '.$e->getMessage());return null;}}
