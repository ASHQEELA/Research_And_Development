<?php
require_once __DIR__ . '/../Services/HrService.php';

class HrController {
    private $service;
    public function __construct($service=null){$this->service=$service?:new HrService();}
    public function handle($user){
        try{
            $method=$_SERVER['REQUEST_METHOD']??'GET';
            if($method==='GET')return $this->get($user);
            if($method==='POST')return $this->post($user,body_json());
            json_response(array('error'=>'Method not allowed.'),405);
        }catch(InvalidArgumentException $e){json_response(array('error'=>$e->getMessage()),422);}
        catch(DomainException $e){json_response(array('error'=>$e->getMessage()),403);}
        catch(Throwable $e){error_log('[RDI HR] '.$e->getMessage());json_response(array('error'=>'HR operation could not be completed.'),500);}
    }
    private function get($user){
        $resource=(string)($_GET['resource']??'self');
        if($resource==='self')json_response(array('ok'=>true,'hr'=>$this->service->selfOverview($user)));
        if($resource==='employees')json_response(array('ok'=>true,'employees'=>$this->service->employees($user,(string)($_GET['q']??''),(string)($_GET['status']??''))));
        if($resource==='salary')json_response(array('ok'=>true,'salary'=>$this->service->salaryRecords($user,(string)($_GET['userId']??''))));
        if($resource==='attendance'){$uid=(string)($_GET['userId']??$user['id']);json_response(array('ok'=>true,'attendance'=>$this->service->attendance($user,$uid,(string)($_GET['from']??''),(string)($_GET['to']??''))));}
        if($resource==='leaves')json_response(array('ok'=>true,'leaves'=>$this->service->leaveRequests($user,($_GET['all']??'')==='1',(string)($_GET['status']??''))));
        if($resource==='documents')json_response(array('ok'=>true,'requests'=>$this->service->documentRequests($user,($_GET['all']??'')==='1')));
        if($resource==='certificates')json_response(array('ok'=>true,'certificates'=>$this->service->certificateHistory($user,($_GET['all']??'')==='1')));
        if($resource==='ndas')json_response(array('ok'=>true,'ndas'=>$this->service->ndaRecords($user,($_GET['all']??'')==='1')));
        json_response(array('error'=>'Unknown HR resource.'),404);
    }
    private function post($user,$d){
        $action=(string)($d['action']??'');
        if($action==='save_employee')json_response(array('ok'=>true,'employee'=>$this->service->saveEmployee($user,$d)));
        if($action==='add_salary')json_response(array('ok'=>true,'salary'=>$this->service->addSalary($user,$d)),201);
        if($action==='delete_salary'){ $this->service->deleteSalary($user,(string)($d['id']??'')); json_response(array('ok'=>true)); }
        if($action==='save_attendance'){ $this->service->saveAttendance($user,$d); json_response(array('ok'=>true)); }
        if($action==='request_leave')json_response(array('ok'=>true,'id'=>$this->service->requestLeave($user,$d)),201);
        if($action==='decide_leave'){ $this->service->decideLeave($user,(string)($d['id']??''),(string)($d['decision']??''),(string)($d['adminNote']??'')); json_response(array('ok'=>true)); }
        if($action==='cancel_leave'){ $this->service->cancelLeave($user,(string)($d['id']??'')); json_response(array('ok'=>true)); }
        if($action==='request_document')json_response(array('ok'=>true,'id'=>$this->service->requestDocument($user,$d)),201);
        if($action==='document_action'){ $this->service->decideDocument($user,(string)($d['id']??''),(string)($d['decision']??''),(string)($d['adminNote']??'')); json_response(array('ok'=>true)); }
        if($action==='document_upload'){ $this->service->uploadDocument($user,(string)($d['id']??''),(string)($d['uploadId']??'')); json_response(array('ok'=>true)); }
        if($action==='sign_nda'){ $this->service->signNda($user,(string)($d['id']??''),(string)($d['signatureName']??'')); json_response(array('ok'=>true)); }
        json_response(array('error'=>'Unknown HR action.'),422);
    }
}
