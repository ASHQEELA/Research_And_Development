<?php
require_once __DIR__.'/../app/Services/ResearcherProfileService.php';
class FakeResearcherRepo {
  public $userRow=array('id'=>'u1','rdi_member_id'=>'RDI-RES-2026-0001','name'=>'Test Researcher','role'=>'researcher','department'=>'Research','team'=>'AI','profile_image'=>'avatar.png');
  public $profileRow=null; public $pubs=array();
  public function user($id){return $this->userRow;}
  public function profile($id){return $this->profileRow;}
  public function slugExists($slug,$except=''){return false;}
  public function createProfile($id,$slug){$this->profileRow=array('user_id'=>$id,'biography'=>null,'research_interests'=>'[]','expertise'=>'[]','orcid'=>null,'google_scholar_url'=>null,'github_url'=>null,'linkedin_url'=>null,'public_slug'=>$slug,'is_public'=>0);return $this->profileRow;}
  public function saveProfile($id,$row){$this->profileRow=array_merge($this->profileRow,$row);return $this->profileRow;}
  public function publications($id,$public=false){return array_values(array_filter($this->pubs,function($p)use($public){return !$public||!empty($p['is_public']);}));}
  public function publication($id,$uid){foreach($this->pubs as $p)if($p['id']===$id)return $p;return null;}
  public function insertPublication($row){$this->pubs[]=$row;return $row;}
  public function updatePublication($id,$uid,$row){foreach($this->pubs as &$p)if($p['id']===$id){$p=array_merge($p,$row);return $p;}return null;}
  public function deletePublication($id,$uid){$before=count($this->pubs);$this->pubs=array_values(array_filter($this->pubs,function($p)use($id){return $p['id']!==$id;}));return $before-count($this->pubs);}
  public function publicProfileBySlug($slug){if(!$this->profileRow||empty($this->profileRow['is_public'])||$this->profileRow['public_slug']!==$slug)return null;return array_merge($this->profileRow,$this->userRow,array('user_id'=>'u1','status'=>'Active','deleted_at'=>null));}
}
$repo=new FakeResearcherRepo();$svc=new ResearcherProfileService($repo);$user=$repo->userRow;
$mine=$svc->myProfile($user);if($mine['completeness']['percent']!==11)throw new Exception('Expected initial completeness of 11% from profile picture.');
$validOrcid='0000-0002-1825-0097';
$mine=$svc->saveProfile($user,array('biography'=>'Research biography','researchInterests'=>'AI, SQA','expertise'=>'Automation, ML','orcid'=>$validOrcid,'googleScholarUrl'=>'https://scholar.google.com/citations?user=test','githubUrl'=>'https://github.com/test','linkedinUrl'=>'https://www.linkedin.com/in/test','isPublic'=>true));
if(!$mine['profile']['is_public'])throw new Exception('Public toggle failed.');
$mine=$svc->savePublication($user,array('title'=>'A Test Paper','authors'=>'Test Researcher','publicationType'=>'Journal Article','publicationYear'=>2026,'venue'=>'RDI Journal','doi'=>'10.1234/test.1','url'=>'https://example.com/paper','isPublic'=>true));
if($mine['completeness']['percent']!==100)throw new Exception('Expected 100% completeness after all fields and publication.');
$pub=$svc->publicProfile($mine['profile']['public_slug']);if(count($pub['publications'])!==1)throw new Exception('Public publication missing.');
$thrown=false;try{$svc->saveProfile($user,array('orcid'=>'0000-0000-0000-0000'));}catch(InvalidArgumentException $e){$thrown=true;}if(!$thrown)throw new Exception('Invalid ORCID should be rejected.');
echo "Phase 11 researcher profile service tests passed.\n";
