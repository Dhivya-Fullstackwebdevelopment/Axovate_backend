# Axovate Technologies - PHP REST API Backend

Complete backend implementation for the Axovate Technologies website enquiry system.

## Backend Folder Structure

```
backend/
├── api/
│   ├── contact.php           # Contact form submissions
│   ├── quote.php             # Quote/requirement submissions
│   ├── pcb-design.php        # PCB design enquiries
│   ├── components.php        # Component/BOM submissions
│   └── health.php            # Health check endpoint
│
├── config/
│   └── database.php          # PDO connection & auto-setup
│
├── includes/
│   ├── response.php          # JSON response helper
│   ├── validation.php        # Input validation
│   ├── upload.php            # Secure file upload handler
│   └── functions.php         # Common utility functions
│
├── database/
│   └── schema.php            # Auto table creation
│
├── storage/
│   └── uploads/              # Uploaded files directory
│
├── logs/
│   └── error.log             # Error log file
│
├── .env                      # Environment configuration
├── .env.example             # Example configuration
├── .htaccess                 # Security & CORS configuration
└── setup.php                # Setup verification script
```

## Database Schema

Five tables are automatically created on first database connection:

### 1. contact_enquiries
- id (AI, PK)
- name, company_name, email, phone
- subject, message
- created_at, updated_at

### 2. quote_requests
- id (AI, PK)
- name, company_name, email, phone
- service_type, project_description
- budget, timeline, quantity, delivery_date
- created_at, updated_at

### 3. pcb_design_enquiries
- id (AI, PK)
- name, company_name, email, phone
- pcb_type, board_layers, dimensions, quantity
- project_description, completion_date
- created_at, updated_at

### 4. component_enquiries
- id (AI, PK)
- name, company_name, email, phone
- component_type, quantity
- bom_details, project_description
- created_at, updated_at

### 5. uploaded_files
- id (AI, PK)
- enquiry_type (contact/quote/pcb/component)
- enquiry_id (FK to respective table)
- original_filename, stored_filename, file_path
- file_extension, mime_type, file_size
- created_at

## API Endpoints

### Base URL (Local)
```
http://localhost:8000/api
```

### Base URL (Production)
```
https://axovate.in/api
```

---

### 1. Health Check
**GET** `/api/health.php`

Returns system status and database connection.

**Response:**
```json
{
  "success": true,
  "message": "API is running",
  "data": {
    "php_version": "8.x.x",
    "api_status": "online",
    "timestamp": "2026-12-30 14:30:00",
    "database": {
      "connected": true,
      "name": "axovate",
      "host": "localhost"
    },
    "extensions": {
      "pdo": true,
      "pdo_mysql": true,
      "fileinfo": true,
      "zip": true
    }
  }
}
```

---

### 2. Contact Enquiry
**POST** `/api/contact.php`

**Content-Type:** `multipart/form-data`

**Fields:**
- `name` (required) - Full name
- `company_name` (optional) - Company name
- `email` (required) - Email address
- `phone` (required) - 10-digit mobile number
- `subject` (required) - Subject line
- `message` (required) - Message content (min 10 chars)
- `attachment` (optional) - File upload

**Success Response (200):**
```json
{
  "success": true,
  "message": "Your message has been sent successfully. We will get back to you soon.",
  "data": {
    "id": 1,
    "has_attachment": true
  }
}
```

**Validation Error (422):**
```json
{
  "success": false,
  "message": "Please check the submitted fields.",
  "errors": {
    "email": "Email must be a valid email address.",
    "phone": "Phone number must be a valid 10-digit number."
  }
}
```

---

### 3. Quote Request
**POST** `/api/quote.php`

**Content-Type:** `multipart/form-data`

**Fields:**
- `name` (required) - Full name
- `company` (optional) - Company/organization
- `email` (required) - Email address
- `phone` (required) - 10-digit mobile number
- `category` (required) - Enquiry category (Project Development/PCB Design/Component Procurement/Student / Institution Support)
- `quantity` (optional) - Estimated quantity
- `description` (required) - Project description (min 10 chars)
- `delivery_date` (optional) - Required delivery date
- `attachment` (optional) - File upload

**Success Response (200):**
```json
{
  "success": true,
  "message": "Your enquiry has been submitted successfully. Our team will review and contact you.",
  "data": {
    "id": 2,
    "has_attachment": false
  }
}
```

---

### 4. PCB Design Enquiry
**POST** `/api/pcb-design.php`

**Content-Type:** `multipart/form-data`

**Fields:**
- `name` (required) - Full name
- `company` (optional) - Company name
- `email` (required) - Email address
- `phone` (required) - 10-digit mobile number
- `layers` (required) - PCB layers (2/4/6/Not sure)
- `dimensions` (optional) - Board dimensions
- `description` (required) - Project description (min 10 chars)
- `completion_date` (optional) - Expected completion date
- `attachment` (optional) - File upload

**Success Response (200):**
```json
{
  "success": true,
  "message": "Your PCB design enquiry has been submitted successfully. Our team will review and contact you.",
  "data": {
    "id": 3,
    "has_attachment": true
  }
}
```

---

### 5. Component Procurement Enquiry
**POST** `/api/components.php`

**Content-Type:** `multipart/form-data`

**Fields:**
- `name` (required) - Full name
- `company` (optional) - Company name
- `email` (required) - Email address
- `phone` (required) - 10-digit mobile number
- `description` (optional) - Notes/BOM details
- `attachment` (required) - BOM file upload

**Success Response (200):**
```json
{
  "success": true,
  "message": "Your BOM has been uploaded successfully. Our team will review and contact you with a quotation.",
  "data": {
    "id": 4,
    "has_attachment": true
  }
}
```

