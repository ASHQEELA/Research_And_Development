<?php
require_once __DIR__ . '/../../includes/db.php';

class ResearcherProfileRepository {
    private $pdo;
    public function __construct($pdo=null){$this->pdo=$pdo?:db();}
    public function pdo(){return $this->pdo;}

    public function user($userId){
        $st=$this->pdo->prepare("SELECT id,rdi_member_id,name,email,role,department,team,profile_image,profile_file_id,status,deleted_at FROM users WHERE id=? LIMIT 1");
        $st->execute(array($userId));$row=$st->fetch()?:null;
        if($row&&!empty($row['profile_file_id']))$row['profile_image']=rdi_file_url($row['profile_file_id']);
        return $row;
    }
    public function profile($userId){$st=$this->pdo->prepare("SELECT * FROM researcher_profiles WHERE user_id=? LIMIT 1");$st->execute(array($userId));return $st->fetch()?:null;}
    public function slugExists($slug,$exceptUserId=''){$sql="SELECT 1 FROM researcher_profiles WHERE public_slug=?".($exceptUserId!==''?" AND user_id<>?":"")." LIMIT 1";$st=$this->pdo->prepare($sql);$p=array($slug);if($exceptUserId!=='')$p[]=$exceptUserId;$st->execute($p);return (bool)$st->fetchColumn();}
    public function createProfile($userId,$slug){$st=$this->pdo->prepare("INSERT INTO researcher_profiles(user_id,public_slug,is_public) VALUES(?,?,0)");$st->execute(array($userId,$slug));return $this->profile($userId);}
    public function saveProfile($userId,$row){$st=$this->pdo->prepare("UPDATE researcher_profiles SET biography=?,research_interests=?,expertise=?,orcid=?,google_scholar_url=?,github_url=?,linkedin_url=?,is_public=? WHERE user_id=?");$st->execute(array($row['biography'],$row['research_interests'],$row['expertise'],$row['orcid'],$row['google_scholar_url'],$row['github_url'],$row['linkedin_url'],$row['is_public'],$userId));return $this->profile($userId);}

    public function publications($userId,$publicOnly=false){$sql="SELECT * FROM researcher_publications WHERE user_id=?".($publicOnly?" AND is_public=1":"")." ORDER BY publication_year IS NULL,publication_year DESC,created_at DESC";$st=$this->pdo->prepare($sql);$st->execute(array($userId));return $st->fetchAll();}
    public function publication($id,$userId){$st=$this->pdo->prepare("SELECT * FROM researcher_publications WHERE id=? AND user_id=? LIMIT 1");$st->execute(array($id,$userId));return $st->fetch()?:null;}
    public function insertPublication($row){$st=$this->pdo->prepare("INSERT INTO researcher_publications(id,user_id,title,authors,publication_type,venue,publication_year,doi,url,is_public) VALUES(?,?,?,?,?,?,?,?,?,?)");$st->execute(array($row['id'],$row['user_id'],$row['title'],$row['authors'],$row['publication_type'],$row['venue'],$row['publication_year'],$row['doi'],$row['url'],$row['is_public']));return $this->publication($row['id'],$row['user_id']);}
    public function updatePublication($id,$userId,$row){$st=$this->pdo->prepare("UPDATE researcher_publications SET title=?,authors=?,publication_type=?,venue=?,publication_year=?,doi=?,url=?,is_public=? WHERE id=? AND user_id=?");$st->execute(array($row['title'],$row['authors'],$row['publication_type'],$row['venue'],$row['publication_year'],$row['doi'],$row['url'],$row['is_public'],$id,$userId));return $st->rowCount()>=0?$this->publication($id,$userId):null;}
    public function deletePublication($id,$userId){$st=$this->pdo->prepare("DELETE FROM researcher_publications WHERE id=? AND user_id=?");$st->execute(array($id,$userId));return $st->rowCount();}

    public function publicProfileBySlug($slug){
        $st=$this->pdo->prepare("SELECT p.*,u.id,u.rdi_member_id,u.name,u.role,u.department,u.team,u.profile_image,u.profile_file_id,u.status,u.deleted_at FROM researcher_profiles p JOIN users u ON u.id=p.user_id WHERE p.public_slug=? AND p.is_public=1 AND u.status='Active' AND u.deleted_at IS NULL LIMIT 1");
        $st->execute(array($slug));$row=$st->fetch()?:null;
        if($row&&!empty($row['profile_file_id']))$row['profile_image']=rdi_file_url($row['profile_file_id']);
        return $row;
    }
}
