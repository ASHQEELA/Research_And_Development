<?php
require_once __DIR__.'/db.php';
require_once __DIR__.'/../app/Services/ProjectService.php';
require_once __DIR__.'/../app/Services/TaskService.php';
function dt_out($v){ return $v ? str_replace(' ','T',$v) : null; }
function sql_dt($v){ if(!$v)return null; return str_replace('T',' ',substr($v,0,19)); }

function load_state($mode='public',$user=null) {
  $pdo=db();
  $st=$pdo->prepare("UPDATE blogs SET status='published' WHERE status='scheduled' AND publish_at IS NOT NULL AND publish_at <= NOW()");$st->execute();
  try{require_once __DIR__.'/../app/Services/ResearchNewsService.php';(new ResearchNewsService())->publishDue();}catch(Throwable $e){error_log('[RDI scheduled research publish] '.$e->getMessage());}
  if($user===null && $mode!=='public') $user=current_user();
  $state=array(
    'users'=>array(),'gallery'=>array(),'blogs'=>array(),'news'=>array(),'homeSections'=>array(),'messages'=>array(),'applications'=>array(),'tasks'=>array(),'settings'=>array(),
    'memberInvites'=>array(),'roles'=>array(),'permissions'=>array(),'rolePermissions'=>array(),'hrRequests'=>array(),'auditLogs'=>array(),'projects'=>array(),'currentUser'=>$user
  );

  $st=$pdo->prepare("SELECT * FROM gallery ORDER BY item_date DESC, created_at DESC");$st->execute();foreach($st->fetchAll() as $r) $state['gallery'][]=array('id'=>$r['id'],'title'=>$r['title'],'category'=>$r['category'],'image'=>(!empty($r['image_file_id'])?rdi_file_url($r['image_file_id']):$r['image']),'imageFileId'=>$r['image_file_id']??null,'description'=>$r['description'],'date'=>$r['item_date']);
  $st=$pdo->prepare("SELECT * FROM blogs ORDER BY COALESCE(publish_at,created_at) DESC");$st->execute();foreach($st->fetchAll() as $r) $state['blogs'][]=array('id'=>$r['id'],'title'=>$r['title'],'slug'=>$r['slug'],'excerpt'=>$r['excerpt'],'body'=>$r['body'],'image'=>(!empty($r['thumbnail_file_id'])?rdi_file_url($r['thumbnail_file_id']):$r['image']),'thumbnailFileId'=>$r['thumbnail_file_id']??null,'status'=>$r['status'],'publishAt'=>dt_out($r['publish_at']),'createdAt'=>dt_out($r['created_at']));
  $canManageNews=$user&&hasPermission($user,'manage_research_news');
  $newsSql=$canManageNews?"SELECT * FROM research_news ORDER BY COALESCE(created_at,published_at) DESC":"SELECT * FROM research_news WHERE approved=1 AND review_status='published' ORDER BY published_at DESC";
  $st=$pdo->prepare($newsSql);$st->execute();foreach($st->fetchAll() as $r) $state['news'][]=array('id'=>$r['id'],'title'=>$r['title'],'source'=>$r['source'],'sourceType'=>$r['source_type']??null,'url'=>$r['url'],'doi'=>$r['doi']??null,'arxivId'=>$r['arxiv_id']??null,'summary'=>$r['summary'],'aiSummary'=>$r['ai_summary']??null,'category'=>$r['category'],'relevanceScore'=>(float)($r['relevance_score']??0),'reviewStatus'=>$r['review_status']??(!empty($r['approved'])?'published':'pending'),'approved'=>(bool)$r['approved'],'generated'=>(bool)$r['generated'],'aiGenerated'=>(bool)($r['ai_generated']??0),'publishedAt'=>dt_out($r['published_at']),'scheduledPublishAt'=>dt_out($r['scheduled_publish_at']??null),'duplicateOfId'=>$r['duplicate_of_id']??null,'duplicateReason'=>$r['duplicate_reason']??null);
  $st=$pdo->prepare("SELECT * FROM home_sections ORDER BY sort_order,id");$st->execute();foreach($st->fetchAll() as $r){
    $ids=array();if(!empty($r['media_file_ids'])){$decoded=json_decode($r['media_file_ids'],true);if(is_array($decoded))$ids=$decoded;}
    $media=$r['media'];if($ids){$urls=array();foreach($ids as $fid)if($fid)$urls[]=rdi_file_url($fid);$media=implode(',',$urls);}
    $state['homeSections'][]=array('id'=>$r['id'],'type'=>$r['type'],'title'=>$r['title'],'description'=>$r['description'],'media'=>$media,'mediaFileIds'=>$ids,'buttonText'=>$r['button_text'],'buttonLink'=>$r['button_link'],'enabled'=>(bool)$r['enabled']);
  }

  if($user){
    if(hasPermission($user,'view_projects')||hasPermission($user,'manage_projects')){
      try{$projectService=new ProjectService();$state['projects']=$projectService->listProjects($user);}catch(Throwable $e){error_log('[RDI projects state] '.$e->getMessage());}
    }
    try{$taskService=new TaskService();$state['tasks']=$taskService->listTasks($user);}catch(Throwable $e){error_log('[RDI tasks state] '.$e->getMessage());}

    if(hasPermission($user,'view_users')){
      $ust=$pdo->prepare("SELECT id,rdi_member_id,name,email,email_verified_at,role,department,team,profile_image,profile_file_id,status,join_date,deleted_at,created_at,totp_enabled FROM users ORDER BY created_at DESC");$ust->execute();$users=$ust->fetchAll();
      $ost=$pdo->prepare("SELECT user_id,permission_key,allowed FROM user_permissions");$ost->execute();$ov=$ost->fetchAll();$ovMap=array();foreach($ov as $x)$ovMap[$x['user_id']][$x['permission_key']]=(bool)$x['allowed'];
      $pmMap=array();$pst=$pdo->prepare("SELECT user_id,project_id FROM project_memberships");$pst->execute();foreach($pst->fetchAll() as $m)$pmMap[$m['user_id']][]=$m['project_id'];
      foreach($users as $x){if(!empty($x['profile_file_id']))$x['profile_image']=rdi_file_url($x['profile_file_id']);$x['permissions']=effective_permissions($x);$x['permissionOverrides']=$ovMap[$x['id']]??array();$x['projectIds']=$pmMap[$x['id']]??array();$state['users'][]=$x;}
      $rst=$pdo->prepare("SELECT slug,name,member_code,description FROM roles ORDER BY FIELD(slug,'super_admin','admin','researcher','intern'),name");$rst->execute();foreach($rst->fetchAll() as $r)$state['roles'][]=$r;
      if(hasPermission($user,'manage_roles')||hasPermission($user,'assign_permissions')){
        $pst2=$pdo->prepare("SELECT permission_key,name,description FROM permissions ORDER BY name");$pst2->execute();foreach($pst2->fetchAll() as $r)$state['permissions'][]=$r;
        $rpst=$pdo->prepare("SELECT role_slug,permission_key FROM role_permissions");$rpst->execute();foreach($rpst->fetchAll() as $r)$state['rolePermissions'][$r['role_slug']][]=$r['permission_key'];
      }
    }
    if(hasPermission($user,'create_member_ids')) {$mist=$pdo->prepare("SELECT mi.*,u.name AS used_by_name FROM member_invites mi LEFT JOIN users u ON u.id=mi.used_by ORDER BY mi.created_at DESC");$mist->execute();foreach($mist->fetchAll() as $r)$state['memberInvites'][]=$r;}
    if(hasPermission($user,'manage_content')) {$cmst=$pdo->prepare("SELECT * FROM contact_messages ORDER BY created_at DESC");$cmst->execute();foreach($cmst->fetchAll() as $r)$state['messages'][]=array('id'=>$r['id'],'name'=>$r['name'],'email'=>$r['email'],'subject'=>$r['subject'],'message'=>$r['message'],'createdAt'=>dt_out($r['created_at']),'emailStatus'=>$r['email_status']);}
    if(hasPermission($user,'manage_hr_requests')) {$hr=$pdo->prepare("SELECT h.*,u.name,u.email,u.rdi_member_id,d.signed_by_name,d.signed_at,d.uploaded_file_id FROM hr_requests h JOIN users u ON u.id=h.user_id LEFT JOIN hr_documents d ON d.request_id=h.id ORDER BY h.requested_at DESC");$hr->execute();}
    else {$hr=$pdo->prepare("SELECT h.*,u.name,u.email,u.rdi_member_id,d.signed_by_name,d.signed_at,d.uploaded_file_id FROM hr_requests h JOIN users u ON u.id=h.user_id LEFT JOIN hr_documents d ON d.request_id=h.id WHERE h.user_id=? ORDER BY h.requested_at DESC");$hr->execute(array($user['id']));}
    foreach($hr as $r)$state['hrRequests'][]=array('id'=>$r['id'],'userId'=>$r['user_id'],'name'=>$r['name'],'email'=>$r['email'],'memberId'=>$r['rdi_member_id'],'documentType'=>$r['document_type'],'requestNote'=>$r['request_note'],'payPeriod'=>$r['pay_period']??null,'status'=>$r['status'],'adminNote'=>$r['admin_note'],'requestedAt'=>dt_out($r['requested_at']),'reviewedAt'=>dt_out($r['reviewed_at']),'approvedAt'=>dt_out($r['approved_at']),'signedByName'=>$r['signed_by_name']??null,'signedAt'=>dt_out($r['signed_at']??null),'uploadedFileId'=>$r['uploaded_file_id']??null,'uploadedFileUrl'=>!empty($r['uploaded_file_id'])?rdi_file_url($r['uploaded_file_id'],true):null);
    if(hasPermission($user,'view_audit_logs')) {$ast=$pdo->prepare("SELECT a.*,u.name AS actor_name FROM audit_logs a LEFT JOIN users u ON u.id=a.actor_user_id ORDER BY a.created_at DESC LIMIT 200");$ast->execute();foreach($ast->fetchAll() as $r)$state['auditLogs'][]=$r;}
  }

  $sst=$pdo->prepare("SELECT setting_key,setting_value FROM settings");$sst->execute();foreach($sst->fetchAll() as $r){
    $v=$r['setting_value']; if(in_array($r['setting_key'],array('autoApproveNews','demoAutomation'),true)) $v=$v==='1';
    $state['settings'][$r['setting_key']]=$v;
  }
  $state['settings'] += array('contactEmail'=>'info.rd.innovators@gmail.com','contactEndpoint'=>'','researchApiEndpoint'=>'','autoApproveNews'=>false,'demoAutomation'=>false,'newsAutomationIntervalHours'=>'6','newsMaxItems'=>'5','newsCategories'=>'cs.AI,cs.LG,cs.CV,cs.CL,cs.RO','newsSources'=>'arxiv,crossref','newsTopics'=>'Artificial Intelligence,Machine Learning,Computer Vision,Natural Language Processing,Robotics,Cybersecurity,Cloud Computing,IoT','newsTitleSimilarityThreshold'=>'88','newsMinimumRelevanceScore'=>'25','newsDefaultPublishDelayMinutes'=>'0','lastNewsAutomationAt'=>'','lastNewsAutomationStatus'=>'never','lastNewsAutomationCount'=>'0','lastNewsAutomationMessage'=>'Not run yet.','lastNewsAutomationSource'=>'arXiv','siteName'=>'RDI Innovators','rdiEmailFormat'=>'username.rdi@gmail.com','rdiEmailDomain'=>'gmail.com','passwordResetMinutes'=>'30','securityPasswordMinLength'=>'12','securityLoginMaxAttempts'=>'5','securityLoginWindowSeconds'=>'900','securityLoginLockSeconds'=>'900','securityRequireEmailVerification'=>'1','securityTotpIssuer'=>'RDI Innovators');
  if(!$user){
    /* Public visitors do not need internal automation endpoints/settings. */
    $state['settings']=array('siteName'=>$state['settings']['siteName'],'contactEmail'=>$state['settings']['contactEmail'],'rdiEmailFormat'=>$state['settings']['rdiEmailFormat']);
  }
  return $state;
}

