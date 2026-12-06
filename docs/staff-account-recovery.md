# Staff account recovery

MediPath staff accounts are created by an administrator. Public registration is disabled, including for the platform Super Admin role.

## Regain access now

From the Laravel Cloud production environment, open **Commands** and run:

```text
php artisan medipath:reset-staff-password your-existing-admin-email@example.com
```

Enter a new password at the hidden prompts. Do not add `--password` to the command: command history and deployment logs can retain command arguments. Sign in at `/platform/login` using the same existing email and the new password. This changes the account in the production database; running the command on a local machine changes only the database connected to that machine.

If the Super Admin account does not exist, use the separate `medipath:create-super-admin` command from a trusted operator session. It prompts for the account details. Do not expose account creation on the public login page.

## Enable self-service email recovery later

The browser pages and staff reset action are implemented. The recovery routes stay disabled until delivery is configured. In the production environment, set a working email transport (`MAIL_MAILER=smtp` with the provider's host, port and credentials, or another supported Laravel mailer), set a verified `MAIL_FROM_ADDRESS`, then set `MEDIPATH_STAFF_EMAIL_RECOVERY_ENABLED=true` and deploy the environment change. Test delivery to a controlled staff inbox before relying on it. Do not enable the feature with `MAIL_MAILER=log`: that writes reset links into application logs instead of sending them.

The link on `/platform/login` then opens `/forgot-password`. Laravel's password broker stores a hashed, expiring reset token, and the reset form updates the existing `staff_users.password_hash` value. It does not create a new staff account.

### Prototype without a domain: Gmail SMTP

A dedicated Gmail account can send the small number of administrator recovery emails needed for the prototype. Enable Google two-step verification and create an app password for MediPath in that account. Enter the app password **only** as a masked Laravel Cloud secret; do not paste it into chat, commit it to Git, or put it in a command argument. Google's app passwords may be unavailable for some managed or Advanced Protection accounts. This is a temporary sender, not a general patient notification service.

Use the following production settings, replacing the address with the Gmail account you control:

```text
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-sender@gmail.com
MAIL_PASSWORD=<secret entered in Laravel Cloud>
MAIL_FROM_ADDRESS=your-sender@gmail.com
MAIL_FROM_NAME=MediPath
APP_URL=https://medipath-production-gmjanf.laravel.cloud
```

Deploy these settings, then send a controlled test reset to the existing Super Admin inbox and verify receipt and the complete reset flow. Only after this succeeds set `MEDIPATH_STAFF_EMAIL_RECOVERY_ENABLED=true` and deploy again. If delivery fails, keep the flag false and inspect the mail error without exposing the reset link or app password. For multiple staff accounts or long-term use, move to a verified MediPath sending domain and a transactional email provider.
