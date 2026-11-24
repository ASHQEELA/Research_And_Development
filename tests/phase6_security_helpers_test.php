<?php
require_once __DIR__.'/../includes/env.php';
putenv('APP_KEY=Phase6-Test-Key-0123456789-ABCDEFGHIJKLMNOPQRSTUVWXYZ');
putenv('RDI_PASSWORD_MIN_LENGTH=12');
require_once __DIR__.'/../includes/security.php';
require_once __DIR__.'/../app/Services/TotpService.php';
function ok6($cond,$msg){if(!$cond){fwrite(STDERR,"FAIL: $msg\n");exit(1);}echo "PASS: $msg\n";}
$strong='Strong-RDI-2026!';
ok6(count(rdi_password_policy_errors($strong,array('email'=>'person@example.com','name'=>'Person Name','memberId'=>'RDI-RES-2026-0001')))===0,'strong password passes policy');
ok6(count(rdi_password_policy_errors('password123!',array()))>0,'common weak password is rejected');
ok6(count(rdi_password_policy_errors('Short1!',array()))>0,'short password is rejected');
$totp=new TotpService();$secret=$totp->generateSecret();ok6((bool)preg_match('/^[A-Z2-7]+$/',$secret),'TOTP secret is Base32');
$ref=new ReflectionClass($totp);$m=$ref->getMethod('code');$m->setAccessible(true);$code=$m->invoke($totp,$secret,(int)floor(time()/30));ok6((bool)preg_match('/^[0-9]{6}$/',$code),'TOTP produces a six-digit code');ok6($totp->verify($secret,$code),'TOTP verifies current code');
$enc=$totp->encryptSecret($secret);ok6($enc!==$secret&&strpos($enc,$secret)===false,'TOTP secret is encrypted at rest');ok6($totp->decryptSecret($enc)===$secret,'encrypted TOTP secret decrypts with APP_KEY');
echo "Phase 6 security helper tests passed.\n";
