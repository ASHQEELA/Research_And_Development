<?php
require_once __DIR__ . '/../Database/RolePermissionRepository.php';
class RolePermissionService {
    private $repo;
    public function __construct($repo=null){$this->repo=$repo?:new RolePermissionRepository();}
    public function matrix($actor){if(!hasPermission($actor,'manage_roles'))throw new DomainException('Permission denied: manage_roles');$rp=array();foreach($this->repo->mappings() as $r)$rp[$r['role_slug']][]=$r['permission_key'];return array('roles'=>$this->repo->roles(),'permissions'=>$this->repo->permissions(),'rolePermissions'=>$rp);}
    public function updateRole($actor,$role,$permissions){
        if(!hasPermission($actor,'manage_roles')||!is_super_admin($actor))throw new DomainException('Only a Super Admin can change role permission templates.');
        $role=trim((string)$role);if($role==='super_admin')throw new DomainException('Super Admin always retains all permissions.');
        if(!$this->repo->role($role))throw new InvalidArgumentException('Invalid role.');
        $valid=array_fill_keys($this->repo->validPermissionKeys(),true);$clean=array();foreach((array)$permissions as $p)if(isset($valid[$p]))$clean[$p]=true;
        /* Never let non-super roles obtain Super Admin control permissions. */
        foreach(array('manage_roles','assign_permissions','assign_roles','manage_admins','manage_security_settings','manage_system_config','manage_settings') as $protected)unset($clean[$protected]);
        $this->repo->setPermissions($role,array_keys($clean));audit_log('role_permissions_changed','role',$role,'Permissions: '.implode(',',array_keys($clean)),$actor);return true;
    }
}
