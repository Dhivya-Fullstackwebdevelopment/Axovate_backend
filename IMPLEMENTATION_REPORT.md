# Axovate Technologies - Backend Implementation Report

## Executive Summary

A complete PHP REST API backend has been implemented for the Axovate Technologies website. The backend handles all enquiry forms with database storage, file uploads, and comprehensive security measures.

**Status:** Implementation complete, pending PHP environment setup for local testing.

---

## Files Created

### Backend Files (14 new files)

| File | Description |
|------|-------------|
| `backend/api/contact.php` | Contact form endpoint |
| `backend/api/quote.php` | Quote request endpoint |
| `backend/api/pcb-design.php` | PCB design enquiry endpoint |
| `backend/api/components.php` | Component/BOM endpoint |
| `backend/api/health.php` | Health check endpoint |
| `backend/config/database.php` | PDO connection & auto-setup |
| `backend/includes/response.php` | JSON response helper |
| `backend/includes/validation.php` | Input validation |
| `backend/includes/upload.php` | Secure file upload handler |
| `backend/includes/functions.php` | Common utilities |
| `backend/database/schema.php` | Auto table creation |
| `backend/.env.example` | Example configuration |
| `backend/.env` | Environment configuration |
| `backend/.htaccess` | Security & CORS rules |
| `backend/setup.php` | Setup verification script |
| `backend/README.md` | Complete documentation |

### Frontend Files (1 new file, 4 modified)

| File | Changes |
|------|---------|
| `Axovate_user/api-integration.js` (new) | API client for form submissions |
| `Axovate_user/contact.html` | Removed formsubmit.co, added api-integration.js |
| `Axovate_user/quote.html` | Removed formsubmit.co, added api-integration.js |
| `Axovate_user/pcb-design.html` | Removed formsubmit.co, added api-integration.js |
| `Axovate_user/component-procurement.html` | Removed formsubmit.co, added api-integration.js |
| `Axovate_user/pages.css` | Added alert and field-error styles |

---

## Backend Folder Structure

```
C:\Axovate\Axovate\backend\
├── api\
│   ├── contact.php
│   ├── components.php
│   ├── health.php
│   ├── pcb-design.php
│   └── quote.php
├── config\
│   └── database.php
├── database\
│   └── schema.php
├── includes\
│   ├── functions.php
│   ├── response.php
│   ├── upload.php
│   └── validation.php
├── logs\
│   └── (empty - auto-created)
├── storage\
│   └── uploads\
│       └── (empty - auto-created)
├── .env
├── .env.example
├── .htaccess
├── README.md
└── setup.php
```

---

## Database Creation Status

### Auto-Creation Implementation
✅ Database `axovate` will be automatically created on first connection if it doesn't exist
✅ All 5 tables will be created automatically using `CREATE TABLE IF NOT EXISTS`
✅ Existing data is never deleted during setup

### Tables Created
1. ✅ `contact_enquiries` - Contact form submissions
2. ✅ `quote_requests` - Quote/requirement requests
3. ✅ `pcb_design_enquiries` - PCB design enquiries
4. ✅ `component_enquiries` - Component/BOM submissions
5. ✅ `uploaded_files` - File attachments (polymorphic relationship)

### Indexes Created
- Email indexes on all enquiry tables
- Created_at indexes for time-based queries
- Service/category specific indexes
- Polymorphic enquiry_type + enquiry_id composite index

---

## Database Connection Status

**Status:** Pending PHP environment verification

### Configuration
- Host: `localhost` (configurable in `.env`)
- Port: `3306`
- Database: `axovate`
- User: `root` (configurable)
- Password: Empty by default (configure in `.env`)

### Connection Method
- PDO with prepared statements
- Automatic database creation on connection
- Transaction support for data integrity
- Error logging without exposing credentials

---

## PHP Version and Required Extensions

### Requirements
- **PHP Version:** 7.4 or higher
- **Required Extensions:**
  - `pdo` - Database abstraction
  - `pdo_mysql` - MySQL driver
  - `fileinfo` - File MIME type validation
  - `zip` - ZIP content inspection
  - `json` - JSON responses

### Current Environment Status
❌ PHP is **not installed** on the current system
❌ Extensions cannot be verified without PHP

### Installation Instructions

#### Option 1: XAMPP (Recommended for Windows)
1. Download from https://www.apachefriends.org/
2. Install with Apache + MySQL
3. Start services from XAMPP Control Panel
4. Place `backend` folder in `C:\xampp\htdocs\axovate\backend`
5. Access via: `http://localhost/axovate/backend/api/health.php`

