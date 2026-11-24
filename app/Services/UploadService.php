<?php
require_once __DIR__ . '/FileStorageService.php';
require_once __DIR__ . '/FilePolicyService.php';

class UploadService {
    private $storage; private $policy;
    public function __construct($storage=null,$policy=null){$this->storage=$storage?:new FileStorageService();$this->policy=$policy?:new FilePolicyService();}
    public function upload($user,$purpose,$relatedType,$relatedId,$file){
        $purpose=trim((string)$purpose);$relatedType=trim((string)$relatedType);$relatedId=trim((string)$relatedId);
        if($purpose===''||$relatedType===''||$relatedId==='')throw new InvalidArgumentException('purpose, relatedType and relatedId are required.');
        if(!$this->policy->canUpload($user,$purpose,$relatedType,$relatedId))throw new DomainException('You do not have permission to upload this file.');
        $row=$this->storage->storeUploaded($user,$file,$purpose,$relatedType,$relatedId);
        audit_log('file_uploaded','uploaded_file',$row['id'],$purpose.' · '.$row['original_name'],$user);
        return $this->storage->publicMeta($row);
    }
}
