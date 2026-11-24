<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit('CLI only');}
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../app/Services/MailWorkerService.php';
$defaultLimit=(int)rdi_env('RDI_MAIL_WORKER_LIMIT','20');$limit=isset($argv[1])?max(1,min(100,(int)$argv[1])):max(1,min(100,$defaultLimit));
try{$summary=(new MailWorkerService())->run($limit);echo '[RDI mail] processed='.$summary['processed'].' sent='.$summary['sent'].' retried='.$summary['retried'].' failed='.$summary['failed'].PHP_EOL;exit(0);}catch(Throwable $e){fwrite(STDERR,'[RDI mail] '.$e->getMessage().PHP_EOL);exit(1);}
