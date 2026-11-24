<?php
require_once __DIR__ . '/../Services/SearchService.php';
class SearchController {
    private $service;
    public function __construct($service=null){$this->service=$service?:new SearchService();}
    public function handle($user){try{if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')json_response(array('error'=>'Method not allowed.'),405);$q=$_GET['q']??'';$limit=$_GET['limit']??8;json_response(array('ok'=>true,'search'=>$this->service->search($user,$q,$limit)));}catch(InvalidArgumentException $e){json_response(array('error'=>$e->getMessage()),422);}}
}
