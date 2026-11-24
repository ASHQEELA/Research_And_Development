<?php
require_once __DIR__ . '/../../includes/env.php';
class TotpService {
    private $issuer;
    public function __construct(){ $this->issuer=(string)(function_exists('rdi_security_policy_value')?rdi_security_policy_value('securityTotpIssuer','RDI_TOTP_ISSUER','RDI Innovators'):rdi_env('RDI_TOTP_ISSUER','RDI Innovators')); }
    public function generateSecret(){return $this->base32Encode(random_bytes(20));}
    public function otpauthUri($secret,$email){return 'otpauth://totp/'.rawurlencode($this->issuer.':'.$email).'?secret='.rawurlencode($secret).'&issuer='.rawurlencode($this->issuer).'&algorithm=SHA1&digits=6&period=30';}
    public function verify($secret,$code,$window=1){$code=preg_replace('/\D/','',(string)$code);if(strlen($code)!==6)return false;$counter=(int)floor(time()/30);for($i=-$window;$i<=$window;$i++){if(hash_equals($this->code($secret,$counter+$i),$code))return true;}return false;}
    public function encryptSecret($secret){
        $appKey=(string)rdi_env('APP_KEY','');if(strlen($appKey)<32||strpos($appKey,'replace-with-')===0)throw new RuntimeException('APP_KEY must be a private 32+ character random secret in .env before enabling 2FA.');
        if(!function_exists('openssl_encrypt'))throw new RuntimeException('OpenSSL extension is required for 2FA secret encryption.');
        $key=hash('sha256',$appKey,true);$iv=random_bytes(12);$tag='';$cipher=openssl_encrypt($secret,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag,'RDI-TOTP');
        if($cipher===false)throw new RuntimeException('Could not encrypt 2FA secret.');return base64_encode($iv.$tag.$cipher);
    }
    public function decryptSecret($encoded){
        $appKey=(string)rdi_env('APP_KEY','');$raw=base64_decode((string)$encoded,true);if($raw===false||strlen($raw)<29||strlen($appKey)<24)return null;
        $key=hash('sha256',$appKey,true);$iv=substr($raw,0,12);$tag=substr($raw,12,16);$cipher=substr($raw,28);$plain=openssl_decrypt($cipher,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag,'RDI-TOTP');return $plain===false?null:$plain;
    }
    private function code($secret,$counter){$key=$this->base32Decode($secret);$bin=pack('N*',0).pack('N*',$counter);$hash=hash_hmac('sha1',$bin,$key,true);$offset=ord(substr($hash,-1))&0x0F;$value=((ord($hash[$offset])&0x7F)<<24)|((ord($hash[$offset+1])&0xFF)<<16)|((ord($hash[$offset+2])&0xFF)<<8)|(ord($hash[$offset+3])&0xFF);return str_pad((string)($value%1000000),6,'0',STR_PAD_LEFT);}
    private function base32Encode($data){$alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';$bits='';for($i=0;$i<strlen($data);$i++)$bits.=str_pad(decbin(ord($data[$i])),8,'0',STR_PAD_LEFT);$out='';for($i=0;$i<strlen($bits);$i+=5){$chunk=substr($bits,$i,5);if(strlen($chunk)<5)$chunk=str_pad($chunk,5,'0');$out.=$alphabet[bindec($chunk)];}return $out;}
    private function base32Decode($input){$alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';$input=strtoupper(preg_replace('/[^A-Z2-7]/','',$input));$bits='';for($i=0;$i<strlen($input);$i++){$p=strpos($alphabet,$input[$i]);if($p===false)continue;$bits.=str_pad(decbin($p),5,'0',STR_PAD_LEFT);}$out='';for($i=0;$i+8<=strlen($bits);$i+=8)$out.=chr(bindec(substr($bits,$i,8)));return $out;}
}
