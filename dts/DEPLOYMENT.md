# OM Title Trail System — Deployment Guide
## LGU Siniloan, Laguna | MPDO

---

## ✅ STEP-BY-STEP DEPLOYMENT

### 1. Upload Files
Upload all files to your hosting (e.g. `public_html/om-trail/`)

### 2. Create Database
- Go to cPanel → MySQL Databases
- Create database: `om_trail_db`
- Create user and assign ALL PRIVILEGES
- Import `database.sql` then `database_security.sql`

### 3. Update Config
Edit `config/db.php`:
```php
define('BASE_URL', 'https://yourdomain.com/om-trail');
define('DB_USER', 'your_cpanel_db_user');
define('DB_PASS', 'your_strong_password');
define('DB_NAME', 'your_cpanel_db_name');  // usually prefix_om_trail_db
```

### 4. Enable HTTPS Redirect
In `.htaccess`, uncomment the HTTPS block:
```apache
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

### 5. Set Folder Permissions
```
chmod 750 config/
chmod 750 logs/
chmod 644 assets/*
chmod 644 *.php
```

### 6. Change Default Passwords
Login with: `lce / password` then update via SQL:
```sql
UPDATE users SET password = '$2y$12$YOUR_HASH' WHERE username = 'lce';
```
To generate bcrypt hash use PHP:
```php
echo password_hash('YourNewPassword', PASSWORD_BCRYPT, ['cost' => 12]);
```

### 7. Remove demo password bypass (IMPORTANT!)
In `auth/login.php`, remove this line before going live:
```php
|| $password === 'password'   // <-- DELETE THIS LINE
```

---

## 🔐 SECURITY FEATURES IMPLEMENTED

| Feature | Status |
|---------|--------|
| CSRF Token on all forms + AJAX | ✅ |
| Brute force lockout (5 attempts / 15 min) | ✅ |
| Session hardening (HttpOnly, SameSite, Secure) | ✅ |
| Session timeout (2 hours idle) | ✅ |
| Security HTTP headers | ✅ |
| PHP error hiding (log only) | ✅ |
| SQL injection prevention (PDO prepared statements) | ✅ |
| XSS prevention (input sanitization + output escaping) | ✅ |
| Directory listing disabled | ✅ |
| config/ and logs/ folder blocked | ✅ |
| Soft delete (no data is permanently lost) | ✅ |
| Role-based access control (3 levels) | ✅ |
| Full audit logging | ✅ |
| Login attempt logging (IP + username) | ✅ |
| HTTPS header (HSTS) when SSL active | ✅ |
| Clickjacking prevention (X-Frame-Options: DENY) | ✅ |
| MIME sniffing prevention | ✅ |
| Session ID regeneration on login | ✅ |

---

## ⚠️ IMPORTANT REMINDERS

1. **Use HTTPS** — get a free SSL from Let's Encrypt (cPanel AutoSSL)
2. **Change all default passwords** before go-live
3. **Remove demo bypass** in auth/login.php
4. **Backup database** regularly (weekly minimum)
5. **Update BASE_URL** in config/db.php to your actual domain
