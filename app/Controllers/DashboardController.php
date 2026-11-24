<?php
require_once __DIR__ . '/../Services/DashboardService.php';

class DashboardController {
    private $service;
    public function __construct($service=null){$this->service=$service?:new DashboardService();}
    public function handle($user){
        if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')json_response(array('error'=>'Method not allowed.'),405);
        try{json_response(array('ok'=>true,'dashboard'=>$this->service->get($user)));}
        catch(DomainException $e){json_response(array('error'=>$e->getMessage()),403);}
        catch(Throwable $e){error_log('[RDI dashboard] '.$e->getMessage());json_response(array('error'=>'Dashboard data could not be loaded.'),500);}
    }
}
