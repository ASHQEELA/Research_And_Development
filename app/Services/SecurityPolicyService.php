<?php
require_once __DIR__ . '/../Database/SecurityPolicyRepository.php';
class SecurityPolicyService {
    private $repo;
    private $defaults=array('securityPasswordMinLength'=>'12','securityLoginMaxAttempts'=>'5','securityLoginWindowSeconds'=>'900','securityLoginLockSeconds'=>'900','securityRequireEmailVerification'=>'1','securityTotpIssuer'=>'RDI Innovators');
    public function __construct($repo=null){$this->repo=$repo?:new SecurityPolicyRepository();}
    public function get($actor){if(!hasPermission($actor,'manage_security_settings'))throw new DomainException('Permission denied: manage_security_settings');return array_merge($this->defaults,$this->repo->get(array_keys($this->defaults)));}
    public function update($actor,$input){if(!hasPermission($actor,'manage_security_settings'))throw new DomainException('Permission denied: manage_security_settings');$v=array();
        if(array_key_exists('securityPasswordMinLength',$input))$v['securityPasswordMinLength']=(string)max(12,min(64,(int)$input['securityPasswordMinLength']));
        if(array_key_exists('securityLoginMaxAttempts',$input))$v['securityLoginMaxAttempts']=(string)max(3,min(20,(int)$input['securityLoginMaxAttempts']));
        if(array_key_exists('securityLoginWindowSeconds',$input))$v['securityLoginWindowSeconds']=(string)max(60,min(86400,(int)$input['securityLoginWindowSeconds']));
        if(array_key_exists('securityLoginLockSeconds',$input))$v['securityLoginLockSeconds']=(string)max(60,min(86400,(int)$input['securityLoginLockSeconds']));
        if(array_key_exists('securityRequireEmailVerification',$input))$v['securityRequireEmailVerification']=!empty($input['securityRequireEmailVerification'])?'1':'0';
        if(array_key_exists('securityTotpIssuer',$input)){$issuer=trim((string)$input['securityTotpIssuer']);if($issuer===''||strlen($issuer)>80)throw new InvalidArgumentException('TOTP issuer must be 1–80 characters.');$v['securityTotpIssuer']=$issuer;}
        $this->repo->save($v);audit_log('security_policy_changed','security_policy',null,'Keys: '.implode(',',array_keys($v)),$actor);return $this->get($actor);
    }
}
