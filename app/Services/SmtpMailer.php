<?php
require_once __DIR__ . '/EmailTemplateService.php';
require_once __DIR__ . '/../../includes/env.php';

class SmtpMailer {
    private $templates;
    public function __construct($templates=null){$this->templates=$templates?:new EmailTemplateService();}
    private function loadPhpMailer(){
        $autoload=__DIR__.'/../../vendor/autoload.php';
        if(!is_file($autoload))throw new RuntimeException('PHPMailer is not installed. Run `composer install` in the RDI project folder.');
        require_once $autoload;
        if(!class_exists('PHPMailer\\PHPMailer\\PHPMailer'))throw new RuntimeException('PHPMailer could not be loaded from vendor/autoload.php.');
    }
    public function send($job){
        $this->loadPhpMailer();
        $host=trim((string)rdi_env('RDI_SMTP_HOST',''));$port=(int)rdi_env('RDI_SMTP_PORT','587');$user=(string)rdi_env('RDI_SMTP_USER','');$pass=(string)rdi_env('RDI_SMTP_PASS','');$enc=strtolower(trim((string)rdi_env('RDI_SMTP_ENCRYPTION','tls')));$from=trim((string)rdi_env('RDI_SMTP_FROM_EMAIL',''));$fromName=(string)rdi_env('RDI_SMTP_FROM_NAME','RDI Innovators');
        if($host===''||$from==='')throw new RuntimeException('SMTP is not configured. Set RDI_SMTP_HOST and RDI_SMTP_FROM_EMAIL in .env.');
        $payload=json_decode($job['payload_json'],true);if(!is_array($payload))throw new RuntimeException('Mail queue payload is invalid JSON.');$rendered=$this->templates->render($job['template_key'],$payload);
        $mail=new PHPMailer\PHPMailer\PHPMailer(true);$mail->isSMTP();$mail->Host=$host;$mail->Port=$port;$mail->SMTPAuth=($user!=='');$mail->Username=$user;$mail->Password=$pass;$mail->CharSet='UTF-8';$mail->Timeout=max(5,min(120,(int)rdi_env('RDI_SMTP_TIMEOUT','20')));
        if($enc==='ssl'||$enc==='smtps')$mail->SMTPSecure=PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;elseif($enc==='tls'||$enc==='starttls')$mail->SMTPSecure=PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;else{$mail->SMTPSecure='';$mail->SMTPAutoTLS=false;}
        $mail->setFrom($from,$fromName);$mail->addAddress($job['to_email'],$job['to_name']??'');$mail->Subject=$job['subject'];$mail->isHTML(true);$mail->Body=$rendered['html'];$mail->AltBody=$rendered['text'];$mail->send();return true;
    }
}
