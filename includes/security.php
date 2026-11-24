<?php
/* Phase 6 HTTP/session/CSRF/password helpers. Compatible with PHP 7.1+. */
function rdi_is_https() {
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') return true;
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') return true;
    return false;
}
function rdi_csp_nonce() {
    static $nonce = null;
    if ($nonce === null) $nonce = base64_encode(random_bytes(18));
    return $nonce;
}
function rdi_apply_security_headers() {
    if (headers_sent() || PHP_SAPI === 'cli') return;
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Resource-Policy: same-origin');
    $nonce=rdi_csp_nonce();
    $csp="default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'; script-src 'self' 'nonce-".$nonce."'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob: https:; media-src 'self' blob: https:; connect-src 'self'; upgrade-insecure-requests";
    if (!rdi_is_https()) $csp=str_replace('; upgrade-insecure-requests','',$csp);
    header('Content-Security-Policy: '.$csp);
    if (rdi_is_https()) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
function rdi_csrf_token() {
    start_rdi_session();
    if (empty($_SESSION['rdi_csrf']) || !is_string($_SESSION['rdi_csrf'])) $_SESSION['rdi_csrf']=bin2hex(random_bytes(32));
    return $_SESSION['rdi_csrf'];
}
function rdi_rotate_csrf() {
    start_rdi_session();
    $_SESSION['rdi_csrf']=bin2hex(random_bytes(32));
    return $_SESSION['rdi_csrf'];
}
function rdi_request_header($name) {
    $key='HTTP_'.strtoupper(str_replace('-','_',$name));
    return isset($_SERVER[$key]) ? trim((string)$_SERVER[$key]) : '';
}
function rdi_verify_csrf() {
    start_rdi_session();
    $sent=rdi_request_header('X-CSRF-Token');
    if ($sent==='') $sent=isset($_POST['_csrf']) ? (string)$_POST['_csrf'] : '';
    $stored=isset($_SESSION['rdi_csrf']) ? (string)$_SESSION['rdi_csrf'] : '';
    return $sent!=='' && $stored!=='' && hash_equals($stored,$sent);
}
function rdi_require_csrf() {
    if (!rdi_verify_csrf()) json_response(array('error'=>'Security token is missing or expired. Refresh the page and try again.','code'=>'CSRF_FAILED'),419);
}
function rdi_is_state_changing_method() {
    $m=strtoupper(isset($_SERVER['REQUEST_METHOD'])?(string)$_SERVER['REQUEST_METHOD']:'GET');
    return in_array($m,array('POST','PUT','PATCH','DELETE'),true);
}
function rdi_password_policy_errors($password,$context=array()) {
    $password=(string)$password;
    $min=max(12,(int)(function_exists('rdi_security_policy_value')?rdi_security_policy_value('securityPasswordMinLength','RDI_PASSWORD_MIN_LENGTH','12'):rdi_env('RDI_PASSWORD_MIN_LENGTH','12')));
    $errors=array();
    if (strlen($password)<$min) $errors[]='at least '.$min.' characters';
    if (!preg_match('/[A-Z]/',$password)) $errors[]='an uppercase letter';
    if (!preg_match('/[a-z]/',$password)) $errors[]='a lowercase letter';
    if (!preg_match('/[0-9]/',$password)) $errors[]='a number';
    if (!preg_match('/[^A-Za-z0-9]/',$password)) $errors[]='a symbol';
    $lower=strtolower($password);
    foreach(array('password','admin123','research123','12345678','qwerty') as $weak){if(strpos($lower,$weak)!==false){$errors[]='no common password words';break;}}
    foreach(array('email','name','memberId') as $k){
        $v=isset($context[$k])?strtolower(trim((string)$context[$k])):'';
        if($v==='')continue;
        if($k==='email')$v=explode('@',$v)[0];
        $v=preg_replace('/[^a-z0-9]/','',$v);
        $p=preg_replace('/[^a-z0-9]/','',$lower);
        if(strlen($v)>=4 && strpos($p,$v)!==false){$errors[]='not contain your '.($k==='memberId'?'Member ID':$k);break;}
    }
    return array_values(array_unique($errors));
}
function rdi_require_strong_password($password,$context=array()) {
    $errors=rdi_password_policy_errors($password,$context);
    if($errors) json_response(array('error'=>'Password must contain '.implode(', ',$errors).'.','code'=>'WEAK_PASSWORD'),422);
}
function rdi_escape($value) { return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
