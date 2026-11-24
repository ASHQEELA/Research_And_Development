<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit("Run this diagnostic from the command line.\n");}
require_once __DIR__.'/../includes/db.php';
$checks=array();
function p11check(&$checks,$label,$ok,$detail=''){$checks[]=array($label,$ok,$detail);echo ($ok?'[PASS] ':'[FAIL] ').$label.($detail?' — '.$detail:'')."\n";}
try{
  $pdo=db();
  foreach(array('researcher_profiles','researcher_publications') as $table){$st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");$st->execute(array($table));p11check($checks,'Table '.$table,(bool)$st->fetchColumn());}
  $columns=array('researcher_profiles'=>array('biography','research_interests','expertise','orcid','google_scholar_url','github_url','linkedin_url','public_slug','is_public'),'researcher_publications'=>array('title','authors','publication_type','venue','publication_year','doi','url','is_public'));
  foreach($columns as $table=>$cols)foreach($cols as $col){$st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");$st->execute(array($table,$col));p11check($checks,$table.'.'.$col,(bool)$st->fetchColumn());}
  $missing=$pdo->prepare("SELECT COUNT(*) FROM users u LEFT JOIN researcher_profiles p ON p.user_id=u.id WHERE u.deleted_at IS NULL AND p.user_id IS NULL");$missing->execute();$count=(int)$missing->fetchColumn();p11check($checks,'Existing active users have researcher profile rows',$count===0,$count.' missing');
}catch(Throwable $e){p11check($checks,'Database connection/schema',false,$e->getMessage());}
$failed=array_filter($checks,function($c){return !$c[1];});echo "\n".($failed?'Phase 11 diagnostic FAILED.':'Phase 11 diagnostic PASSED.')."\n";exit($failed?1:0);
