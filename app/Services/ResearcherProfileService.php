<?php
require_once __DIR__ . '/../Database/ResearcherProfileRepository.php';

class ResearcherProfileService {
    private $repo;
    public function __construct($repo=null){$this->repo=$repo?:new ResearcherProfileRepository();}

    private function id($prefix){return $prefix.'-'.bin2hex(random_bytes(10));}
    private function textLength($value){return function_exists('mb_strlen')?mb_strlen((string)$value,'UTF-8'):strlen((string)$value);}
    private function slugify($value){$v=strtolower(trim((string)$value));$v=preg_replace('/[^a-z0-9]+/','-',$v);$v=trim($v,'-');return $v!==''?$v:'researcher';}
    private function uniqueSlug($user){$base=$this->slugify($user['name']??'researcher');$suffix=$this->slugify(($user['rdi_member_id']??'')?:substr((string)$user['id'],-8));$slug=substr($base.'-'.$suffix,0,180);$candidate=$slug;$n=2;while($this->repo->slugExists($candidate,(string)$user['id'])){$candidate=substr($slug,0,170).'-'.$n;$n++;}return $candidate;}
    private function ensureProfile($user){$p=$this->repo->profile($user['id']);if(!$p)$p=$this->repo->createProfile($user['id'],$this->uniqueSlug($user));return $p;}
    private function decodeTags($raw){if(is_array($raw))$items=$raw;else{$decoded=json_decode((string)$raw,true);$items=is_array($decoded)?$decoded:array();}$out=array();foreach($items as $item){$v=trim((string)$item);if($v!==''&&!in_array($v,$out,true))$out[]=$v;}return $out;}
    private function normalizeTags($value,$label){$items=is_array($value)?$value:preg_split('/[,\n]+/',(string)$value);$out=array();foreach($items as $item){$v=preg_replace('/\s+/',' ',trim((string)$item));if($v==='')continue;if($this->textLength($v)>80)throw new InvalidArgumentException($label.' entries must be 80 characters or fewer.');if(!in_array($v,$out,true))$out[]=$v;if(count($out)>20)throw new InvalidArgumentException($label.' supports up to 20 entries.');}return $out;}
    private function cleanUrl($value,$label,$hostPattern=null){$v=trim((string)$value);if($v==='')return null;if(!preg_match('#^https?://#i',$v))$v='https://'.$v;if(!filter_var($v,FILTER_VALIDATE_URL))throw new InvalidArgumentException($label.' must be a valid URL.');$host=strtolower((string)parse_url($v,PHP_URL_HOST));if($hostPattern&&!preg_match($hostPattern,$host))throw new InvalidArgumentException($label.' must use the expected website domain.');return substr($v,0,600);}
    private function normalizeOrcid($value){$v=strtoupper(trim((string)$value));if($v==='')return null;$v=preg_replace('#^https?://orcid\.org/#i','',$v);if(!preg_match('/^\d{4}-\d{4}-\d{4}-[\dX]{4}$/',$v))throw new InvalidArgumentException('ORCID must use the format 0000-0000-0000-000X.');$digits=str_replace('-','',$v);$total=0;for($i=0;$i<15;$i++)$total=($total+(int)$digits[$i])*2;$remainder=$total%11;$result=(12-$remainder)%11;$check=$result===10?'X':(string)$result;if($digits[15]!==$check)throw new InvalidArgumentException('ORCID checksum is invalid.');return $v;}
    private function normalizeDoi($value){$v=trim((string)$value);if($v==='')return null;$v=preg_replace('#^https?://(dx\.)?doi\.org/#i','',$v);if(strlen($v)>255||!preg_match('/^10\.\d{4,9}\/\S+$/i',$v))throw new InvalidArgumentException('DOI must look like 10.xxxx/xxxxx.');return $v;}
    private function boolValue($value){return in_array($value,array(true,1,'1','true','on','yes'),true)?1:0;}

