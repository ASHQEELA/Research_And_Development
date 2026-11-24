<?php
require_once __DIR__ . '/../Services/UploadService.php';

class UploadController {
    private $service;
    public function __construct($service=null){$this->service=$service?:new UploadService();}
    public function handle($user){
        if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST')json_response(array('error'=>'Method not allowed.'),405);
        try{
            if(empty($_FILES['file']))throw new InvalidArgumentException('A file is required.');
            $meta=$this->service->upload($user,$_POST['purpose']??'',$_POST['relatedType']??'',$_POST['relatedId']??'',$_FILES['file']);
            json_response(array('ok'=>true,'file'=>$meta),201);
        }catch(InvalidArgumentException $e){json_response(array('error'=>$e->getMessage()),422);}
         catch(DomainException $e){json_response(array('error'=>$e->getMessage()),403);}
    }
}
