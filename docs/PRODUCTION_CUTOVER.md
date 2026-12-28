# TAPBPA Production Cutover Runbook (`v1.0.0`)

## 1. Environment Hardening (`.env`)
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tapbpa.co.tz
```

## 2. SMTP Email Configuration
Replace `MAIL_MAILER=log` with your live SMTP credentials (cPanel Mail, Zoho Mail, Brevo, or Gmail App Password):
```env
MAIL_MAILER=smtp
MAIL_HOST=mail.tapbpa.co.tz
MAIL_PORT=465
MAIL_USERNAME=info@tapbpa.co.tz
MAIL_PASSWORD=YOUR_SMTP_PASSWORD
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS="info@tapbpa.co.tz"
MAIL_FROM_NAME="TAPBPA Tanzania"
```

## 3. ClickPesa Live Cutover
Once TAPBPA KYC is approved:
```env
CLICKPESA_MODE=live
CLICKPESA_CLIENT_ID=YOUR_LIVE_CLIENT_ID
CLICKPESA_API_KEY=YOUR_LIVE_API_KEY
CLICKPESA_WEBHOOK_SECRET=YOUR_LIVE_WEBHOOK_SECRET
```
Register webhook URL in ClickPesa Dashboard: `https://tapbpa.co.tz/webhooks/clickpesa`.

## 4. Automated Scheduler & Daily Backups (`crontab`)
```cron
* * * * * cd /home/alwatan/projects/tapbpa/app && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
30 2 * * * /home/alwatan/projects/tapbpa/scripts/backup.sh >> /home/alwatan/projects/tapbpa/backups/cron.log 2>&1
```
Scheduled jobs in `routes/console.php`:
- `tapbpa:issue-annual-invoices` — July 1 at `00:15` (TZS 30,000 TAPBPA + TZS 100,000 BMT = TZS 130,000)
- `tapbpa:issue-promoter-fund` — July 1 at `00:20` (TZS 1,000,000/yr — Promoters only)

## 5. Seed Production Officials
```bash
php artisan migrate --force
php artisan db:seed --class=OfficialsSeeder
php artisan optimize
```
