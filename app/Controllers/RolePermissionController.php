<?php
require_once __DIR__ . '/../Services/RolePermissionService.php';
class RolePermissionController {
    private $service;
    public function __construct($service=null){$this->service=$service?:new RolePermissionService();}
    public function handle(){
        $actor=require_user();$method=$_SERVER['REQUEST_METHOD']??'GET';
        try{
            if($method==='GET'){json_response(array_merge(array('ok'=>true),$this->service->matrix($actor)));}
            if($method==='POST'){$d=body_json();$this->service->updateRole($actor,$d['role']??'',isset($d['permissions'])&&is_array($d['permissions'])?$d['permissions']:array());json_response(array('ok'=>true));}
            json_response(array('error'=>'Method not allowed'),405);
        }catch(InvalidArgumentException $e){json_response(array('error'=>$e->getMessage()),422);}catch(DomainException $e){json_response(array('error'=>$e->getMessage()),403);}
    }
}