---

## File Upload Configuration

### Allowed File Types

**Component Procurement (docs only):**
- PDF, XLS, XLSX, CSV, ZIP, TXT

**PCB Design / Quote (docs + Gerber):**
- PDF, XLS, XLSX, CSV, ZIP, TXT, XML
- GBR, GTL, GBL, GTM, GTO, GTP, GBS, GTS, GBO, GM1, GM2, DRL

### ZIP Content Inspection
- Executable files (.exe, .dll, .php, .sh, etc.) are blocked
- Only allowed file types are accepted inside ZIPs
- macOS metadata files are ignored

### Security
- File size limit: 10 MB
- MIME type validation using Fileinfo
- Unique server-side filenames
- PHP execution disabled in upload directory

---

## Environment Configuration

Edit `.env` file:

```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=axovate
DB_USER=root
DB_PASS=

API_BASE_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5500
ALLOWED_ORIGINS=http://localhost:5500,http://127.0.0.1:5500

MAX_UPLOAD_SIZE=10485760
UPLOAD_DIR=../storage/uploads
```

---

## PHP Installation (Windows)

### Option 1: XAMPP (Recommended)

1. Download XAMPP from https://www.apachefriends.org/
2. Install XAMPP
3. Start Apache and MySQL from XAMPP Control Panel
4. Place `backend` folder in `C:\xampp\htdocs\axovate\backend`
5. Access at `http://localhost/axovate/backend/api/health.php`

### Option 2: Standalone PHP

1. Download PHP for Windows from https://windows.php.net/download/
2. Extract to `C:\php`
3. Add `C:\php` to system PATH
4. Download MySQL Community Server from https://dev.mysql.com/downloads/mysql/
5. Install and start MySQL
6. Verify: `php -v` and `mysql --version`

---

## Starting the Backend

### Standalone PHP Server
```bash
cd C:\Axovate\Axovate\backend
php -S localhost:8000
```

### XAMPP
Place backend in `htdocs` and access via Apache.

---

## Frontend Integration

The frontend forms now use the API via `api-integration.js`:

- **Contact form** → `/api/contact.php`
- **Quote form** → `/api/quote.php`
- **PCB Design form** → `/api/pcb-design.php`
- **Component Procurement form** → `/api/components.php`

To update API base URL for production, edit `api-integration.js`:

```javascript
const API_BASE_URL = 'https://axovate.in/api';
```

---

## Security Features

- PDO prepared statements (SQL injection prevention)
- Input validation and sanitization
- File extension and MIME type validation
- ZIP content inspection
- Executable file blocking
- CORS configuration
- Security headers (X-Frame-Options, X-XSS-Protection, etc.)
- PHP execution blocked in upload directory
- Error logging without exposing sensitive data

---

## Postman Collection

### Contact Form Test
```
POST http://localhost:8000/api/contact.php
Content-Type: multipart/form-data

Body (form-data):
name: John Doe
company_name: ABC Corp
email: john@example.com
phone: 9876543210
subject: Project Inquiry
message: I would like to discuss a project.
attachment: (upload a PDF file)
```

### Quote Form Test
```
POST http://localhost:8000/api/quote.php
Content-Type: multipart/form-data

Body (form-data):
name: Jane Smith
company: XYZ Electronics
email: jane@example.com
phone: 8765432109
category: PCB Design
quantity: 100
description: Need 4-layer PCB design for IoT device
delivery_date: 2026-03-30
```

### PCB Design Test
```
POST http://localhost:8000/api/pcb-design.php
Content-Type: multipart/form-data

Body (form-data):
name: Robert Johnson
company: Tech Solutions
email: robert@example.com
phone: 7654321098
layers: 4
dimensions: 100mm x 80mm
description: 4-layer PCB with ESP32 and sensors
completion_date: 2026-04-15
attachment: (upload ZIP with Gerber files)
```

### Component Procurement Test
```
POST http://localhost:8000/api/components.php
Content-Type: multipart/form-data

Body (form-data):
name: Sarah Williams
company: Components Inc
email: sarah@example.com
phone: 6543210987
description: Need BOM for ESP32-based project
attachment: (upload BOM Excel file)
```

---

## Production Deployment

### Requirements
- PHP 7.4+ with PDO, PDO_MYSQL, Fileinfo, Zip extensions
- MySQL 5.7+ or MariaDB 10.3+
- SSL/HTTPS certificate
- Write permissions for `storage/uploads` and `logs` directories

### Steps
1. Upload `backend` folder to PHP hosting
2. Configure `.env` with production database credentials
3. Set `ALLOWED_ORIGINS=https://axovate.in`
4. Set `APP_ENV=production` and `APP_DEBUG=false`
5. Ensure MySQL database exists or will be auto-created
6. Update frontend `api-integration.js` with production API URL
7. Test health endpoint: `https://axovate.in/api/health.php`

---

## Testing Checklist

- [ ] PHP version 7.4+ installed
- [ ] Required extensions enabled (pdo, pdo_mysql, fileinfo, zip)
- [ ] MySQL running and accessible
- [ ] Database auto-creation works
- [ ] All 5 tables created successfully
- [ ] Health endpoint returns 200 OK
- [ ] Contact form submission works
- [ ] Quote form submission works
- [ ] PCB form submission works
- [ ] Component form submission works
- [ ] File uploads accepted for valid formats
- [ ] Invalid file types rejected
- [ ] Oversized files rejected
- [ ] ZIP content inspection works
- [ ] Validation errors display correctly
- [ ] Mobile forms submit successfully
- [ ] CORS headers configured correctly
- [ ] Security headers present
- [ ] Error logging functional
