<?php
require_once __DIR__ . '/../Database/UploadedFileRepository.php';

class FileStorageService {
    private $repo; private $config;
    private $imageMimes=array('image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif');
    private $documentMimes=array(
        'application/pdf'=>'pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'=>'xlsx',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation'=>'pptx',
        'application/msword'=>'doc',
        'application/vnd.ms-excel'=>'xls',
        'application/vnd.ms-powerpoint'=>'ppt',
        'text/plain'=>'txt','text/csv'=>'csv','application/zip'=>'zip',
        'image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'
    );
    private $videoMimes=array('video/mp4'=>'mp4','video/webm'=>'webm');
    public function __construct($repo=null,$config=null){$this->repo=$repo;$this->config=$config?:require __DIR__.'/../../config/storage.php';}
    private function repo(){if(!$this->repo)$this->repo=new UploadedFileRepository();return $this->repo;}
    public function find($id){return $this->repo()->find($id);}
    public function fileUrl($id,$download=false){return 'api/v1/files.php?id='.rawurlencode($id).($download?'&download=1':'');}
    public function publicMeta($row){return array('id'=>$row['id'],'name'=>$row['original_name'],'mimeType'=>$row['mime_type'],'size'=>(int)$row['size_bytes'],'purpose'=>$row['purpose'],'relatedType'=>$row['related_type'],'relatedId'=>$row['related_id'],'url'=>$this->fileUrl($row['id'],false),'downloadUrl'=>$this->fileUrl($row['id'],true));}

    public function storeUploaded($user,$file,$purpose,$relatedType,$relatedId){
        if(!is_array($file)||!isset($file['error']))throw new InvalidArgumentException('No upload was received.');
        if((int)$file['error']!==UPLOAD_ERR_OK)throw new InvalidArgumentException($this->uploadError((int)$file['error']));
        $tmp=$file['tmp_name']??'';$size=(int)($file['size']??0);$name=$this->cleanName($file['name']??'upload');
        if($tmp===''||!is_file($tmp))throw new InvalidArgumentException('Uploaded temporary file is missing.');
        return $this->storePath($user,$tmp,$name,$size,$purpose,$relatedType,$relatedId,true);
    }