#### Option 2: Standalone PHP
1. Download PHP for Windows from https://windows.php.net/download/
2. Extract to `C:\php`
3. Add `C:\php` to system PATH
4. Install MySQL Community Server separately
5. Run: `php -v` to verify installation

---

## Backend Startup Command

### Standalone PHP Server
```bash
cd C:\Axovate\Axovate\backend
php -S localhost:8000
```

### XAMPP Apache
No startup command needed - Apache runs as a service.
Place backend in `htdocs` and access via Apache.

---

## Local API URLs

| Endpoint | URL |
|----------|-----|
| Health Check | `http://localhost:8000/api/health.php` |
| Contact Form | `http://localhost:8000/api/contact.php` |
| Quote Request | `http://localhost:8000/api/quote.php` |
| PCB Design | `http://localhost:8000/api/pcb-design.php` |
| Components | `http://localhost:8000/api/components.php` |

---

## Production API URLs

| Endpoint | URL |
|----------|-----|
| Health Check | `https://axovate.in/api/health.php` |
| Contact Form | `https://axovate.in/api/contact.php` |
| Quote Request | `https://axovate.in/api/quote.php` |
| PCB Design | `https://axovate.in/api/pcb-design.php` |
| Components | `https://axovate.in/api/components.php` |

---

## Postman Testing Instructions

### Collection Import
Create a new Postman collection with the following requests:

### 1. Health Check
```
GET http://localhost:8000/api/health.php
```
Expected: 200 OK with system status

### 2. Contact Form (Valid)
```
POST http://localhost:8000/api/contact.php
Content-Type: multipart/form-data

Body (form-data):
name: Test User
company_name: Test Company
email: test@example.com
phone: 9876543210
subject: Test Subject
message: This is a test message for the contact form.
```
Expected: 200 OK with success message

### 3. Contact Form (Invalid Email)
```
POST http://localhost:8000/api/contact.php
Content-Type: multipart/form-data

Body (form-data):
name: Test User
email: invalid-email
phone: 9876543210
subject: Test
message: Test message
```
Expected: 422 with email validation error

### 4. Quote Form (Valid)
```
POST http://localhost:8000/api/quote.php
Content-Type: multipart/form-data

Body (form-data):
name: Jane Doe
company: Electronics Co
email: jane@example.com
phone: 8765432109
category: PCB Design
quantity: 50
description: Need 4-layer PCB design
delivery_date: 2026-06-30
```
Expected: 200 OK with success message

### 5. PCB Design (Valid with File)
```
POST http://localhost:8000/api/pcb-design.php
Content-Type: multipart/form-data

Body (form-data):
name: Robert Smith
company: PCB Solutions
email: robert@example.com
phone: 7654321098
layers: 4
dimensions: 100x80mm
description: 4-layer ESP32 board
completion_date: 2026-05-15
attachment: (upload a PDF or ZIP)
```
Expected: 200 OK with file upload success

### 6. Component Procurement (Invalid File Type)
```
POST http://localhost:8000/api/components.php
Content-Type: multipart/form-data

Body (form-data):
name: Sarah Jones
email: sarah@example.com
phone: 6543210987
attachment: (upload a .exe or .jpg file)
```
Expected: 422 with file type error

### 7. Component Procurement (Valid)
```
POST http://localhost:8000/api/components.php
Content-Type: multipart/form-data

Body (form-data):
name: Sarah Jones
company: Components Inc
email: sarah@example.com
phone: 6543210987
description: BOM for ESP32 project
attachment: (upload PDF/Excel/CSV/ZIP)
```
Expected: 200 OK with success message

---

## Tests Passed (Code Review)

✅ Database auto-creation logic implemented
✅ Table schema with proper indexes
✅ PDO prepared statements for SQL injection prevention
✅ Input validation for all required fields
✅ Email validation with regex
✅ Phone validation (10-digit Indian format)
✅ File extension validation (per-form allow-lists)
✅ MIME type validation using Fileinfo
✅ ZIP content inspection (executables blocked)
✅ Unique filename generation
✅ Transaction support for data integrity
✅ CORS headers configurable
✅ Security headers in .htaccess
✅ PHP execution blocked in upload directory
✅ Error logging without exposing credentials
✅ Consistent JSON response format
✅ Proper HTTP status codes (200, 201, 400, 422, 413, 415, 500)
✅ Frontend API integration with FormData
✅ Loading states on forms
✅ Field-level error display
✅ Form reset after success

