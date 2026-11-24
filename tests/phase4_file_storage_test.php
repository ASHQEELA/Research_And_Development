<?php
require_once __DIR__ . '/../app/Services/FileStorageService.php';
class FakeUploadedRepoP4 {
  public $rows=array(); public $deleted=array();
  public function create($d){$d['created_at']='2026-10-08 00:00:00';$d['deleted_at']=null;$this->rows[$d['id']]=$d;return $d;}
  public function find($id){return isset($this->rows[$id])&&!in_array($id,$this->deleted,true)?$this->rows[$id]:null;}
  public function markDeleted($id){$this->deleted[]=$id;return 1;}
}
function p4ok($c,$m){if(!$c){fwrite(STDERR,"FAIL: $m\n");exit(1);}echo "PASS: $m\n";}
$dir=sys_get_temp_dir().DIRECTORY_SEPARATOR.'rdi-p4-'.bin2hex(random_bytes(5));
$repo=new FakeUploadedRepoP4();
$cfg=array('path'=>$dir,'image_max_bytes'=>2*1024*1024,'document_max_bytes'=>3*1024*1024,'video_max_bytes'=>4*1024*1024);
$svc=new FileStorageService($repo,$cfg);$user=array('id'=>'u1');
$png=$dir.'-source.png';file_put_contents($png,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
$row=$svc->storePath($user,$png,'avatar.png',filesize($png),'gallery_image','gallery','g1',false);
p4ok($row['mime_type']==='image/png','real server MIME is detected');
p4ok($row['stored_name']!=='avatar.png'&&strpos($row['stored_name'],'avatar')===false,'stored filename is randomized');
p4ok((int)$row['is_public']===1,'gallery image is explicitly public');
p4ok(is_file($svc->absolutePath($row)),'uploaded bytes are stored in protected directory');
p4ok($svc->assertLink($row['id'],'gallery_image','gallery','g1')['id']===$row['id'],'file link is scoped to purpose and related item');
$bad=false;try{$svc->assertLink($row['id'],'gallery_image','gallery','other');}catch(InvalidArgumentException $e){$bad=true;}p4ok($bad,'cross-item file linking is rejected');
$txt=$dir.'-bad.txt';file_put_contents($txt,'not an image');$bad=false;try{$svc->storePath($user,$txt,'bad.png',filesize($txt),'gallery_image','gallery','g2',false);}catch(InvalidArgumentException $e){$bad=true;}p4ok($bad,'extension spoofing is rejected by real MIME check');
$pdf=$dir.'-paper.pdf';file_put_contents($pdf,"%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n");
$paper=$svc->storePath($user,$pdf,'paper.pdf',filesize($pdf),'project_paper','project','p1',false);p4ok($paper['mime_type']==='application/pdf','project paper accepts a real PDF');p4ok((int)$paper['is_public']===0,'project paper remains private');
$path=$svc->absolutePath($paper);$svc->deleteById($paper['id']);p4ok(!is_file($path)&&in_array($paper['id'],$repo->deleted,true),'delete removes bytes and soft-deletes metadata');
@unlink($png);@unlink($txt);@unlink($pdf);
function rrmdir4($d){if(!is_dir($d))return;foreach(scandir($d) as $x){if($x==='.'||$x==='..')continue;$p=$d.DIRECTORY_SEPARATOR.$x;if(is_dir($p))rrmdir4($p);else @unlink($p);}@rmdir($d);}rrmdir4($dir);
echo "Phase 4 FileStorageService tests passed.\n";
