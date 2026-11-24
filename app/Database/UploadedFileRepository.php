<?php
require_once __DIR__ . '/../../includes/db.php';

class UploadedFileRepository {
    private $pdo;
    public function __construct($pdo=null){$this->pdo=$pdo?:db();}
    public function create($d){
        $st=$this->pdo->prepare("INSERT INTO uploaded_files(id,original_name,stored_name,mime_type,size_bytes,owner_user_id,related_type,related_id,purpose,is_public,sha256) VALUES(?,?,?,?,?,?,?,?,?,?,?)");
        $st->execute(array($d['id'],$d['original_name'],$d['stored_name'],$d['mime_type'],$d['size_bytes'],$d['owner_user_id'],$d['related_type'],$d['related_id'],$d['purpose'],$d['is_public']?1:0,$d['sha256']));
        return $this->find($d['id']);
    }
    public function find($id){$st=$this->pdo->prepare("SELECT * FROM uploaded_files WHERE id=? AND deleted_at IS NULL LIMIT 1");$st->execute(array($id));return $st->fetch()?:null;}
    public function markDeleted($id){$st=$this->pdo->prepare("UPDATE uploaded_files SET deleted_at=NOW() WHERE id=? AND deleted_at IS NULL");$st->execute(array($id));return $st->rowCount();}
    public function byRelated($type,$id,$purpose=null){
        if($purpose===null){$st=$this->pdo->prepare("SELECT * FROM uploaded_files WHERE related_type=? AND related_id=? AND deleted_at IS NULL ORDER BY created_at DESC");$st->execute(array($type,$id));}
        else{$st=$this->pdo->prepare("SELECT * FROM uploaded_files WHERE related_type=? AND related_id=? AND purpose=? AND deleted_at IS NULL ORDER BY created_at DESC");$st->execute(array($type,$id,$purpose));}
        return $st->fetchAll();
    }
}
