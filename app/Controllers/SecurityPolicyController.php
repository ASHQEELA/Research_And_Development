<?php
require_once __DIR__ . '/../Services/SecurityPolicyService.php';
class SecurityPolicyController {
    private $service;
    public function __construct($service=null){$this->service=$service?:new SecurityPolicyService();}
    public function handle(){ $actor=require_user();$method=$_SERVER['REQUEST_METHOD']??'GET';try{if($method==='GET')json_response(array('ok'=>true,'policy'=>$this->service->get($actor)));if($method==='POST'){$d=body_json();json_response(array('ok'=>true,'policy'=>$this->service->update($actor,$d)));}json_response(array('error'=>'Method not allowed'),405);}catch(InvalidArgumentException $e){json_response(array('error'=>$e->getMessage()),422);}catch(DomainException $e){json_response(array('error'=>$e->getMessage()),403);} }
}
