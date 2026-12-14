# ClientFlow CRM Pro (v4 — Production & Commercial Edition)

A modular, offline-ready, security-hardened CRM built with **PHP 8 (PDO)**, **MySQL** (auto-setup on XAMPP + SQLite fallback), and **100% local CSS/JS** (zero external CDNs).

## All Upgrades Included in v4
### Step 1: Security Hardening
- **CSRF Protection**: Token verified on every POST form and delete action.
- **No Demo Passwords on Login Page + Forced First-Login Password Change**: Users must set a strong new password on their first login.
- **Public Registration Removed**: Only Admins can create staff accounts in `users.php`.
- **Strict Input Validation**: Validates Email, Phone (10-15 digits), 15-char Indian GSTIN, URLs, and whitelisted Status/Pipeline enums.
- **Brute-Force Protection**: 5-attempt / 15-minute lockout, 8+ char strong password policy, 15-minute idle timeout, and `.htaccess` shielding for `config/` and DB files.

### Step 2: Solid Architecture
- **MySQL Default**: Auto-creates `customer_crm_pro` database and tables automatically on XAMPP (`localhost:3306`, user `root`, empty password). Switch to SQLite anytime with 1 line in `config/db.php`.
- **Modular Multi-Page Codebase**: Split cleanly into `dashboard.php`, `customers.php`, `pipeline.php`, `invoices.php`, `print_document.php`, `followups.php`, `key_persons.php`, `employees.php`, `templates.php`, `users.php`, `security.php`, `settings.php`, `includes/`, and `config/`.
- **Pagination, Sorting & Filters**: Server-side pagination, sortable columns, and multi-filter search.
- **Employee Data Scoping**: Employees only see their own assigned customers, key persons, pipeline leads, invoices, and follow-ups.
- **Forgot Password & Backup/Restore**: 30-minute secure reset token (`forgot_password.php`) + full JSON Database Backup & Restore (`security.php`).
- **100% Local CSS/JS**: Removed Tailwind/Bootstrap/FontAwesome CDNs so the CRM runs offline and loads instantaneously.

### Step 3: Sellable Business Features
1. **Analytics Dashboard**: 6-month Paid Revenue bar chart, Leads vs Won conversion rate, Active Pipeline Value, and Today's/Overdue Follow-ups.
2. **WhatsApp Click-to-Chat & Email Templates**: Reusable templates with `{{name}}` and `{{company}}` placeholders.
3. **Kanban Lead Pipeline**: Visual `New → Contacted → Proposal → Won / Lost` board with deal values.
4. **Quotations & GST Invoices PDF**: Auto-calculates CGST+SGST or IGST with clean Print / Save-as-PDF layout (`print_document.php`).
5. **Follow-up Reminders**: Overdue/Today alerts with one-click WhatsApp & Email reminders.
6. **Bulk Excel/CSV Import**: Upload Excel-exported `.csv` files with downloadable sample template and validation.
7. **White-Label Company Settings**: Customize Company Name, GSTIN, Address, and Invoice Terms.

## Initial Bootstrap Credentials (Change on First Login)
*(Removed from login page for security — use these once, then set your permanent password)*
- **Admin**: `admin@clientflow.in` / `Admin@123`
- **Employee (Karan)**: `karan.joshi@clientflow.in` / `Emp@1234`
- **Employee (Neha)**: `neha.desai@clientflow.in` / `Emp@1234`

## How to Run on XAMPP
1. Ensure both **Apache** and **MySQL** are started (green) in XAMPP Control Panel.
2. Extract `customer-crm-pro` into your XAMPP `htdocs` folder so `index.php` and `login.php` are directly inside `htdocs\customer-crm-pro\`.
3. Open `http://localhost:81/customer-crm-pro/index.php` in your browser.
