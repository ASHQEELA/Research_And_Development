<?php
require_once __DIR__ . '/../Services/ActivityService.php';
class ActivityController {
    private $service;
    public function __construct($service=null){$this->service=$service?:new ActivityService();}
    public function handle($user){try{if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')json_response(array('error'=>'Method not allowed.'),405);$scope=trim((string)($_GET['scope']??'global'));$id=trim((string)($_GET['id']??''));$filters=array('limit'=>$_GET['limit']??100,'actorId'=>$_GET['actorId']??'','action'=>$_GET['action']??'','entityType'=>$_GET['entityType']??'');json_response(array('ok'=>true,'activity'=>$this->service->timeline($user,$scope,$id,$filters)));}catch(InvalidArgumentException $e){json_response(array('error'=>$e->getMessage()),422);}catch(OutOfBoundsException $e){json_response(array('error'=>$e->getMessage()),404);}catch(DomainException $e){json_response(array('error'=>$e->getMessage()),403);}}
}
