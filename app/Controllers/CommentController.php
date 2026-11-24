<?php
require_once __DIR__ . '/../Services/CommentService.php';
class CommentController {
    private $service;
    public function __construct($service=null){$this->service=$service?:new CommentService();}
    public function handle($user){try{$method=$_SERVER['REQUEST_METHOD']??'GET';if($method==='GET'){$type=trim((string)($_GET['entityType']??''));$id=trim((string)($_GET['entityId']??''));if($id==='')json_response(array('error'=>'entityId is required.'),422);json_response(array('ok'=>true,'comments'=>$this->service->listComments($user,$type,$id)));}if($method==='POST'){$d=body_json();$id=$this->service->add($user,trim((string)($d['entityType']??'')),trim((string)($d['entityId']??'')),$d['message']??'',isset($d['parentId'])?$d['parentId']:null);json_response(array('ok'=>true,'id'=>$id),201);}json_response(array('error'=>'Method not allowed.'),405);}catch(InvalidArgumentException $e){json_response(array('error'=>$e->getMessage()),422);}catch(OutOfBoundsException $e){json_response(array('error'=>$e->getMessage()),404);}catch(DomainException $e){json_response(array('error'=>$e->getMessage()),403);}}
}
