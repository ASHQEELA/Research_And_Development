<?php
require_once __DIR__ . '/../../includes/db.php';
class RolePermissionRepository {
    public function roles(){ $st=db()->prepare("SELECT slug,name,member_code,description,is_system FROM roles ORDER BY FIELD(slug,'super_admin','admin','researcher','intern'),name");$st->execute();return $st->fetchAll(); }
    public function permissions(){ $st=db()->prepare("SELECT permission_key,name,description FROM permissions ORDER BY name");$st->execute();return $st->fetchAll(); }
    public function mappings(){ $st=db()->prepare("SELECT role_slug,permission_key FROM role_permissions ORDER BY role_slug,permission_key");$st->execute();return $st->fetchAll(); }
    public function role($slug){$st=db()->prepare("SELECT slug,name,member_code,description,is_system FROM roles WHERE slug=? LIMIT 1");$st->execute(array($slug));$r=$st->fetch();return $r?:null;}
    public function setPermissions($role,$permissions){$pdo=db();$pdo->beginTransaction();try{$del=$pdo->prepare("DELETE FROM role_permissions WHERE role_slug=?");$del->execute(array($role));$ins=$pdo->prepare("INSERT INTO role_permissions(role_slug,permission_key) VALUES(?,?)");foreach($permissions as $p)$ins->execute(array($role,$p));$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}}
    public function validPermissionKeys(){ $st=db()->prepare("SELECT permission_key FROM permissions");$st->execute();return $st->fetchAll(PDO::FETCH_COLUMN); }
}
