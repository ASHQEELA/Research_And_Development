<?php
require_once __DIR__ . '/../../includes/db.php';

class ResearchNewsRepository {
    private $pdo;
    public function __construct($pdo=null){$this->pdo=$pdo?:db();}
    public function pdo(){return $this->pdo;}

    public function item($id){$st=$this->pdo->prepare("SELECT * FROM research_news WHERE id=? LIMIT 1");$st->execute(array($id));return $st->fetch()?:null;}
    public function recentCandidates($limit=1000){$limit=max(10,min(5000,(int)$limit));$st=$this->pdo->prepare("SELECT id,title,canonical_title,doi,arxiv_id,review_status FROM research_news ORDER BY COALESCE(created_at,published_at) DESC LIMIT ".$limit);$st->execute();return $st->fetchAll();}
    public function exactIdentifier($doi,$arxivId){
        if($doi){$st=$this->pdo->prepare("SELECT id,title,review_status FROM research_news WHERE LOWER(doi)=LOWER(?) LIMIT 1");$st->execute(array($doi));$r=$st->fetch();if($r)return $r;}
        if($arxivId){$st=$this->pdo->prepare("SELECT id,title,review_status FROM research_news WHERE LOWER(arxiv_id)=LOWER(?) LIMIT 1");$st->execute(array($arxivId));$r=$st->fetch();if($r)return $r;}
        return null;
    }
    public function insert($r){
        $sql="INSERT IGNORE INTO research_news(id,title,canonical_title,source,source_type,url,doi,arxiv_id,summary,ai_summary,category,relevance_score,review_status,approved,generated,ai_generated,published_at,scheduled_publish_at,duplicate_of_id,duplicate_reason) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
        $st=$this->pdo->prepare($sql);$st->execute(array($r['id'],$r['title'],$r['canonical_title'],$r['source'],$r['source_type'],$r['url'],$r['doi'],$r['arxiv_id'],$r['summary'],$r['ai_summary'],$r['category'],$r['relevance_score'],$r['review_status'],$r['approved'],$r['generated'],$r['ai_generated'],$r['published_at'],$r['scheduled_publish_at'],$r['duplicate_of_id'],$r['duplicate_reason']));
        return $st->rowCount()>0?$this->item($r['id']):null;
    }
    public function updateContent($id,$r){$st=$this->pdo->prepare("UPDATE research_news SET title=?,canonical_title=?,source=?,url=?,summary=?,category=?,doi=?,arxiv_id=?,relevance_score=? WHERE id=?");$st->execute(array($r['title'],$r['canonical_title'],$r['source'],$r['url'],$r['summary'],$r['category'],$r['doi'],$r['arxiv_id'],$r['relevance_score'],$id));return $this->item($id);}
    public function setReview($id,$status,$approved,$scheduledAt,$actorId,$reason=null){$st=$this->pdo->prepare("UPDATE research_news SET review_status=?,approved=?,scheduled_publish_at=?,reviewed_by=?,reviewed_at=NOW(),rejection_reason=? WHERE id=?");$st->execute(array($status,$approved,$scheduledAt,$actorId,$reason,$id));return $this->item($id);}
    public function publish($id,$actorId=null){$st=$this->pdo->prepare("UPDATE research_news SET review_status='published',approved=1,scheduled_publish_at=NULL,reviewed_by=COALESCE(?,reviewed_by),reviewed_at=COALESCE(reviewed_at,NOW()) WHERE id=?");$st->execute(array($actorId,$id));return $this->item($id);}
    public function dueScheduled(){ $st=$this->pdo->prepare("SELECT * FROM research_news WHERE review_status='scheduled' AND approved=0 AND scheduled_publish_at IS NOT NULL AND scheduled_publish_at<=NOW() ORDER BY scheduled_publish_at ASC");$st->execute();return $st->fetchAll(); }
    public function delete($id){$st=$this->pdo->prepare("DELETE FROM research_news WHERE id=?");$st->execute(array($id));return $st->rowCount();}

    public function queue($filters=array()){
        $where=array();$params=array();
        $status=trim((string)($filters['status']??''));if($status!==''&&$status!=='all'){$where[]='n.review_status=?';$params[]=$status;}
        $source=trim((string)($filters['source']??''));if($source!==''&&$source!=='all'){$where[]='n.source_type=?';$params[]=$source;}
        $topic=trim((string)($filters['topic']??''));if($topic!==''&&$topic!=='all'){$where[]='n.category=?';$params[]=$topic;}
        $q=trim((string)($filters['q']??''));if($q!==''){$where[]='(n.title LIKE ? OR n.summary LIKE ? OR n.source LIKE ? OR n.doi LIKE ? OR n.arxiv_id LIKE ?)';$needle='%'.$q.'%';for($i=0;$i<5;$i++)$params[]=$needle;}
        $sql="SELECT n.*,u.name AS reviewed_by_name,d.title AS duplicate_of_title FROM research_news n LEFT JOIN users u ON CONVERT(u.id USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(n.reviewed_by USING utf8mb4) COLLATE utf8mb4_unicode_ci LEFT JOIN research_news d ON d.id=n.duplicate_of_id".($where?' WHERE '.implode(' AND ',$where):'')." ORDER BY CASE n.review_status WHEN 'pending' THEN 0 WHEN 'scheduled' THEN 1 WHEN 'duplicate' THEN 2 WHEN 'rejected' THEN 3 ELSE 4 END,n.relevance_score DESC,COALESCE(n.created_at,n.published_at) DESC LIMIT 500";
        $st=$this->pdo->prepare($sql);$st->execute($params);return $st->fetchAll();
    }
    public function stats(){
        $st=$this->pdo->prepare("SELECT review_status,COUNT(*) c FROM research_news GROUP BY review_status");$st->execute();$out=array('pending'=>0,'scheduled'=>0,'published'=>0,'rejected'=>0,'duplicate'=>0);foreach($st->fetchAll() as $r)$out[$r['review_status']]=(int)$r['c'];return $out;
    }
}
