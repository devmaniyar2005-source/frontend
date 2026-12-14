<?php
// =========================================================================
// Database Configuration: 'mysql' (Recommended for Business) or 'sqlite'
// =========================================================================
$db_driver = 'mysql';

$mysql_host = 'localhost';
$mysql_port = '3306';
$mysql_db   = 'customer_crm_pro';
$mysql_user = 'root';
$mysql_pass = '';

try {
    if ($db_driver === 'mysql') {
        // Connect to MySQL server and auto-create database if missing
        $pdoInit = new PDO("mysql:host=$mysql_host;port=$mysql_port;charset=utf8mb4", $mysql_user, $mysql_pass);
        $pdoInit->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdoInit->exec("CREATE DATABASE IF NOT EXISTS `$mysql_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        $pdo = new PDO("mysql:host=$mysql_host;port=$mysql_port;dbname=$mysql_db;charset=utf8mb4", $mysql_user, $mysql_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $AUTO_INC = "INT AUTO_INCREMENT PRIMARY KEY";
        $DT_NOW   = "DATETIME DEFAULT CURRENT_TIMESTAMP";
    } else {
        $db_path = __DIR__ . '/../crm_pro.db';
        $pdo = new PDO("sqlite:" . $db_path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec("PRAGMA foreign_keys = ON;");

        $AUTO_INC = "INTEGER PRIMARY KEY AUTOINCREMENT";
        $DT_NOW   = "DATETIME DEFAULT CURRENT_TIMESTAMP";
    }

    // 1. Company Settings (White-label branding & GST info)
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        id $AUTO_INC,
        company_name VARCHAR(150) NOT NULL DEFAULT 'ClientFlow CRM Pro',
        company_gst VARCHAR(40) DEFAULT '',
        company_email VARCHAR(120) DEFAULT 'billing@clientflow.in',
        company_phone VARCHAR(30) DEFAULT '+91 98765 00000',
        company_address TEXT,
        invoice_terms TEXT
    )");

    // 2. Employees
    $pdo->exec("CREATE TABLE IF NOT EXISTS employees (
        id $AUTO_INC,
        emp_code VARCHAR(30) NOT NULL UNIQUE,
        full_name VARCHAR(100) NOT NULL,
        designation VARCHAR(100) NOT NULL,
        department VARCHAR(80) NOT NULL,
        email VARCHAR(120) NOT NULL UNIQUE,
        phone VARCHAR(30) NOT NULL,
        ext VARCHAR(20) DEFAULT '',
        status VARCHAR(20) DEFAULT 'Active',
        joined_date VARCHAR(20) DEFAULT '',
        created_at $DT_NOW
    )");

    // 3. Users (Authentication & RBAC + Forced Password Change)
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id $AUTO_INC,
        username VARCHAR(60) NOT NULL UNIQUE,
        email VARCHAR(120) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        role VARCHAR(20) NOT NULL DEFAULT 'Employee',
        employee_id INT DEFAULT NULL,
        status VARCHAR(20) DEFAULT 'Active',
        must_change_password TINYINT(1) DEFAULT 1,
        last_login DATETIME DEFAULT NULL,
        created_at $DT_NOW,
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL
    )");

    // 4. Customers + Lead Pipeline Stage
    $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
        id $AUTO_INC,
        full_name VARCHAR(100) NOT NULL,
        email VARCHAR(120) NOT NULL UNIQUE,
        phone VARCHAR(30) NOT NULL,
        ext VARCHAR(20) DEFAULT '',
        company VARCHAR(150) DEFAULT '',
        industry VARCHAR(80) DEFAULT 'Technology',
        city VARCHAR(80) DEFAULT '',
        gst_number VARCHAR(40) DEFAULT '',
        website VARCHAR(150) DEFAULT '',
        assigned_employee_id INT DEFAULT NULL,
        status VARCHAR(20) DEFAULT 'Active',
        pipeline_stage VARCHAR(25) DEFAULT 'New',
        deal_value DECIMAL(12,2) DEFAULT 0.00,
        total_spent DECIMAL(12,2) DEFAULT 0.00,
        created_at $DT_NOW,
        FOREIGN KEY (assigned_employee_id) REFERENCES employees(id) ON DELETE SET NULL
    )");

    // 5. Company Key Persons
    $pdo->exec("CREATE TABLE IF NOT EXISTS key_persons (
        id $AUTO_INC,
        customer_id INT NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        designation VARCHAR(100) NOT NULL,
        department VARCHAR(80) DEFAULT '',
        email VARCHAR(120) NOT NULL,
        phone VARCHAR(30) NOT NULL,
        ext VARCHAR(20) DEFAULT '',
        is_primary TINYINT(1) DEFAULT 0,
        notes TEXT,
        created_at $DT_NOW,
        FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
    )");

    // 6. Follow-ups & Interactions
    $pdo->exec("CREATE TABLE IF NOT EXISTS interactions (
        id $AUTO_INC,
        customer_id INT NOT NULL,
        employee_id INT DEFAULT NULL,
        interaction_type VARCHAR(30) DEFAULT 'Call',
        subject VARCHAR(150) NOT NULL,
        notes TEXT,
        follow_up_date VARCHAR(20) DEFAULT '',
        status VARCHAR(20) DEFAULT 'Scheduled',
        created_at $DT_NOW,
        FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL
    )");

    // 7. Quotations & GST Invoices
    $pdo->exec("CREATE TABLE IF NOT EXISTS invoices (
        id $AUTO_INC,
        doc_number VARCHAR(40) NOT NULL UNIQUE,
        doc_type VARCHAR(20) NOT NULL DEFAULT 'Invoice',
        customer_id INT NOT NULL,
        employee_id INT DEFAULT NULL,
        issue_date VARCHAR(20) NOT NULL,
        due_date VARCHAR(20) DEFAULT '',
        gst_type VARCHAR(20) DEFAULT 'CGST_SGST',
        gst_rate DECIMAL(5,2) DEFAULT 18.00,
        subtotal DECIMAL(12,2) DEFAULT 0.00,
        tax_amount DECIMAL(12,2) DEFAULT 0.00,
        grand_total DECIMAL(12,2) DEFAULT 0.00,
        status VARCHAR(20) DEFAULT 'Unpaid',
        notes TEXT,
        created_at $DT_NOW,
        FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS invoice_items (
        id $AUTO_INC,
        invoice_id INT NOT NULL,
        description VARCHAR(200) NOT NULL,
        qty DECIMAL(10,2) DEFAULT 1.00,
        unit_price DECIMAL(12,2) DEFAULT 0.00,
        line_total DECIMAL(12,2) DEFAULT 0.00,
        FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
    )");

    // 8. Email & WhatsApp Templates
    $pdo->exec("CREATE TABLE IF NOT EXISTS message_templates (
        id $AUTO_INC,
        name VARCHAR(100) NOT NULL,
        channel VARCHAR(20) DEFAULT 'Both',
        subject VARCHAR(150) DEFAULT '',
        body TEXT NOT NULL,
        created_at $DT_NOW
    )");

    // 9. Password Reset Tokens
    $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id $AUTO_INC,
        user_id INT NOT NULL,
        token VARCHAR(128) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        used TINYINT(1) DEFAULT 0,
        created_at $DT_NOW,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");

    // 10. Security Audit Logs
    $pdo->exec("CREATE TABLE IF NOT EXISTS audit_logs (
        id $AUTO_INC,
        user_id INT DEFAULT NULL,
        user_name VARCHAR(100) NOT NULL,
        user_role VARCHAR(30) NOT NULL,
        action VARCHAR(60) NOT NULL,
        target VARCHAR(120) DEFAULT '',
        details TEXT,
        ip_address VARCHAR(45) DEFAULT '',
        created_at $DT_NOW
    )");

    // 11. Login Attempts (Brute-Force Protection)
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id $AUTO_INC,
        identifier VARCHAR(120) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        success TINYINT(1) DEFAULT 0,
        attempted_at $DT_NOW
    )");

    // ==================== SEED INITIAL DATA ====================
    if ((int)$pdo->query("SELECT COUNT(*) FROM settings")->fetchColumn() === 0) {
        $pdo->prepare("INSERT INTO settings (company_name, company_gst, company_email, company_phone, company_address, invoice_terms) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([
                'ClientFlow Solutions Pvt. Ltd.',
                '24AABCC1234D1Z5',
                'billing@clientflow.in',
                '+91 98250 00100',
                '303 Business Hub, 150 Feet Ring Road, Rajkot, Gujarat - 360005',
                '1. Payment due within 15 days of invoice date. 2. Subject to Rajkot jurisdiction.'
            ]);
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn() === 0) {
        $empStmt = $pdo->prepare("INSERT INTO employees (emp_code, full_name, designation, department, email, phone, ext, status, joined_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ([
            ['EMP-101', 'Karan Joshi', 'Senior Account Manager', 'Account Management', 'karan.joshi@clientflow.in', '+91 98250 11223', '101', 'Active', '2024-03-15'],
            ['EMP-102', 'Neha Desai', 'Business Development Lead', 'Sales', 'neha.desai@clientflow.in', '+91 98250 44556', '104', 'Active', '2024-07-01'],
            ['EMP-103', 'Vikram Jadeja', 'Client Support Specialist', 'Customer Support', 'vikram.jadeja@clientflow.in', '+91 98250 77889', '205', 'Active', '2025-01-10']
        ] as $row) { $empStmt->execute($row); }
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() === 0) {
        $userStmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, role, employee_id, status, must_change_password) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $userStmt->execute(['admin', 'admin@clientflow.in', password_hash('Admin@123', PASSWORD_DEFAULT), 'System Administrator', 'Admin', null, 'Active', 1]);
        $userStmt->execute(['karan.joshi', 'karan.joshi@clientflow.in', password_hash('Emp@1234', PASSWORD_DEFAULT), 'Karan Joshi', 'Employee', 1, 'Active', 1]);
        $userStmt->execute(['neha.desai', 'neha.desai@clientflow.in', password_hash('Emp@1234', PASSWORD_DEFAULT), 'Neha Desai', 'Employee', 2, 'Active', 1]);
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn() === 0) {
        $custStmt = $pdo->prepare("INSERT INTO customers (full_name, email, phone, ext, company, industry, city, gst_number, website, assigned_employee_id, status, pipeline_stage, deal_value, total_spent) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ([
            ['Aarav Patel', 'info@techspark.in', '+91 98765 43210', '301', 'TechSpark Solutions Pvt. Ltd.', 'IT & Software', 'Ahmedabad', '24AABCT1234F1Z5', 'https://techspark.in', 1, 'Active', 'Won', 150000, 145000],
            ['Priya Sharma', 'hello@designhub.co', '+91 91234 56789', '402', 'DesignHub Creative Studio', 'Design & Media', 'Mumbai', '27AABCD5678G1Z2', 'https://designhub.co', 2, 'VIP', 'Won', 350000, 325000],
            ['Rohan Mehta', 'contact@cloudnine.io', '+91 99887 76655', '110', 'CloudNine Logistics', 'Supply Chain', 'Rajkot', '24AAACC9012H1Z8', 'https://cloudnine.io', 1, 'Lead', 'Proposal', 85000, 28500],
            ['Sneha Kulkarni', 'sales@apexmfg.in', '+91 97654 32109', '512', 'Apex Precision Industries', 'Manufacturing', 'Pune', '27AAECA3456K1Z1', 'https://apexmfg.in', 2, 'Lead', 'Contacted', 220000, 0],
            ['Devansh Trivedi', 'devansh@shreejitrading.in', '+91 98980 55443', '102', 'Shreeji Trading Co.', 'Wholesale', 'Surat', '24AAACS7890M1Z4', 'https://shreejitrading.in', 1, 'Lead', 'New', 65000, 0]
        ] as $row) { $custStmt->execute($row); }
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM key_persons")->fetchColumn() === 0) {
        $kpStmt = $pdo->prepare("INSERT INTO key_persons (customer_id, full_name, designation, department, email, phone, ext, is_primary, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ([
            [1, 'Aarav Patel', 'CEO', 'Executive', 'aarav@techspark.in', '+91 98765 43210', '301', 1, 'Primary decision maker for annual retainers.'],
            [1, 'Siddharth Nair', 'CTO', 'Engineering', 'siddharth@techspark.in', '+91 98765 43219', '305', 0, 'Handles API & technical sign-off.'],
            [2, 'Priya Sharma', 'Managing Director', 'Leadership', 'priya@designhub.co', '+91 91234 56789', '402', 1, 'Prefers WhatsApp before 11 AM.'],
            [3, 'Rohan Mehta', 'Operations Head', 'Operations', 'rohan@cloudnine.io', '+91 99887 76655', '110', 1, 'Reviewing proposal & pricing.']
        ] as $row) { $kpStmt->execute($row); }
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM interactions")->fetchColumn() === 0) {
        $intStmt = $pdo->prepare("INSERT INTO interactions (customer_id, employee_id, interaction_type, subject, notes, follow_up_date, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ([
            [1, 1, 'Meeting', 'Annual AMC Renewal Call', 'Confirm Q4 retainer upgrade with Aarav.', date('Y-m-d'), 'Scheduled'],
            [3, 1, 'Call', 'Proposal Follow-up', 'Check if Rohan reviewed the quotation.', date('Y-m-d'), 'Pending'],
            [2, 2, 'Call', 'VIP Quarterly Review', 'Discuss phase-2 deliverables with Priya.', date('Y-m-d', strtotime('+2 days')), 'Scheduled'],
            [4, 2, 'Demo', 'Product Walkthrough', 'Live demo scheduled with Sneha.', date('Y-m-d', strtotime('-1 days')), 'Pending']
        ] as $row) { $intStmt->execute($row); }
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM message_templates")->fetchColumn() === 0) {
        $tplStmt = $pdo->prepare("INSERT INTO message_templates (name, channel, subject, body) VALUES (?, ?, ?, ?)");
        foreach ([
            ['Welcome & Intro', 'Both', 'Welcome to ClientFlow Solutions!', "Hello {{name}},\n\nThank you for connecting with us regarding {{company}}. We would love to understand your requirements and share a tailored plan.\n\nBest regards,\nTeam ClientFlow"],
            ['Proposal Follow-up', 'Both', 'Following up on our proposal for {{company}}', "Hi {{name}},\n\nJust checking in regarding the quotation we shared for {{company}}. Please let us know if you have any questions or would like to schedule a quick call."],
            ['Payment Reminder', 'Both', 'Friendly Payment Reminder - {{company}}', "Dear {{name}},\n\nThis is a gentle reminder regarding the pending GST invoice for {{company}}. Kindly process the payment at your earliest convenience. Thank you!"]
        ] as $row) { $tplStmt->execute($row); }
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM invoices")->fetchColumn() === 0) {
        $invStmt = $pdo->prepare("INSERT INTO invoices (doc_number, doc_type, customer_id, employee_id, issue_date, due_date, gst_type, gst_rate, subtotal, tax_amount, grand_total, status, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $invStmt->execute(['INV-2026-1001', 'Invoice', 1, 1, date('Y-m-d', strtotime('-20 days')), date('Y-m-d', strtotime('-5 days')), 'CGST_SGST', 18.00, 100000, 18000, 118000, 'Paid', 'Annual CRM Setup & Support', date('Y-m-d H:i:s', strtotime('-20 days'))]);
        $inv1 = (int)$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO invoice_items (invoice_id, description, qty, unit_price, line_total) VALUES (?, ?, ?, ?, ?)")->execute([$inv1, 'Enterprise CRM Setup & Deployment', 1, 75000, 75000]);
        $pdo->prepare("INSERT INTO invoice_items (invoice_id, description, qty, unit_price, line_total) VALUES (?, ?, ?, ?, ?)")->execute([$inv1, 'Annual Maintenance Contract (AMC)', 1, 25000, 25000]);

        $invStmt->execute(['QTN-2026-1002', 'Quotation', 3, 1, date('Y-m-d'), date('Y-m-d', strtotime('+15 days')), 'CGST_SGST', 18.00, 72000, 12960, 84960, 'Sent', 'Valid for 15 days from issue date.', date('Y-m-d H:i:s')]);
        $inv2 = (int)$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO invoice_items (invoice_id, description, qty, unit_price, line_total) VALUES (?, ?, ?, ?, ?)")->execute([$inv2, 'Logistics CRM Module + Training', 1, 72000, 72000]);

        $invStmt->execute(['INV-2026-1003', 'Invoice', 2, 2, date('Y-m-d', strtotime('-45 days')), date('Y-m-d', strtotime('-30 days')), 'IGST', 18.00, 200000, 36000, 236000, 'Paid', 'Inter-state supply (IGST)', date('Y-m-d H:i:s', strtotime('-45 days'))]);
        $inv3 = (int)$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO invoice_items (invoice_id, description, qty, unit_price, line_total) VALUES (?, ?, ?, ?, ?)")->execute([$inv3, 'Custom Brand Portal & CRM Integration', 1, 200000, 200000]);
    }

} catch (PDOException $e) {
    die("<div style='font-family:sans-serif;max-width:600px;margin:40px auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;border-radius:12px;color:#991b1b;'>
        <h3 style='margin-top:0'>Database Connection Failed</h3>
        <p>" . htmlspecialchars($e->getMessage()) . "</p>
        <p style='font-size:13px;color:#7f1d1d;'>Make sure <strong>MySQL</strong> is started in XAMPP Control Panel (Port 3306), or switch <code>\$db_driver = 'sqlite';</code> in <code>config/db.php</code>.</p>
    </div>");
}

function getAppSettings(PDO $pdo): array {
    $row = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch();
    return $row ?: [
        'company_name' => 'ClientFlow CRM Pro',
        'company_gst' => '',
        'company_email' => '',
        'company_phone' => '',
        'company_address' => '',
        'invoice_terms' => ''
    ];
}
?>
