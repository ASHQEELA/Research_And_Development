<?php
require_once __DIR__ . '/../Database/SearchRepository.php';
require_once __DIR__ . '/FilePolicyService.php';
class SearchService {
    private $repo; private $files;
    public function __construct($repo=null,$files=null){$this->repo=$repo?:new SearchRepository();$this->files=$files?:new FilePolicyService();}
    public function search($user,$query,$limitPerType=8){$q=trim((string)$query);if(strlen($q)<2)throw new InvalidArgumentException('Search requires at least 2 characters.');if(strlen($q)>120)$q=substr($q,0,120);$limit=max(3,min(15,(int)$limitPerType));$groups=array();
        if(hasPermission($user,'view_users'))$groups['users']=$this->shapeUsers($this->repo->users($q,$limit));
        if(hasPermission($user,'view_projects')||hasPermission($user,'manage_projects'))$groups['projects']=$this->shapeProjects($this->repo->projects($q,$user['id'],hasPermission($user,'manage_projects'),$limit));
        if(hasPermission($user,'manage_tasks')||hasPermission($user,'update_own_tasks')||hasPermission($user,'view_projects'))$groups['tasks']=$this->shapeTasks($this->repo->tasks($q,$user['id'],hasPermission($user,'manage_tasks'),$limit));
        $groups['blogs']=$this->shapeBlogs($this->repo->blogs($q,hasPermission($user,'manage_content'),$limit));
        $groups['researchNews']=$this->shapeNews($this->repo->news($q,hasPermission($user,'manage_research_news'),$limit));
        $docs=array();foreach($this->repo->documents($q,60) as $f){if(!$this->files->canView($user,$f))continue;$docs[]=array('type'=>'document','id'=>$f['id'],'title'=>$f['original_name'],'subtitle'=>$f['mime_type'].' · '.$this->bytes($f['size_bytes']),'meta'=>$f['purpose'],'link'=>rdi_file_url($f['id'],true));if(count($docs)>=$limit)break;}$groups['documents']=$docs;
        $total=0;foreach($groups as $g)$total+=count($g);return array('query'=>$q,'total'=>$total,'groups'=>$groups);
    }
    private function shapeUsers($rows){$o=array();foreach($rows as $r)$o[]=array('type'=>'user','id'=>$r['id'],'title'=>$r['name'],'subtitle'=>trim(($r['rdi_member_id']??'').' · '.($r['email']??''),' ·'),'meta'=>ucwords(str_replace('_',' ',$r['role']??'')),'link'=>'#admin?tab=users&user='.$r['id']);return $o;}
    private function shapeProjects($rows){$o=array();foreach($rows as $r)$o[]=array('type'=>'project','id'=>$r['id'],'title'=>$r['name'],'subtitle'=>$this->clip($r['description']??'',130),'meta'=>$r['status']??'','link'=>'#admin?tab=projects&project='.$r['id']);return $o;}
    private function shapeTasks($rows){$o=array();foreach($rows as $r)$o[]=array('type'=>'task','id'=>$r['id'],'title'=>$r['title'],'subtitle'=>($r['project_name']??'No project').' · '.($r['priority']??'Medium'),'meta'=>$r['status']??'','link'=>'#admin?tab=tasks&task='.$r['id']);return $o;}
    private function shapeBlogs($rows){$o=array();foreach($rows as $r)$o[]=array('type'=>'blog','id'=>$r['id'],'title'=>$r['title'],'subtitle'=>$this->clip($r['excerpt']??'',130),'meta'=>$r['status']??'','link'=>'#blog');return $o;}
    private function shapeNews($rows){$o=array();foreach($rows as $r)$o[]=array('type'=>'research_news','id'=>$r['id'],'title'=>$r['title'],'subtitle'=>$this->clip($r['summary']??'',130),'meta'=>trim(($r['category']??'').' · '.($r['source']??''),' ·'),'link'=>!empty($r['url'])?$r['url']:'#research-news');return $o;}
    private function clip($s,$n){$s=trim(preg_replace('/\s+/u',' ',(string)$s));return strlen($s)>$n?substr($s,0,$n-1).'…':$s;}
    private function bytes($n){$n=(int)$n;if($n>=1048576)return round($n/1048576,1).' MB';if($n>=1024)return round($n/1024,1).' KB';return $n.' B';}
}
