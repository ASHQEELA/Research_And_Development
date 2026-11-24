<?php
require_once __DIR__ . '/../Services/ResearchNewsService.php';
require_once __DIR__ . '/../../includes/research_news.php';

class ResearchNewsController {
    private $service;
    public function __construct($service=null){$this->service=$service?:new ResearchNewsService();}
    public function handle($actor){
        try{
            if(!$actor)json_response(array('error'=>'Authentication required.'),401);
            $method=$_SERVER['REQUEST_METHOD']??'GET';
            if($method==='GET'){
                if(isset($_GET['diagnostics'])){if(!hasPermission($actor,'manage_research_news'))throw new DomainException('Permission denied: manage_research_news');json_response(array('ok'=>true,'diagnostics'=>rdi_research_news_diagnostics(true)));}
                $filters=array('status'=>$_GET['status']??'','source'=>$_GET['source']??'','topic'=>$_GET['topic']??'','q'=>$_GET['q']??'');$q=$this->service->queue($actor,$filters);json_response(array('ok'=>true,'items'=>$q['items'],'stats'=>$q['stats']));
            }
            if($method==='POST'){
                $d=body_json();$action=strtolower(trim((string)($d['action']??'')));
                if($action==='run'){if(!hasPermission($actor,'manage_research_news'))throw new DomainException('Permission denied: manage_research_news');json_response(run_research_news_automation(true));}
                if($action==='review')json_response(array('ok'=>true,'item'=>$this->service->review($actor,(string)($d['id']??''),(string)($d['decision']??''),$d)));
                if($action==='edit')json_response(array('ok'=>true,'item'=>$this->service->edit($actor,(string)($d['id']??''),$d)));
                if($action==='delete'){$this->service->delete($actor,(string)($d['id']??''));json_response(array('ok'=>true));}
                if($action==='publish_due')json_response(array('ok'=>true,'published'=>$this->service->publishDue()));
                json_response(array('error'=>'Unknown research-news action.'),422);
            }
            json_response(array('error'=>'Method not allowed.'),405);
        }catch(InvalidArgumentException $e){json_response(array('error'=>$e->getMessage()),422);}catch(OutOfBoundsException $e){json_response(array('error'=>$e->getMessage()),404);}catch(DomainException $e){json_response(array('error'=>$e->getMessage()),403);}catch(Throwable $e){
            $message=$e->getMessage();error_log('[RDI Phase 12 Research News] '.$message);
            $friendly='Research news operation could not be completed.';
            if(stripos($message,'Unknown column')!==false||stripos($message,'doesn\'t exist')!==false){$friendly='Phase 12 database upgrade is incomplete. Run database/migrate.php, then refresh.';}
            elseif(stripos($message,'Illegal mix of collations')!==false||strpos($message,'1267')!==false){$friendly='Research News database collation needs the Phase 12 queue repair migration. Run database/migrate.php, then refresh.';}
            json_response(array('error'=>$friendly),500);
        }
    }
}
