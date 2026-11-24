<?php
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../app/Services/HrService.php';
function ok10($c,$m){if(!$c){fwrite(STDERR,"FAIL: $m\n");exit(1);}echo "PASS: $m\n";}
class FakeTx10 {public $active=false;public function beginTransaction(){$this->active=true;}public function commit(){$this->active=false;}public function rollBack(){$this->active=false;}public function inTransaction(){return $this->active;}}
class FakeHrRepo10 {
 public $employees=array('u1'=>array('id'=>'u1','name'=>'Fahim','email'=>'f@example.com','rdi_member_id'=>'RDI-RES-2026-0001','department'=>'Research','team'=>'AI','role'=>'researcher','position_title'=>'Researcher','employment_type'=>'Full-time','employment_status'=>'Active','joining_date'=>'2026-01-01','account_join_date'=>'2026-01-01','manager_name'=>null,'work_location'=>'Dhaka'));
 public $salary=array();public $attendance=array();public $leaves=array();public $docStatus=array();public $documents=array();public $certs=array();public $tx;
 public function __construct(){$this->tx=new FakeTx10();}
 public function pdo(){return $this->tx;}
 public function user($id){return isset($this->employees[$id])?array('id'=>$id):($id==='a1'?array('id'=>'a1'):null);}
 public function employee($id){return $this->employees[$id]??null;}
 public function employees($q='',$s=''){return array_values($this->employees);}
 public function saveEmployee($id,$d){$this->employees[$id]=array_merge($this->employees[$id],$d);}
 public function salaryRecords($id){return array_values(array_filter($this->salary,function($x)use($id){return $x['user_id']===$id;}));}
 public function salaryById($id){return $this->salary[$id]??null;}
 public function currentSalary($id,$date){foreach($this->salary as $x)if($x['user_id']===$id&&$x['effective_from']<=$date&&(!$x['effective_to']||$x['effective_to']>=$date))return $x;return null;}
 public function addSalary($r){$this->salary[$r['id']]=$r;}
 public function deleteSalary($id){unset($this->salary[$id]);return 1;}
 public function attendance($id,$f,$t){return array_values(array_filter($this->attendance,function($x)use($id){return $x['user_id']===$id;}));}
 public function allAttendance($f,$t,$id=''){return array_values($this->attendance);}
 public function saveAttendance($r){$this->attendance[]=$r;}
 public function leaveRequestsForUser($id){return array_values(array_filter($this->leaves,function($x)use($id){return $x['user_id']===$id;}));}
 public function leaveRequestsAll($s=''){return array_values($this->leaves);}
 public function leaveById($id){return $this->leaves[$id]??null;}
 public function createLeave($r){$r['status']='Requested';$r['name']='Fahim';$this->leaves[$r['id']]=$r;}
 public function decideLeave($id,$status,$note,$reviewer){if(!isset($this->leaves[$id])||$this->leaves[$id]['status']!=='Requested')return 0;$this->leaves[$id]['status']=$status;return 1;}
 public function cancelLeave($id,$uid){if(!isset($this->leaves[$id])||$this->leaves[$id]['user_id']!==$uid||$this->leaves[$id]['status']!=='Requested')return 0;$this->leaves[$id]['status']='Cancelled';return 1;}
 public function documentRequests($uid=null){return array();}
 public function documentRequest($id){if($id!=='h1')return null;return array('id'=>'h1','user_id'=>'u1','name'=>'Fahim','email'=>'f@example.com','rdi_member_id'=>'RDI-RES-2026-0001','department'=>'Research','team'=>'AI','join_date'=>'2026-01-01','document_type'=>'Payslip','request_note'=>'October','pay_period'=>'2026-10','status'=>'Under Review','document_id'=>null,'uploaded_file_id'=>null);}
 public function createDocumentRequest($r){}
 public function setDocumentStatus($id,$status,$note,$approved=false){$this->docStatus[$id]=$status;}
 public function upsertDocument($r){$this->documents[$r['request_id']]=$r;}
 public function setDocumentFile($id,$file){}
 public function signDocumentNda($a,$b,$c,$d){return 1;}
 public function upsertCertificateHistory($r){$this->certs[$r['request_id']]=$r;}
 public function setCertificateFile($a,$b){}
 public function upsertNda($r){}
 public function signNdaRecord($a,$b){}
 public function setNdaFile($a,$b){}
 public function certificateHistory($uid=null){return array();}
 public function ndaRecords($uid=null){return array();}
}
class FakeNotify10 {public $events=array();public function notifyPermissionHolders($p,$t,$title,$m,$l=null,$d=null){$this->events[]=array('holders',$p,$t);return 1;}public function notifyUser($uid,$t,$title,$m,$l=null,$d=null){$this->events[]=array('user',$uid,$t);return 1;}public function hrDecision($uid,$id,$type,$status,$note=''){$this->events[]=array('hr',$uid,$status);return 1;}}
class FakeMail10 {public $events=array();public function hrDecision($uid,$id,$type,$status,$note=''){$this->events[]=array($uid,$status);return 1;}}
class FakeStorage10 {public function assertLink($a,$b,$c,$d){return array('id'=>$a);}public function deleteById($id){return true;}}
$repo=new FakeHrRepo10();$notify=new FakeNotify10();$mail=new FakeMail10();$svc=new HrService($repo,$notify,$mail,new FakeStorage10());
$member=array('id'=>'u1','name'=>'Fahim','role'=>'researcher','permissions'=>array('request_leave','request_hr_documents'));
$admin=array('id'=>'a1','name'=>'Admin','role'=>'admin','permissions'=>array('view_hr_records','manage_hr_records','manage_attendance','manage_leave_requests','manage_hr_requests'));
$super=array('id'=>'a1','name'=>'Super','role'=>'super_admin','permissions'=>array());
$self=$svc->selfOverview($member);ok10($self['employee']['id']==='u1','member can read own HR overview without salary records');
$svc->saveEmployee($admin,array('userId'=>'u1','positionTitle'=>'Senior Researcher','employmentType'=>'Full-time','employmentStatus'=>'Active','joiningDate'=>'2026-01-01','reportingManagerUserId'=>'','workLocation'=>'Dhaka','emergencyContactName'=>'','emergencyContactPhone'=>'','notes'=>''));ok10($repo->employees['u1']['position_title']==='Senior Researcher','HR-permitted admin can update employee record');
try{$svc->salaryRecords($admin,'u1');ok10(false,'ordinary HR admin cannot view salary');}catch(DomainException $e){ok10(true,'salary data requires explicit salary permission');}
$sal=$svc->addSalary($super,array('userId'=>'u1','basicSalary'=>50000,'allowances'=>10000,'deductions'=>5000,'currency'=>'BDT','effectiveFrom'=>'2026-01-01','effectiveTo'=>'','note'=>'Current'));ok10($sal['basic_salary']==50000,'salary-authorized actor can add salary record');
$leaveId=$svc->requestLeave($member,array('leaveType'=>'Annual','startDate'=>'2026-10-21','endDate'=>'2026-10-22','reason'=>'Family'));ok10(isset($repo->leaves[$leaveId]),'member can submit leave request');ok10(count($notify->events)>0&&$notify->events[0][0]==='holders','leave request notifies HR permission holders');
$svc->decideLeave($admin,$leaveId,'Approved','Approved');ok10($repo->leaves[$leaveId]['status']==='Approved','HR admin can approve leave');ok10(count($repo->attendance)===2,'approved two-day leave creates attendance leave records');
try{$svc->decideDocument($admin,'h1','approve','');ok10(false,'admin without salary permission cannot approve payslip');}catch(DomainException $e){ok10(true,'salary document approval requires salary permission');}
$svc->decideDocument($super,'h1','approve','Approved from payroll');ok10($repo->docStatus['h1']==='Approved','salary-authorized actor can approve payslip');ok10(strpos($repo->documents['h1']['content'],'Net Pay: 55,000.00')!==false,'payslip is generated from stored salary data');ok10(isset($repo->certs['h1']),'approved document is added to certificate history');
echo "Phase 10 HR service tests passed.\n";