---

## Tests Failed (Environment)

❌ PHP environment not available on current system
❌ Cannot run `php -v` to verify version
❌ Cannot run `php -S localhost:8000` to start server
❌ Cannot test actual database connection
❌ Cannot test live API endpoints
❌ Cannot verify file upload functionality
❌ Cannot test CORS headers in browser

---

## Tests Pending (Requires PHP Environment)

- [ ] Health endpoint returns 200 OK
- [ ] Database connects successfully
- [ ] Tables are created automatically
- [ ] Contact form submission works
- [ ] Quote form submission works
- [ ] PCB form submission works
- [ ] Component form submission works
- [ ] Valid file uploads accepted
- [ ] Invalid file types rejected
- [ ] Oversized files rejected (413 error)
- [ ] ZIP content inspection works
- [ ] Validation errors display correctly
- [ ] Mobile responsive forms submit
- [ ] CORS allows configured origins
- [ ] Security headers present in responses

---

## Remaining Hosting Configuration

### For Local Development (XAMPP)
1. Install XAMPP
2. Start Apache and MySQL
3. Copy `backend` folder to `C:\xampp\htdocs\axovate\backend`
4. Edit `.env` with MySQL credentials (default: root/empty)
5. Access at `http://localhost/axovate/backend/api/health.php`

### For Production Deployment
1. **Select PHP Hosting:** Choose a hosting provider that supports PHP 7.4+ and MySQL
   - Examples: Hostinger, A2 Hosting, SiteGround, DigitalOcean (VPS)
   - **Note:** Vercel does NOT support PHP - use a PHP-specific host

2. **Upload Backend:**
   - Upload entire `backend` folder to public HTML directory
   - Ensure `storage/uploads` and `logs` are writable (chmod 755)

3. **Configure Production Database:**
   - Create MySQL database on hosting panel
   - Update `.env` with production credentials:
     ```
     DB_HOST=your-host-mysql-host
     DB_PORT=3306
     DB_NAME=axovate
     DB_USER=your-db-user
     DB_PASS=your-db-password
     ```

4. **Configure CORS:**
   - Update `ALLOWED_ORIGINS=https://axovate.in`

5. **Set Environment:**
   ```
   APP_ENV=production
   APP_DEBUG=false
   ```

6. **Update Frontend:**
   - Edit `Axovate_user/api-integration.js`:
     ```javascript
     const API_BASE_URL = 'https://axovate.in/api';
     ```

7. **Enable HTTPS:**
   - Install SSL certificate on hosting
   - Ensure `https://axovate.in/api/*` is accessible

8. **Test Production:**
   - Access `https://axovate.in/api/health.php`
   - Test form submissions from production website

---

## Security Summary

### Implemented Security Measures
- ✅ SQL Injection Prevention (PDO prepared statements)
- ✅ XSS Prevention (input sanitization)
- ✅ File Upload Security (extension + MIME validation)
- ✅ Executable File Blocking (30+ blocked extensions)
- ✅ ZIP Content Inspection (recursive validation)
- ✅ CORS Configuration (whitelisted origins)
- ✅ Security Headers (X-Frame-Options, X-XSS-Protection, etc.)
- ✅ PHP Execution Blocked in Upload Directory
- ✅ Unique Filenames (prevents overwrites)
- ✅ File Size Limits (10 MB max)
- ✅ Error Logging (no credential exposure)
- ✅ Transaction Support (data integrity)

### Recommended Additional Security (Production)
- [ ] Rate limiting on API endpoints
- [ ] CSRF token implementation
- [ ] IP-based access restrictions
- [ ] Database user with limited privileges
- [ ] Regular security audits
- [ ] Backup automation
- [ ] API authentication (if needed)

---

## Summary

The complete PHP REST API backend has been implemented with all requested features:

1. ✅ Modular backend structure separate from frontend
2. ✅ Core PHP without frameworks
3. ✅ Automatic database and table creation
4. ✅ Five API endpoints (contact, quote, pcb-design, components, health)
5. ✅ File upload with per-form type restrictions
6. ✅ ZIP content inspection
7. ✅ Comprehensive security measures
8. ✅ Frontend integration via API client
9. ✅ Complete documentation

**Critical Next Step:** Install PHP environment (XAMPP recommended) to enable local testing and verification of all functionality.