    public function storePath($user,$sourcePath,$originalName,$size,$purpose,$relatedType,$relatedId,$uploaded=false){
        $rule=$this->rule($purpose);if($rule['related_type']!==$relatedType)throw new InvalidArgumentException('Invalid upload target for this file type.');
        if($size<=0)$size=(int)@filesize($sourcePath);if($size<=0)throw new InvalidArgumentException('The uploaded file is empty.');
        if($size>$rule['max'])throw new InvalidArgumentException('File is too large. Maximum allowed size is '.round($rule['max']/1048576).' MB.');
        if(!class_exists('finfo'))throw new RuntimeException('PHP fileinfo extension is required for secure uploads.');
        $fi=new finfo(FILEINFO_MIME_TYPE);$mime=(string)$fi->file($sourcePath);$allowed=$rule['mimes'];
        if(!isset($allowed[$mime]))throw new InvalidArgumentException('File type not allowed. Server detected MIME type: '.$mime);
        $ext=$allowed[$mime];$id='uf-'.bin2hex(random_bytes(12));$sub=date('Y/m');$stored=$sub.'/'.bin2hex(random_bytes(24)).'.'.$ext;$base=$this->basePath();$dir=$base.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$sub);
        if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))throw new RuntimeException('Could not create protected upload directory.');
        $dest=$base.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$stored);
        $ok=$uploaded&&function_exists('is_uploaded_file')&&is_uploaded_file($sourcePath)?move_uploaded_file($sourcePath,$dest):copy($sourcePath,$dest);
        if(!$ok)throw new RuntimeException('Could not move uploaded file into protected storage.');
        @chmod($dest,0600);
        $hash=@hash_file('sha256',$dest)?:null;
        try{$row=$this->repo()->create(array('id'=>$id,'original_name'=>$this->cleanName($originalName),'stored_name'=>$stored,'mime_type'=>$mime,'size_bytes'=>$size,'owner_user_id'=>$user['id']??null,'related_type'=>$relatedType,'related_id'=>$relatedId,'purpose'=>$purpose,'is_public'=>$rule['public'],'sha256'=>$hash));}
        catch(Throwable $e){@unlink($dest);throw $e;}
        return $row;
    }

    public function assertLink($id,$purpose,$relatedType,$relatedId){$f=$this->repo()->find($id);if(!$f||$f['purpose']!==$purpose||$f['related_type']!==$relatedType||$f['related_id']!==$relatedId)throw new InvalidArgumentException('Uploaded file does not belong to this item.');return $f;}
    public function deleteById($id){if(!$id)return false;$f=$this->repo()->find($id);if(!$f)return false;$path=$this->absolutePath($f);if(is_file($path))@unlink($path);$this->repo()->markDeleted($id);return true;}
    public function absolutePath($file){$base=$this->basePath();$candidate=$base.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$file['stored_name']);$baseReal=realpath($base);$fileReal=realpath($candidate);if($baseReal===false||$fileReal===false||strpos($fileReal,$baseReal.DIRECTORY_SEPARATOR)!==0)throw new RuntimeException('Stored file is unavailable.');return $fileReal;}
    public function basePath(){
        $path=rtrim((string)$this->config['path'],'/\\');if($path==='')throw new RuntimeException('RDI_STORAGE_PATH is not configured.');
        if(!is_dir($path)&&!mkdir($path,0700,true)&&!is_dir($path))throw new RuntimeException('Protected storage directory cannot be created: '.$path);
        return $path;
    }

    private function rule($purpose){
        $image=array('related_type'=>'','mimes'=>$this->imageMimes,'max'=>$this->config['image_max_bytes'],'public'=>false);
        switch($purpose){
            case 'profile_picture':$image['related_type']='user';return $image;
            case 'gallery_image':$image['related_type']='gallery';$image['public']=true;return $image;
            case 'blog_thumbnail':$image['related_type']='blog';$image['public']=true;return $image;
            case 'home_media_image':$image['related_type']='home_section';$image['public']=true;return $image;
            case 'home_media_video':return array('related_type'=>'home_section','mimes'=>$this->videoMimes,'max'=>$this->config['video_max_bytes'],'public'=>true);
            case 'project_paper':return array('related_type'=>'project','mimes'=>array('application/pdf'=>'pdf'),'max'=>$this->config['document_max_bytes'],'public'=>false);
            case 'project_file':return array('related_type'=>'project','mimes'=>$this->documentMimes,'max'=>$this->config['document_max_bytes'],'public'=>false);
            case 'task_attachment':return array('related_type'=>'task','mimes'=>$this->documentMimes,'max'=>$this->config['document_max_bytes'],'public'=>false);
            case 'hr_document':return array('related_type'=>'hr_request','mimes'=>array('application/pdf'=>'pdf','application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx'),'max'=>$this->config['document_max_bytes'],'public'=>false);
        }
        throw new InvalidArgumentException('Unknown upload purpose.');
    }
    private function cleanName($name){$name=basename(str_replace('\\','/',(string)$name));$name=preg_replace('/[^\pL\pN._()\- ]+/u','_',$name);$name=trim($name," .\t\n\r\0\x0B");return $name!==''?substr($name,0,255):'upload';}
    private function uploadError($code){$map=array(UPLOAD_ERR_INI_SIZE=>'File exceeds the server upload limit.',UPLOAD_ERR_FORM_SIZE=>'File exceeds the form upload limit.',UPLOAD_ERR_PARTIAL=>'File upload was incomplete.',UPLOAD_ERR_NO_FILE=>'Please choose a file.',UPLOAD_ERR_NO_TMP_DIR=>'Server temporary upload directory is missing.',UPLOAD_ERR_CANT_WRITE=>'Server could not write the uploaded file.',UPLOAD_ERR_EXTENSION=>'A PHP extension stopped the upload.');return $map[$code]??'File upload failed.';}
}
