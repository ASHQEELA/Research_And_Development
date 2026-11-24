<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit('CLI only');}
require_once __DIR__.'/../includes/db.php';
$checks=array();
$checks['PHP']=PHP_VERSION;
$checks['openssl']=extension_loaded('openssl')?'ON':'OFF';
$checks['SMTP host']=rdi_env('RDI_SMTP_HOST','')!==''?'configured':'MISSING';
$checks['SMTP port']=(string)rdi_env('RDI_SMTP_PORT','587');
$checks['SMTP user']=rdi_env('RDI_SMTP_USER','')!==''?'configured':'not set';
$checks['SMTP password']=rdi_env('RDI_SMTP_PASS','')!==''?'configured':'not set';
$checks['From email']=filter_var((string)rdi_env('RDI_SMTP_FROM_EMAIL',''),FILTER_VALIDATE_EMAIL)?'valid':'MISSING/INVALID';
$autoload=__DIR__.'/../vendor/autoload.php';$checks['Composer autoload']=is_file($autoload)?'found':'MISSING - run composer install';
if(is_file($autoload)){require_once $autoload;$checks['PHPMailer']=class_exists('PHPMailer\\PHPMailer\\PHPMailer')?'loaded':'NOT LOADED';}
try{db();$checks['Database']='connected';$st=db()->prepare("SHOW TABLES LIKE 'mail_queue'");$st->execute();$checks['mail_queue']=$st->fetchColumn()?'exists':'MISSING - run database/migrate.php';}catch(Throwable $e){$checks['Database']='ERROR: '.$e->getMessage();}
foreach($checks as $k=>$v)echo str_pad($k,20).': '.$v.PHP_EOL;
