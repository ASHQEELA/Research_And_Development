<?php
require_once __DIR__ . '/../Services/ResearcherProfileService.php';

class ResearcherProfileController {
    private $service;
    public function __construct($service=null){$this->service=$service?:new ResearcherProfileService();}
    public function handle($user=null){
        try{
            $method=$_SERVER['REQUEST_METHOD']??'GET';
            if($method==='GET'){
                $slug=trim((string)($_GET['slug']??''));
                if($slug!=='')json_response(array('ok'=>true,'researcher'=>$this->service->publicProfile($slug)));
                if(!$user)json_response(array('error'=>'Authentication required.'),401);
                json_response(array('ok'=>true,'researcher'=>$this->service->myProfile($user)));
            }
            if($method==='POST'){
                if(!$user)json_response(array('error'=>'Authentication required.'),401);
                $d=body_json();$action=(string)($d['action']??'save_profile');
                if($action==='save_profile')json_response(array('ok'=>true,'researcher'=>$this->service->saveProfile($user,$d)));
                if($action==='save_publication')json_response(array('ok'=>true,'researcher'=>$this->service->savePublication($user,$d)));
                if($action==='delete_publication')json_response(array('ok'=>true,'researcher'=>$this->service->deletePublication($user,(string)($d['id']??''))));
                json_response(array('error'=>'Unknown researcher profile action.'),422);
            }
            json_response(array('error'=>'Method not allowed.'),405);
        }catch(InvalidArgumentException $e){json_response(array('error'=>$e->getMessage()),422);}
        catch(OutOfBoundsException $e){json_response(array('error'=>$e->getMessage()),404);}
        catch(Throwable $e){error_log('[RDI Researcher Profile] '.$e->getMessage());json_response(array('error'=>'Researcher profile operation could not be completed.'),500);}
    }
}
