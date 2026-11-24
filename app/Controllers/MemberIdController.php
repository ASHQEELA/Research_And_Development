<?php
require_once __DIR__ . '/../Services/MemberIdService.php';
class MemberIdController {
    private $service;
    public function __construct($service=null){$this->service=$service?:new MemberIdService();}
    public function handle(){ $actor=require_user();$method=$_SERVER['REQUEST_METHOD']??'GET';try{if($method==='GET')json_response(array('ok'=>true,'items'=>$this->service->listItems($actor)));if($method==='POST'){$d=body_json();$action=$d['action']??'create';if($action==='create'){$id=$this->service->create($actor,$d);json_response(array('ok'=>true,'memberId'=>$id),201);}$this->service->status($actor,$d['memberId']??'',$action);json_response(array('ok'=>true));}json_response(array('error'=>'Method not allowed'),405);}catch(InvalidArgumentException $e){json_response(array('error'=>$e->getMessage()),422);}catch(DomainException $e){json_response(array('error'=>$e->getMessage()),403);}catch(PDOException $e){json_response(array('error'=>'Member ID or an unused invitation for this email already exists.'),409);} }
}
