<?php
/* Backward-compatible Phase 10 HR adapter. New clients should use /api/v1/hr.php.
 * Phase 5 mail integration is delegated to HrService/MailService so legacy clients keep queued email delivery. */
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../app/Services/HrService.php';
$u=require_user();$svc=new HrService();$method=$_SERVER['REQUEST_METHOD']??'GET';
try{
  if($method==='GET')json_response(array('ok'=>true,'requests'=>$svc->documentRequests($u,hasPermission($u,'manage_hr_requests'))));
  if($method!=='POST')json_response(array('error'=>'Method not allowed.'),405);
  $d=body_json();$a=(string)($d['action']??'create');
  if($a==='create')json_response(array('ok'=>true,'id'=>$svc->requestDocument($u,array('documentType'=>$d['documentType']??'','note'=>$d['note']??'','payPeriod'=>$d['payPeriod']??''))),201);
  if($a==='sign'){ $svc->signNda($u,(string)($d['id']??''),(string)($d['signatureName']??''));json_response(array('ok'=>true)); }
  if($a==='document_upload'){ $svc->uploadDocument($u,(string)($d['id']??''),(string)($d['uploadId']??''));json_response(array('ok'=>true)); }
  if(in_array($a,array('accept','review','approve','reject'),true)){ $svc->decideDocument($u,(string)($d['id']??''),$a,(string)($d['adminNote']??''));json_response(array('ok'=>true)); }
  json_response(array('error'=>'Invalid HR action.'),422);
}catch(InvalidArgumentException $e){json_response(array('error'=>$e->getMessage()),422);}catch(DomainException $e){json_response(array('error'=>$e->getMessage()),403);}catch(Throwable $e){error_log('[RDI legacy HR] '.$e->getMessage());json_response(array('error'=>'HR operation could not be completed.'),500);}
