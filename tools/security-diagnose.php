<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit("Run security diagnostics from the command line.\n");}
require_once __DIR__.'/../includes/db.php';
$checks=array();function scheck(&$c,$name,$ok,$detail){$c[]=array($name,(bool)$ok,$detail);}
$key=(string)rdi_env('APP_KEY','');scheck($checks,'APP_KEY',strlen($key)>=32&&strpos($key,'replace-with-')!==0,'Use a private random 32+ character key; never commit it.');
scheck($checks,'OpenSSL',extension_loaded('openssl'),'Required for encrypted TOTP secrets.');
scheck($checks,'Password minimum',(int)rdi_env('RDI_PASSWORD_MIN_LENGTH','12')>=12,'Configured minimum: '.rdi_env('RDI_PASSWORD_MIN_LENGTH','12'));
scheck($checks,'Email verification',rdi_env_bool('RDI_REQUIRE_EMAIL_VERIFICATION',true),'Should be enabled in production.');
scheck($checks,'Session SameSite',in_array(rdi_env('RDI_SESSION_SAMESITE','Lax'),array('Lax','Strict','None'),true),'Configured: '.rdi_env('RDI_SESSION_SAMESITE','Lax'));
try{$st=db()->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('email_verification_tokens','security_rate_limits')");$st->execute();$count=(int)$st->fetchColumn();scheck($checks,'Migration 006 tables',$count===2,$count.'/2 tables found');}catch(Throwable $e){scheck($checks,'Database security tables',false,$e->getMessage());}
$all=true;foreach($checks as $x){echo ($x[1]?'PASS':'FAIL')."  ".$x[0]." — ".$x[2]."\n";if(!$x[1])$all=false;}exit($all?0:1);
