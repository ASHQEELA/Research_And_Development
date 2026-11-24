<?php
require_once __DIR__ . '/../Database/ResearchNewsRepository.php';
require_once __DIR__ . '/NotificationService.php';

class ResearchNewsService {
    private $repo;
    public function __construct($repo=null){$this->repo=$repo?:new ResearchNewsRepository();}
    private function len($v){return function_exists('mb_strlen')?mb_strlen((string)$v,'UTF-8'):strlen((string)$v);}
    private function clean($v){$v=html_entity_decode(strip_tags((string)$v),ENT_QUOTES|ENT_HTML5,'UTF-8');$v=preg_replace('/\s+/u',' ',trim($v));return $v;}
    public function canonicalTitle($title){$x=strtolower($this->clean($title));$x=preg_replace('/[^a-z0-9\s]+/',' ',$x);$stop=array('a','an','the','of','on','in','for','to','and','or','with','using','via','towards','toward','from');$tokens=array_values(array_filter(preg_split('/\s+/',$x),function($t)use($stop){return $t!==''&&!in_array($t,$stop,true);}));return implode(' ',array_slice($tokens,0,80));}
    public function normalizeDoi($v){$v=trim((string)$v);if($v==='')return null;$v=preg_replace('#^https?://(dx\.)?doi\.org/#i','',$v);return strtolower(rtrim($v,'.'));}
    public function normalizeArxiv($v){$v=trim((string)$v);if($v==='')return null;$v=preg_replace('#^https?://arxiv\.org/(abs|pdf)/#i','',$v);$v=preg_replace('/\.pdf$/i','',$v);$v=preg_replace('/v\d+$/i','',$v);return strtolower($v);}
    public function similarity($a,$b){$a=$this->canonicalTitle($a);$b=$this->canonicalTitle($b);if($a===''||$b==='')return 0.0;if($a===$b)return 100.0;similar_text($a,$b,$charPct);$ta=array_unique(explode(' ',$a));$tb=array_unique(explode(' ',$b));$inter=count(array_intersect($ta,$tb));$union=count(array_unique(array_merge($ta,$tb)));$j=$union?($inter/$union)*100:0;return round(max($charPct,$j),2);}
    private function topics($settings){$raw=(string)($settings['newsTopics']??'Artificial Intelligence,Machine Learning,Computer Vision,Natural Language Processing,Robotics,Cybersecurity');return array_values(array_filter(array_map('trim',explode(',',$raw))));}
    public function relevance($item,$settings){
        $topics=$this->topics($settings);$title=strtolower((string)($item['title']??''));$abstract=strtolower((string)($item['abstract']??$item['summary']??''));$category=strtolower((string)($item['category']??''));$score=0;$matched=0;
        foreach($topics as $topic){$t=strtolower($topic);if($t==='')continue;$hit=false;if(strpos($title,$t)!==false){$score+=24;$hit=true;}elseif(strpos($category,$t)!==false){$score+=18;$hit=true;}elseif(strpos($abstract,$t)!==false){$score+=10;$hit=true;}if($hit)$matched++;if($matched>=3)break;}
        if(!empty($item['doi'])||!empty($item['arxivId']))$score+=10;if(trim((string)($item['abstract']??''))!=='')$score+=8;
        $ts=!empty($item['publishedAt'])?strtotime($item['publishedAt']):false;if($ts){$days=max(0,(time()-$ts)/86400);$score+=$days<=7?18:($days<=30?13:($days<=90?7:2));}
        return round(min(100,max(0,$score)),2);
    }
    public function duplicateFor($item,$threshold){
        $doi=$this->normalizeDoi($item['doi']??'');$arxiv=$this->normalizeArxiv($item['arxivId']??'');$exact=$this->repo->exactIdentifier($doi,$arxiv);if($exact)return array('id'=>$exact['id'],'reason'=>$doi?'Exact DOI match':'Exact arXiv ID match','similarity'=>100);
        $title=$item['title']??'';$canonical=$this->canonicalTitle($title);$best=null;
        foreach($this->repo->recentCandidates(1200) as $r){if($canonical!==''&&!empty($r['canonical_title'])&&$canonical===$r['canonical_title'])return array('id'=>$r['id'],'reason'=>'Exact normalized-title match','similarity'=>100);$s=$this->similarity($title,$r['title']);if($s>=(float)$threshold&&(!$best||$s>$best['similarity']))$best=array('id'=>$r['id'],'reason'=>'Title similarity '.$s.'%','similarity'=>$s);}
        return $best;
    }
    public function ingest($items,$settings,$aiUsed=false){
        $threshold=max(70,min(100,(float)($settings['newsTitleSimilarityThreshold']??88)));$minScore=max(0,min(100,(float)($settings['newsMinimumRelevanceScore']??25)));$maxItems=max(1,min(20,(int)($settings['newsMaxItems']??5)));$result=array('imported'=>0,'duplicates'=>0,'lowRelevance'=>0,'ids'=>array());
        foreach($items as $item){
            if($result['imported']>=$maxItems)break;
            $score=$this->relevance($item,$settings);if($score<$minScore){$result['lowRelevance']++;continue;}
            $doi=$this->normalizeDoi($item['doi']??'');$arxiv=$this->normalizeArxiv($item['arxivId']??'');$dup=$this->duplicateFor(array_merge($item,array('doi'=>$doi,'arxivId'=>$arxiv)),$threshold);
            $pubTs=!empty($item['publishedAt'])?strtotime($item['publishedAt']):false;$row=array(
              'id'=>$item['id'],'title'=>$this->clean($item['title']??''),'canonical_title'=>$this->canonicalTitle($item['title']??''),'source'=>$this->clean($item['source']??''),'source_type'=>strtolower($item['sourceType']??'manual'),'url'=>trim((string)($item['url']??'')),'doi'=>$doi,'arxiv_id'=>$arxiv,
              'summary'=>$this->clean($item['summary']??''),'ai_summary'=>$aiUsed?$this->clean($item['summary']??''):null,'category'=>$this->clean($item['category']??'Research'),'relevance_score'=>$score,'review_status'=>$dup?'duplicate':'pending','approved'=>0,'generated'=>1,'ai_generated'=>$aiUsed?1:0,'published_at'=>$pubTs?date('Y-m-d H:i:s',$pubTs):date('Y-m-d H:i:s'),'scheduled_publish_at'=>null,'duplicate_of_id'=>$dup?$dup['id']:null,'duplicate_reason'=>$dup?$dup['reason']:null
            );
            if($row['title']==='')continue;$saved=$this->repo->insert($row);if(!$saved)continue;$result['ids'][]=$row['id'];if($dup)$result['duplicates']++;else$result['imported']++;
        }
        return $result;
    }
    private function requireManage($actor){if(!$actor||!hasPermission($actor,'manage_research_news'))throw new DomainException('Permission denied: manage_research_news');}
    public function queue($actor,$filters=array()){$this->requireManage($actor);return array('items'=>$this->repo->queue($filters),'stats'=>$this->repo->stats());}
    private function validateContent($data,$existing){
        $title=$this->clean(array_key_exists('title',$data)?$data['title']:$existing['title']);if($title===''||$this->len($title)>255)throw new InvalidArgumentException('Title is required and must be 255 characters or fewer.');
        $summary=$this->clean(array_key_exists('summary',$data)?$data['summary']:$existing['summary']);if($this->len($summary)>3000)throw new InvalidArgumentException('Summary is too long.');
        $source=$this->clean(array_key_exists('source',$data)?$data['source']:$existing['source']);$category=$this->clean(array_key_exists('category',$data)?$data['category']:$existing['category']);$url=trim((string)(array_key_exists('url',$data)?$data['url']:$existing['url']));if($url!==''&&!filter_var($url,FILTER_VALIDATE_URL))throw new InvalidArgumentException('Source URL is invalid.');
        $doi=$this->normalizeDoi(array_key_exists('doi',$data)?$data['doi']:$existing['doi']);$arxiv=$this->normalizeArxiv(array_key_exists('arxivId',$data)?$data['arxivId']:$existing['arxiv_id']);
        return array('title'=>$title,'canonical_title'=>$this->canonicalTitle($title),'summary'=>$summary,'source'=>$source,'category'=>$category?:'Research','url'=>$url,'doi'=>$doi,'arxiv_id'=>$arxiv,'relevance_score'=>(float)$existing['relevance_score']);
    }
    public function edit($actor,$id,$data){$this->requireManage($actor);$x=$this->repo->item($id);if(!$x)throw new OutOfBoundsException('Research news item not found.');$row=$this->validateContent($data,$x);$saved=$this->repo->updateContent($id,$row);audit_log('research_news_edited','research_news',$id,$saved['title'],$actor);return $saved;}
    private function notifyPublished($item){try{$svc=new NotificationService();$svc->researchUpdate($item['id'],$item['title'],$item['category']?:'Research');}catch(Throwable $e){error_log('[RDI research publish notification] '.$e->getMessage());}}
    public function review($actor,$id,$decision,$data=array()){
        $this->requireManage($actor);$x=$this->repo->item($id);if(!$x)throw new OutOfBoundsException('Research news item not found.');$decision=strtolower(trim((string)$decision));
        if($decision==='edit')return $this->edit($actor,$id,$data);
        if($decision==='reject'){$reason=$this->clean($data['reason']??'');$saved=$this->repo->setReview($id,'rejected',0,null,$actor['id'],$reason?:null);audit_log('research_news_rejected','research_news',$id,$reason?:$saved['title'],$actor);return $saved;}
        if($decision==='approve'){
            if(isset($data['title'])||isset($data['summary'])||isset($data['category'])||isset($data['source'])||isset($data['url']))$x=$this->edit($actor,$id,$data);
            $schedule=trim((string)($data['publishAt']??''));$ts=$schedule!==''?strtotime($schedule):false;if($schedule!==''&&!$ts)throw new InvalidArgumentException('Scheduled publish time is invalid.');
            if($schedule!==''&&$ts<=time()+30)throw new InvalidArgumentException('Scheduled publish time must be in the future.');
            if($ts){$saved=$this->repo->setReview($id,'scheduled',0,date('Y-m-d H:i:s',$ts),$actor['id'],null);audit_log('research_news_scheduled','research_news',$id,'Publish at '.date('c',$ts),$actor);return $saved;}
            $saved=$this->repo->setReview($id,'published',1,null,$actor['id'],null);$this->notifyPublished($saved);audit_log('research_news_published','research_news',$id,$saved['title'],$actor);return $saved;
        }
        throw new InvalidArgumentException('Unknown review decision.');
    }
    public function publishDue(){ $rows=$this->repo->dueScheduled();$n=0;foreach($rows as $r){$saved=$this->repo->publish($r['id']);$this->notifyPublished($saved);audit_log('research_news_scheduled_publish','research_news',$r['id'],$r['title'],null);$n++;}return $n; }
    public function delete($actor,$id){$this->requireManage($actor);$x=$this->repo->item($id);if(!$x)throw new OutOfBoundsException('Research news item not found.');$this->repo->delete($id);audit_log('research_news_deleted','research_news',$id,$x['title'],$actor);return true;}
}