    public function completeness($user,$profile,$publications){
        $checks=array(
          'Profile picture'=>!empty($user['profile_image']),
          'Biography'=>trim((string)($profile['biography']??''))!=='',
          'Research interests'=>count($this->decodeTags($profile['research_interests']??''))>0,
          'Expertise'=>count($this->decodeTags($profile['expertise']??''))>0,
          'ORCID'=>!empty($profile['orcid']),
          'Google Scholar'=>!empty($profile['google_scholar_url']),
          'GitHub'=>!empty($profile['github_url']),
          'LinkedIn'=>!empty($profile['linkedin_url']),
          'Publication'=>count($publications)>0
        );
        $done=count(array_filter($checks));$total=count($checks);$missing=array();foreach($checks as $label=>$ok)if(!$ok)$missing[]=$label;
        return array('percent'=>(int)round(($done/$total)*100),'completed'=>$done,'total'=>$total,'missing'=>$missing);
    }
    private function outputProfile($user,$profile,$publications){
        $safeProfile=array(
          'biography'=>$profile['biography']??null,
          'research_interests'=>$this->decodeTags($profile['research_interests']??''),
          'expertise'=>$this->decodeTags($profile['expertise']??''),
          'orcid'=>$profile['orcid']??null,
          'google_scholar_url'=>$profile['google_scholar_url']??null,
          'github_url'=>$profile['github_url']??null,
          'linkedin_url'=>$profile['linkedin_url']??null,
          'public_slug'=>$profile['public_slug']??null,
          'is_public'=>(bool)($profile['is_public']??false),
          'updated_at'=>$profile['updated_at']??null
        );
        return array('user'=>array('id'=>$user['id'],'rdi_member_id'=>$user['rdi_member_id']??null,'name'=>$user['name'],'role'=>$user['role'],'department'=>$user['department']??null,'team'=>$user['team']??null,'profile_image'=>$user['profile_image']??null),'profile'=>$safeProfile,'publications'=>$publications,'completeness'=>$this->completeness($user,$profile,$publications));
    }
    public function myProfile($user){$fresh=$this->repo->user($user['id'])?:$user;$profile=$this->ensureProfile($fresh);$pubs=$this->repo->publications($user['id']);return $this->outputProfile($fresh,$profile,$pubs);}
    public function saveProfile($user,$data){
        $fresh=$this->repo->user($user['id'])?:$user;$profile=$this->ensureProfile($fresh);
        $bio=trim((string)($data['biography']??''));if($this->textLength($bio)>5000)throw new InvalidArgumentException('Biography must be 5000 characters or fewer.');
        $interests=$this->normalizeTags($data['researchInterests']??array(),'Research interests');$expertise=$this->normalizeTags($data['expertise']??array(),'Expertise');
        $row=array(
          'biography'=>$bio?:null,
          'research_interests'=>json_encode($interests,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),
          'expertise'=>json_encode($expertise,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),
          'orcid'=>$this->normalizeOrcid($data['orcid']??''),
          'google_scholar_url'=>$this->cleanUrl($data['googleScholarUrl']??'','Google Scholar','#(^|\.)scholar\.google\.[a-z.]+$#i'),
          'github_url'=>$this->cleanUrl($data['githubUrl']??'','GitHub','#(^|\.)github\.com$#i'),
          'linkedin_url'=>$this->cleanUrl($data['linkedinUrl']??'','LinkedIn','#(^|\.)linkedin\.com$#i'),
          'is_public'=>$this->boolValue($data['isPublic']??false)
        );
        $this->repo->saveProfile($user['id'],$row);audit_log('researcher_profile_updated','researcher_profile',$user['id'],$row['is_public']?'Public profile enabled':'Researcher profile updated',$user);return $this->myProfile($user);
    }
    private function publicationRow($data){
        $title=preg_replace('/\s+/',' ',trim((string)($data['title']??'')));if($title==='')throw new InvalidArgumentException('Publication title is required.');if($this->textLength($title)>500)throw new InvalidArgumentException('Publication title is too long.');
        $authors=trim((string)($data['authors']??''));$type=trim((string)($data['publicationType']??''));$venue=trim((string)($data['venue']??''));
        if($this->textLength($authors)>2000)throw new InvalidArgumentException('Authors field is too long.');if($this->textLength($type)>80)throw new InvalidArgumentException('Publication type is too long.');if($this->textLength($venue)>300)throw new InvalidArgumentException('Venue is too long.');
        $year=$data['publicationYear']??null;if($year!==null&&$year!==''){$year=(int)$year;$max=(int)date('Y')+2;if($year<1900||$year>$max)throw new InvalidArgumentException('Publication year must be between 1900 and '.$max.'.');}else $year=null;
        return array('title'=>$title,'authors'=>$authors?:null,'publication_type'=>$type?:null,'venue'=>$venue?:null,'publication_year'=>$year,'doi'=>$this->normalizeDoi($data['doi']??''),'url'=>$this->cleanUrl($data['url']??'','Publication URL'),'is_public'=>$this->boolValue(array_key_exists('isPublic',$data)?$data['isPublic']:true));
    }
    public function savePublication($user,$data){$row=$this->publicationRow($data);$id=trim((string)($data['id']??''));try{if($id!==''){if(!$this->repo->publication($id,$user['id']))throw new InvalidArgumentException('Publication not found.');$pub=$this->repo->updatePublication($id,$user['id'],$row);$action='researcher_publication_updated';}else{$row['id']=$this->id('pub');$row['user_id']=$user['id'];$pub=$this->repo->insertPublication($row);$action='researcher_publication_created';}}catch(PDOException $e){if(strpos($e->getMessage(),'uq_researcher_publications_doi')!==false)throw new InvalidArgumentException('This DOI is already in your publication list.');throw $e;}audit_log($action,'researcher_publication',$pub['id'],$pub['title'],$user);return $this->myProfile($user);}
    public function deletePublication($user,$id){if($id===''||!$this->repo->publication($id,$user['id']))throw new InvalidArgumentException('Publication not found.');$this->repo->deletePublication($id,$user['id']);audit_log('researcher_publication_deleted','researcher_publication',$id,null,$user);return $this->myProfile($user);}
    public function publicProfile($slug){
        $slug=strtolower(trim((string)$slug));if(!preg_match('/^[a-z0-9][a-z0-9-]{1,188}[a-z0-9]$/',$slug))throw new OutOfBoundsException('Researcher profile not found.');
        $row=$this->repo->publicProfileBySlug($slug);if(!$row)throw new OutOfBoundsException('Researcher profile not found.');
        $pubs=$this->repo->publications($row['user_id'],true);$publicPubs=array();foreach($pubs as $p)$publicPubs[]=array('title'=>$p['title'],'authors'=>$p['authors'],'publication_type'=>$p['publication_type'],'venue'=>$p['venue'],'publication_year'=>$p['publication_year'],'doi'=>$p['doi'],'url'=>$p['url']);
        $profile=$row;$user=array('id'=>$row['user_id'],'rdi_member_id'=>$row['rdi_member_id'],'name'=>$row['name'],'role'=>$row['role'],'department'=>$row['department'],'team'=>$row['team'],'profile_image'=>$row['profile_image']);$out=$this->outputProfile($user,$profile,$publicPubs);unset($out['user']['id'],$out['completeness']);return $out;
    }
}