function save_state($s) {
  $pdo=db(); $pdo->beginTransaction();
  try{
    $maps=array(
      'gallery'=>array('table'=>'gallery','cols'=>array('id','title','category','image','image_file_id','description','item_date'),'vals'=>function($x){return array($x['id'],$x['title'],isset($x['category'])?$x['category']:'Project',empty($x['imageFileId'])?(isset($x['image'])?$x['image']:''):null,$x['imageFileId']??null,isset($x['description'])?$x['description']:'',!empty($x['date'])?$x['date']:null);}),
      'blogs'=>array('table'=>'blogs','cols'=>array('id','title','slug','excerpt','body','image','thumbnail_file_id','status','publish_at','created_at'),'vals'=>function($x){return array($x['id'],$x['title'],isset($x['slug'])?$x['slug']:'',isset($x['excerpt'])?$x['excerpt']:'',isset($x['body'])?$x['body']:'',empty($x['thumbnailFileId'])?(isset($x['image'])?$x['image']:''):null,$x['thumbnailFileId']??null,isset($x['status'])?$x['status']:'draft',sql_dt(isset($x['publishAt'])?$x['publishAt']:null),sql_dt(isset($x['createdAt'])?$x['createdAt']:date('c')));}),
      'homeSections'=>array('table'=>'home_sections','cols'=>array('id','type','title','description','media','media_file_ids','button_text','button_link','enabled','sort_order'),'vals'=>function($x,$i){$ids=isset($x['mediaFileIds'])&&is_array($x['mediaFileIds'])?$x['mediaFileIds']:array();return array($x['id'],isset($x['type'])?$x['type']:'banner',isset($x['title'])?$x['title']:'',isset($x['description'])?$x['description']:'',$ids?null:(isset($x['media'])?$x['media']:''),$ids?json_encode(array_values($ids)):null,isset($x['buttonText'])?$x['buttonText']:'',isset($x['buttonLink'])?$x['buttonLink']:'',!empty($x['enabled'])?1:0,$i);})
    );
    foreach($maps as $key=>$m){
      if(!array_key_exists($key,$s))continue;
      $del=$pdo->prepare("DELETE FROM {$m['table']}");$del->execute(); $cols=implode(',',$m['cols']); $ph=implode(',',array_fill(0,count($m['cols']),'?')); $st=$pdo->prepare("INSERT INTO {$m['table']} ($cols) VALUES ($ph)");
      $items=is_array($s[$key])?$s[$key]:array(); foreach($items as $i=>$x){$vals=$key==='homeSections'?call_user_func($m['vals'],$x,$i):call_user_func($m['vals'],$x);$st->execute($vals);}
    }
    if(isset($s['settings']) && is_array($s['settings'])){$st=$pdo->prepare("INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");foreach($s['settings'] as $k=>$v){if(is_bool($v))$v=$v?'1':'0';$st->execute(array($k,(string)$v));}}
    $pdo->commit();
  }catch(Throwable $e){$pdo->rollBack();throw $e;}
}
