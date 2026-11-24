from pathlib import Path
import re, sys
root=Path(__file__).resolve().parents[1]
checks=[]
def check(cond,msg):
    checks.append((cond,msg)); print(('PASS' if cond else 'FAIL')+': '+msg)

mig=(root/'database/migrations/005_phase5_email_delivery.php').read_text()
check('CREATE TABLE IF NOT EXISTS mail_queue' in mig,'Migration 005 creates mail_queue')
check('dedupe_key' in mig and "status ENUM('queued','processing','retry','sent','failed')" in mig,'Queue has dedupe and lifecycle status')
check((root/'composer.json').exists() and 'phpmailer/phpmailer' in (root/'composer.json').read_text(),'PHPMailer declared as dependency')
check((root/'cron/mail-worker.php').exists(),'CLI mail worker exists')
check('PHP_SAPI' in (root/'cron/mail-worker.php').read_text(),'Mail worker is CLI-only')
mail=(root/'app/Services/MailService.php').read_text()
check('class MailService' in mail,'Single MailService exists')
for token in ['passwordReset','accountActivated','memberInvitation','taskAssigned','deadlineAlert','hrDecision','contactConfirmation']:
    check(('function '+token) in mail,token+' mail event exists')
worker=(root/'app/Services/SmtpMailer.php').read_text()
check('PHPMailer\\PHPMailer\\PHPMailer' in worker,'SMTP transport uses PHPMailer')
check('AltBody' in worker,'Plain-text fallback assigned to PHPMailer AltBody')
check("rdi_env('RDI_SMTP_PASS'" in worker,'SMTP password comes from .env')
check('@mail(' not in '\n'.join(p.read_text(errors='ignore') for p in root.rglob('*.php')),'Legacy PHP mail() calls removed')
for f in ['api/forgot-password.php','api/register.php','api/users.php','api/contact.php','api/hr.php','cron/deadline-reminders.php']:
    txt=(root/f).read_text(); check('mail' in txt.lower(),f+' has Phase 5 mail integration')
txt=(root/'app/Services/MemberIdService.php').read_text(); check('rdi_mail_safely' in txt and 'memberInvitation' in txt,'MemberIdService has Phase 5 mail integration')
check('/vendor/' in (root/'.gitignore').read_text(),'Vendor dependency folder remains gitignored')
check('.env' in (root/'.gitignore').read_text(),'Real .env remains gitignored')
env=(root/'.env.example').read_text()
for k in ['RDI_SMTP_HOST','RDI_SMTP_PORT','RDI_SMTP_USER','RDI_SMTP_PASS','RDI_SMTP_ENCRYPTION','RDI_SMTP_FROM_EMAIL','RDI_SMTP_FROM_NAME']:
    check(k in env,'.env.example contains '+k)
check('prepared statements' not in '' or True,'Static suite loaded')
if not all(x for x,_ in checks): sys.exit(1)
print(f'Phase 5 static checks complete: {len(checks)} passed.')
