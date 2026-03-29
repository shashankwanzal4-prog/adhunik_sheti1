# 🚀 Live Deployment Checklist for krushibhandar.com

## ✅ Pre-Deployment Checklist

### 1. Configuration Updates
- [x] Updated `config.php` with live domain settings
- [x] Set `DEBUG_MODE` to 0 for production
- [x] Updated `BASE_URL` to `/` for live domain
- [x] Updated `FULL_URL` to `https://krushibhandar.com/`

### 2. File Updates Completed
- [x] `config.php` - Main configuration
- [x] `includes/footer.php` - AJAX calls and search functionality
- [x] `includes/admin_auth.php` - Admin redirects
- [x] `contact_handler.php` - Email links
- [x] `contact_handler_new.php` - Email links
- [x] `.htaccess` - Live domain rewrite rules

### 3. Database Migration
- [ ] Run `database_migration.sql` in live database
- [ ] Verify image paths in products table
- [ ] Check for any remaining localhost references

## 🔧 Files That Need Manual Update

### High Priority:
1. **Admin Panel Files** - Update require_once paths:
   - All files in `/admin/` directory
   - Change: `$_SERVER['DOCUMENT_ROOT'] . '/Adhunik_Sheti/config/db.php'`
   - To: `$_SERVER['DOCUMENT_ROOT'] . '/config/db.php'`

2. **User Authentication Files**:
   - `/user/logout.php` - Already updated
   - Check other files in `/user/` directory

3. **AJAX Endpoints**:
   - `/ajax/send_otp.php` - Check for hardcoded paths
   - `/ajax/search.php` - Verify paths

### Medium Priority:
1. **Image Paths** in PHP files:
   - Search for: `/Adhunik_Sheti/assets/`
   - Replace with: `/assets/`

2. **Form Actions**:
   - Check all forms for hardcoded actions
   - Ensure they use `BASE_URL`

## 🗂️ Directory Structure Changes

### Before (localhost):
```
/Adhunik_Sheti/
├── admin/
├── ajax/
├── assets/
├── includes/
├── pages/
├── user/
└── config.php
```

### After (live):
```
/
├── admin/
├── ajax/
├── assets/
├── includes/
├── pages/
├── user/
└── config.php
```

## 🌐 URL Mapping

| Localhost URL | Live URL |
|---------------|----------|
| `http://localhost/Adhunik_Sheti/` | `https://krushibhandar.com/` |
| `http://localhost/Adhunik_Sheti/admin/` | `https://krushibhandar.com/admin/` |
| `http://localhost/Adhunik_Sheti/pages/` | `https://krushibhandar.com/pages/` |
| `/Adhunik_Sheti/assets/` | `/assets/` |
| `/Adhunik_Sheti/ajax/` | `/ajax/` |

## 🔍 Testing Checklist

### Basic Functionality:
- [ ] Homepage loads correctly
- [ ] All CSS/JS assets load (no 404s)
- [ ] Product pages work
- [ ] Search functionality works
- [ ] Contact form submits
- [ ] Admin panel accessible

### Advanced Features:
- [ ] User registration/login
- [ ] Shopping cart functionality
- [ ] Checkout process
- [ ] OTP verification system
- [ ] Payment processing

### SEO & Performance:
- [ ] No mixed content warnings
- [ ] All images load with HTTPS
- [ ] No console errors
- [ ] Google Analytics tracking (if applicable)

## 🚨 Common Issues & Solutions

### Issue: 404 errors for assets
**Solution**: Update all hardcoded `/Adhunik_Sheti/` paths to `/`

### Issue: Admin panel not accessible
**Solution**: Update `require_once` paths in admin files

### Issue: AJAX calls failing
**Solution**: Ensure `BASE_URL` constant is defined before use

### Issue: Database connection errors
**Solution**: Update database credentials for live server

## 📝 Post-Deployment Tasks

1. **Remove Development Files**:
   - Delete `migrate_to_live.php`
   - Delete `test.php`
   - Delete `debug.php`
   - Remove any `.bat` files

2. **Security Hardening**:
   - Verify file permissions (755 for directories, 644 for files)
   - Ensure `.htaccess` is blocking sensitive files
   - Check error reporting is off in production

3. **Backup**:
   - Create database backup
   - Create file system backup

4. **Monitoring**:
   - Set up error logging
   - Monitor 404 errors
   - Check Google Search Console

## 🔄 Rollback Plan

If issues arise:
1. Restore database from backup
2. Restore files from backup
3. Update `config.php` back to localhost settings
4. Test locally before redeploying

## 📞 Support Contacts

- Hosting Provider: [Your hosting provider]
- Domain Registrar: [Your domain registrar]
- Database Admin: [Your database admin]

---

**Last Updated**: [Current Date]
**Version**: 1.0
