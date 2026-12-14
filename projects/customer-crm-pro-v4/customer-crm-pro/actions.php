<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

function go($page, $msg, $type = 'success') {
    header("Location: $page?msg=" . urlencode($msg) . "&type=" . urlencode($type));
    exit;
}

// ==================== GET ACTIONS (CSV Exports, Sample CSV, Backup) ====================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $act = $_GET['action'] ?? '';

    if ($act === 'sample_csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=sample_customers_import.csv');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['full_name', 'email', 'phone', 'company', 'industry', 'city', 'gst_number', 'status', 'pipeline_stage', 'deal_value']);
        fputcsv($out, ['Rahul Verma', 'rahul@vermaexports.in', '+91 98250 12345', 'Verma Exports Pvt Ltd', 'Trading', 'Rajkot', '24AAACV1234F1Z2', 'Lead', 'New', '75000']);
        fclose($out);
        exit;
    }

    if ($act === 'export') {
        $entity = $_GET['entity'] ?? 'customers';
        if (in_array($entity, ['employees', 'audit_logs'], true)) requireAdmin();
        logAudit($pdo, 'CSV_EXPORT', ucfirst($entity), "Exported $entity CSV.");

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $entity . '_' . date('Y-m-d') . '.csv');
        $out = fopen('php://output', 'w');

        if ($entity === 'employees') {
            fputcsv($out, ['ID','Emp Code','Name','Designation','Department','Email','Phone','Ext','Status','Joined']);
            $q = $pdo->query("SELECT id,emp_code,full_name,designation,department,email,phone,ext,status,joined_date FROM employees ORDER BY id DESC");
        } elseif ($entity === 'key_persons') {
            fputcsv($out, ['ID','Company','Name','Designation','Dept','Email','Phone','Ext','Primary','Notes']);
            $sql = "SELECT kp.id,c.company,kp.full_name,kp.designation,kp.department,kp.email,kp.phone,kp.ext,kp.is_primary,kp.notes FROM key_persons kp LEFT JOIN customers c ON kp.customer_id=c.id";
            if (!isAdmin()) $sql .= " WHERE c.assigned_employee_id=" . currentEmployeeId();
            $q = $pdo->query($sql . " ORDER BY kp.id DESC");
        } elseif ($entity === 'audit_logs') {
            fputcsv($out, ['ID','Timestamp','User','Role','Action','Target','Details','IP']);
            $q = $pdo->query("SELECT id,created_at,user_name,user_role,action,target,details,ip_address FROM audit_logs ORDER BY id DESC");
        } else {
            fputcsv($out, ['ID','Name','Company','Industry','City','GSTIN','Email','Phone','Ext','Stage','Deal Value','Status','Total Spent']);
            $sql = "SELECT id,full_name,company,industry,city,gst_number,email,phone,ext,pipeline_stage,deal_value,status,total_spent FROM customers";
            if (!isAdmin()) $sql .= " WHERE assigned_employee_id=" . currentEmployeeId();
            $q = $pdo->query($sql . " ORDER BY id DESC");
        }
        while ($row = $q->fetch(PDO::FETCH_NUM)) fputcsv($out, $row);
        fclose($out);
        exit;
    }

    if ($act === 'download_backup') {
        requireAdmin('security.php');
        $tables = ['settings', 'employees', 'customers', 'key_persons', 'interactions', 'invoices', 'invoice_items', 'message_templates'];
        $backup = ['generated_at' => date('Y-m-d H:i:s'), 'version' => '4.0', 'tables' => []];
        foreach ($tables as $t) {
            $backup['tables'][$t] = $pdo->query("SELECT * FROM $t")->fetchAll();
        }
        logAudit($pdo, 'BACKUP_DOWNLOAD', 'Database', 'Downloaded full JSON database backup.');
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename=clientflow_backup_' . date('Y-m-d_His') . '.json');
        echo json_encode($backup, JSON_PRETTY_PRINT);
        exit;
    }

    header("Location: dashboard.php");
    exit;
}

// ==================== POST ACTIONS (Mandatory CSRF Check) ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        logAudit($pdo, 'CSRF_BLOCKED', $action, 'Blocked POST request due to invalid CSRF token.');
        go('dashboard.php', 'Security error: Invalid CSRF token. Please refresh and try again.', 'danger');
    }

    try {
        // ---------- CUSTOMERS ----------
        if ($action === 'add_customer' || $action === 'edit_customer') {
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $gst   = strtoupper(trim($_POST['gst_number'] ?? ''));
            $web   = trim($_POST['website'] ?? '');
            $status = validateEnum($_POST['status'] ?? '', ['Active','VIP','Lead','Inactive'], 'Active');
            $stage  = validateEnum($_POST['pipeline_stage'] ?? '', ['New','Contacted','Proposal','Won','Lost'], 'New');

            if (!validateEmail($email)) go('customers.php', 'Invalid email address format.', 'danger');
            if (!validatePhone($phone)) go('customers.php', 'Invalid phone number (must be 10–15 digits).', 'danger');
            if (!validateGst($gst)) go('customers.php', 'Invalid Indian GSTIN format (e.g. 24AABCT1234F1Z5).', 'danger');
            if (!validateUrl($web)) go('customers.php', 'Invalid website URL (include https://).', 'danger');

            $empId = isAdmin() ? (!empty($_POST['assigned_employee_id']) ? (int)$_POST['assigned_employee_id'] : null) : currentEmployeeId();
            $company = trim($_POST['company'] ?? '');

            if ($action === 'add_customer') {
                $stmt = $pdo->prepare("INSERT INTO customers (full_name,email,phone,ext,company,industry,city,gst_number,website,assigned_employee_id,status,pipeline_stage,deal_value,total_spent) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([trim($_POST['full_name']), $email, $phone, trim($_POST['ext'] ?? ''), $company, trim($_POST['industry'] ?? ''), trim($_POST['city'] ?? ''), $gst, $web, $empId, $status, $stage, max(0,(float)$_POST['deal_value']), max(0,(float)$_POST['total_spent'])]);
                logAudit($pdo, 'ADD_CUSTOMER', $company, 'Created customer.');
                go('customers.php', 'Customer added successfully!');
            } else {
                $id = (int)$_POST['id'];
                if (!isAdmin()) {
                    $chk = $pdo->prepare("SELECT assigned_employee_id FROM customers WHERE id = ?");
                    $chk->execute([$id]);
                    if ((int)$chk->fetchColumn() !== currentEmployeeId()) go('customers.php', 'Access denied for this customer.', 'danger');
                }
                $stmt = $pdo->prepare("UPDATE customers SET full_name=?,email=?,phone=?,ext=?,company=?,industry=?,city=?,gst_number=?,website=?,assigned_employee_id=?,status=?,pipeline_stage=?,deal_value=?,total_spent=? WHERE id=?");
                $stmt->execute([trim($_POST['full_name']), $email, $phone, trim($_POST['ext'] ?? ''), $company, trim($_POST['industry'] ?? ''), trim($_POST['city'] ?? ''), $gst, $web, $empId, $status, $stage, max(0,(float)$_POST['deal_value']), max(0,(float)$_POST['total_spent']), $id]);
                logAudit($pdo, 'EDIT_CUSTOMER', $company, "Updated customer #$id");
                go('customers.php', 'Customer updated successfully!', 'info');
            }
        }

        if ($action === 'delete_customer') {
            requireAdmin('customers.php');
            $id = (int)$_POST['id'];
            $pdo->prepare("DELETE FROM customers WHERE id = ?")->execute([$id]);
            logAudit($pdo, 'DELETE_CUSTOMER', "Customer #$id", 'Deleted customer.');
            go('customers.php', 'Customer deleted.', 'danger');
        }

        if ($action === 'move_pipeline') {
            $id = (int)$_POST['id'];
            $stage = validateEnum($_POST['pipeline_stage'] ?? '', ['New','Contacted','Proposal','Won','Lost'], 'New');
            if (!isAdmin()) {
                $chk = $pdo->prepare("SELECT assigned_employee_id FROM customers WHERE id = ?");
                $chk->execute([$id]);
                if ((int)$chk->fetchColumn() !== currentEmployeeId()) go('pipeline.php', 'Access denied.', 'danger');
            }
            $pdo->prepare("UPDATE customers SET pipeline_stage = ? WHERE id = ?")->execute([$stage, $id]);
            logAudit($pdo, 'PIPELINE_MOVE', "Customer #$id", "Moved deal stage to $stage.");
            go('pipeline.php', "Lead moved to $stage!");
        }

        if ($action === 'import_customers_csv') {
            if (empty($_FILES['csv_file']['tmp_name'])) go('customers.php', 'Please upload a valid CSV file.', 'danger');
            $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
            $header = fgetcsv($handle);
            $added = 0; $skipped = 0;
            $empId = isAdmin() ? null : currentEmployeeId();
            $ins = $pdo->prepare("INSERT INTO customers (full_name,email,phone,company,industry,city,gst_number,status,pipeline_stage,deal_value,assigned_employee_id) VALUES (?,?,?,?,?,?,?,?,?,?,?)");

            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 3) { $skipped++; continue; }
                $name  = trim($row[0] ?? '');
                $email = trim($row[1] ?? '');
                $phone = trim($row[2] ?? '');
                $comp  = trim($row[3] ?? '');
                $ind   = trim($row[4] ?? 'General');
                $city  = trim($row[5] ?? '');
                $gst   = strtoupper(trim($row[6] ?? ''));
                $st    = validateEnum(trim($row[7] ?? 'Lead'), ['Active','VIP','Lead','Inactive'], 'Lead');
                $stg   = validateEnum(trim($row[8] ?? 'New'), ['New','Contacted','Proposal','Won','Lost'], 'New');
                $val   = max(0, (float)($row[9] ?? 0));

                if ($name === '' || !validateEmail($email) || !validatePhone($phone) || !validateGst($gst)) {
                    $skipped++; continue;
                }
                try {
                    $ins->execute([$name, $email, $phone, $comp, $ind, $city, $gst, $st, $stg, $val, $empId]);
                    $added++;
                } catch (PDOException $e) { $skipped++; }
            }
            fclose($handle);
            logAudit($pdo, 'IMPORT_CSV', 'Customers', "Imported $added customers ($skipped skipped).");
            go('customers.php', "Bulk import complete: $added added, $skipped skipped (invalid/duplicate).", 'info');
        }

        // ---------- QUOTATIONS & GST INVOICES ----------
        if ($action === 'add_invoice') {
            $docType = validateEnum($_POST['doc_type'] ?? '', ['Invoice','Quotation'], 'Invoice');
            $gstType = validateEnum($_POST['gst_type'] ?? '', ['CGST_SGST','IGST'], 'CGST_SGST');
            $status  = validateEnum($_POST['status'] ?? '', ['Unpaid','Sent','Paid'], 'Unpaid');
            $gstRate = max(0, min(28, (float)($_POST['gst_rate'] ?? 18)));
            $custId  = (int)$_POST['customer_id'];

            $descs  = $_POST['item_desc'] ?? [];
            $qtys   = $_POST['item_qty'] ?? [];
            $prices = $_POST['item_price'] ?? [];
            $items  = [];
            $sub    = 0.0;
            for ($i = 0; $i < count($descs); $i++) {
                $d = trim($descs[$i] ?? '');
                $q = max(0.01, (float)($qtys[$i] ?? 1));
                $p = max(0, (float)($prices[$i] ?? 0));
                if ($d !== '') {
                    $lt = round($q * $p, 2);
                    $sub += $lt;
                    $items[] = [$d, $q, $p, $lt];
                }
            }
            if (empty($items)) go('invoices.php', 'Add at least one line item.', 'danger');

            $tax   = round($sub * ($gstRate / 100), 2);
            $grand = round($sub + $tax, 2);
            $prefix = $docType === 'Invoice' ? 'INV' : 'QTN';
            $docNum = $prefix . '-' . date('Y') . '-' . rand(1000, 9999);

            $stmt = $pdo->prepare("INSERT INTO invoices (doc_number,doc_type,customer_id,employee_id,issue_date,due_date,gst_type,gst_rate,subtotal,tax_amount,grand_total,status,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$docNum, $docType, $custId, currentEmployeeId() ?: null, $_POST['issue_date'], $_POST['due_date'] ?? '', $gstType, $gstRate, $sub, $tax, $grand, $status, trim($_POST['notes'] ?? '')]);
            $invId = (int)$pdo->lastInsertId();

            $itStmt = $pdo->prepare("INSERT INTO invoice_items (invoice_id,description,qty,unit_price,line_total) VALUES (?,?,?,?,?)");
            foreach ($items as $it) $itStmt->execute([$invId, $it[0], $it[1], $it[2], $it[3]]);

            logAudit($pdo, 'CREATE_' . strtoupper($docType), $docNum, "Total ₹$grand");
            go('invoices.php', "$docType $docNum created successfully!");
        }

        if ($action === 'mark_invoice_paid') {
            $id = (int)$_POST['id'];
            $pdo->prepare("UPDATE invoices SET status = 'Paid' WHERE id = ?")->execute([$id]);
            logAudit($pdo, 'INVOICE_PAID', "Invoice #$id", 'Marked GST invoice as Paid.');
            go('invoices.php', 'Invoice marked as Paid!');
        }

        if ($action === 'delete_invoice') {
            requireAdmin('invoices.php');
            $id = (int)$_POST['id'];
            $pdo->prepare("DELETE FROM invoices WHERE id = ?")->execute([$id]);
            logAudit($pdo, 'DELETE_INVOICE', "Invoice #$id", 'Deleted document.');
            go('invoices.php', 'Document deleted.', 'danger');
        }

        // ---------- KEY PERSONS ----------
        if ($action === 'add_key_person' || $action === 'edit_key_person') {
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            if (!validateEmail($email)) go('key_persons.php', 'Invalid email format.', 'danger');
            if (!validatePhone($phone)) go('key_persons.php', 'Invalid phone number.', 'danger');
            $isPrim = isset($_POST['is_primary']) ? 1 : 0;

            if ($action === 'add_key_person') {
                $pdo->prepare("INSERT INTO key_persons (customer_id,full_name,designation,department,email,phone,ext,is_primary,notes) VALUES (?,?,?,?,?,?,?,?,?)")
                    ->execute([(int)$_POST['customer_id'], trim($_POST['full_name']), trim($_POST['designation']), trim($_POST['department'] ?? ''), $email, $phone, trim($_POST['ext'] ?? ''), $isPrim, trim($_POST['notes'] ?? '')]);
                logAudit($pdo, 'ADD_KEY_PERSON', trim($_POST['full_name']), 'Added key person.');
                go('key_persons.php', 'Key person added!');
            } else {
                $id = (int)$_POST['id'];
                $pdo->prepare("UPDATE key_persons SET customer_id=?,full_name=?,designation=?,department=?,email=?,phone=?,ext=?,is_primary=?,notes=? WHERE id=?")
                    ->execute([(int)$_POST['customer_id'], trim($_POST['full_name']), trim($_POST['designation']), trim($_POST['department'] ?? ''), $email, $phone, trim($_POST['ext'] ?? ''), $isPrim, trim($_POST['notes'] ?? ''), $id]);
                logAudit($pdo, 'EDIT_KEY_PERSON', trim($_POST['full_name']), "Updated key person #$id");
                go('key_persons.php', 'Key person updated!', 'info');
            }
        }

        if ($action === 'delete_key_person') {
            requireAdmin('key_persons.php');
            $id = (int)$_POST['id'];
            $pdo->prepare("DELETE FROM key_persons WHERE id = ?")->execute([$id]);
            logAudit($pdo, 'DELETE_KEY_PERSON', "KeyPerson #$id", 'Deleted key person.');
            go('key_persons.php', 'Key person deleted.', 'danger');
        }

        // ---------- EMPLOYEES (Admin Only) ----------
        if ($action === 'add_employee' || $action === 'edit_employee') {
            requireAdmin('employees.php');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $status = validateEnum($_POST['status'] ?? '', ['Active','On Leave','Inactive'], 'Active');
            if (!validateEmail($email)) go('employees.php', 'Invalid employee email.', 'danger');
            if (!validatePhone($phone)) go('employees.php', 'Invalid employee phone.', 'danger');

            if ($action === 'add_employee') {
                $pdo->prepare("INSERT INTO employees (emp_code,full_name,designation,department,email,phone,ext,status,joined_date) VALUES (?,?,?,?,?,?,?,?,?)")
                    ->execute([trim($_POST['emp_code']), trim($_POST['full_name']), trim($_POST['designation']), trim($_POST['department']), $email, $phone, trim($_POST['ext'] ?? ''), $status, trim($_POST['joined_date'] ?? '')]);
                logAudit($pdo, 'ADD_EMPLOYEE', trim($_POST['full_name']), 'Added employee.');
                go('employees.php', 'Employee added!');
            } else {
                $id = (int)$_POST['id'];
                $pdo->prepare("UPDATE employees SET emp_code=?,full_name=?,designation=?,department=?,email=?,phone=?,ext=?,status=?,joined_date=? WHERE id=?")
                    ->execute([trim($_POST['emp_code']), trim($_POST['full_name']), trim($_POST['designation']), trim($_POST['department']), $email, $phone, trim($_POST['ext'] ?? ''), $status, trim($_POST['joined_date'] ?? ''), $id]);
                logAudit($pdo, 'EDIT_EMPLOYEE', trim($_POST['full_name']), "Updated employee #$id");
                go('employees.php', 'Employee updated!', 'info');
            }
        }

        if ($action === 'delete_employee') {
            requireAdmin('employees.php');
            $id = (int)$_POST['id'];
            $pdo->prepare("DELETE FROM employees WHERE id = ?")->execute([$id]);
            logAudit($pdo, 'DELETE_EMPLOYEE', "Employee #$id", 'Deleted employee.');
            go('employees.php', 'Employee removed.', 'danger');
        }

        // ---------- FOLLOW-UPS ----------
        if ($action === 'add_interaction') {
            $type   = validateEnum($_POST['interaction_type'] ?? '', ['Call','Meeting','WhatsApp','Email','Demo','Support'], 'Call');
            $status = validateEnum($_POST['status'] ?? '', ['Scheduled','Pending','Completed'], 'Scheduled');
            $empId  = isAdmin() ? (!empty($_POST['employee_id']) ? (int)$_POST['employee_id'] : null) : currentEmployeeId();
            $pdo->prepare("INSERT INTO interactions (customer_id,employee_id,interaction_type,subject,notes,follow_up_date,status) VALUES (?,?,?,?,?,?,?)")
                ->execute([(int)$_POST['customer_id'], $empId, $type, trim($_POST['subject']), trim($_POST['notes'] ?? ''), $_POST['follow_up_date'] ?? '', $status]);
            logAudit($pdo, 'ADD_FOLLOWUP', trim($_POST['subject']), "Scheduled $type follow-up.");
            go('followups.php', 'Follow-up reminder saved!');
        }

        if ($action === 'complete_interaction') {
            $id = (int)$_POST['id'];
            $pdo->prepare("UPDATE interactions SET status = 'Completed' WHERE id = ?")->execute([$id]);
            logAudit($pdo, 'COMPLETE_FOLLOWUP', "FollowUp #$id", 'Marked completed.');
            go('followups.php', 'Follow-up marked as Completed!', 'info');
        }

        if ($action === 'delete_interaction') {
            requireAdmin('followups.php');
            $id = (int)$_POST['id'];
            $pdo->prepare("DELETE FROM interactions WHERE id = ?")->execute([$id]);
            logAudit($pdo, 'DELETE_FOLLOWUP', "FollowUp #$id", 'Deleted follow-up.');
            go('followups.php', 'Follow-up deleted.', 'danger');
        }

        // ---------- TEMPLATES ----------
        if ($action === 'add_template') {
            $ch = validateEnum($_POST['channel'] ?? '', ['Both','WhatsApp','Email'], 'Both');
            $pdo->prepare("INSERT INTO message_templates (name,channel,subject,body) VALUES (?,?,?,?)")
                ->execute([trim($_POST['name']), $ch, trim($_POST['subject'] ?? ''), trim($_POST['body'])]);
            go('templates.php', 'Template saved!');
        }
        if ($action === 'delete_template') {
            requireAdmin('templates.php');
            $pdo->prepare("DELETE FROM message_templates WHERE id = ?")->execute([(int)$_POST['id']]);
            go('templates.php', 'Template deleted.', 'danger');
        }

        // ---------- USERS (Admin Only) ----------
        if ($action === 'add_user') {
            requireAdmin('users.php');
            $email = trim($_POST['email'] ?? '');
            if (!validateEmail($email)) go('users.php', 'Invalid email address.', 'danger');
            $pwdErr = validatePasswordStrength($_POST['password'] ?? '');
            if ($pwdErr !== null) go('users.php', $pwdErr, 'danger');
            $role = validateEnum($_POST['role'] ?? '', ['Admin','Employee'], 'Employee');
            $empId = !empty($_POST['employee_id']) ? (int)$_POST['employee_id'] : null;

            $pdo->prepare("INSERT INTO users (username,email,password_hash,full_name,role,employee_id,status,must_change_password) VALUES (?,?,?,?,?,?,'Active',1)")
                ->execute([trim($_POST['username']), $email, password_hash($_POST['password'], PASSWORD_DEFAULT), trim($_POST['full_name']), $role, $empId]);
            logAudit($pdo, 'CREATE_USER', trim($_POST['username']), "Created $role login (must change password on 1st login).");
            go('users.php', 'User account created! They will be prompted to change password on first login.');
        }

        if ($action === 'change_user_role') {
            requireAdmin('users.php');
            $id = (int)$_POST['id'];
            if ($id === (int)currentUser()['id']) go('users.php', 'Cannot change your own role.', 'warning');
            $role = validateEnum($_POST['new_role'] ?? '', ['Admin','Employee'], 'Employee');
            $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$role, $id]);
            logAudit($pdo, 'USER_ROLE_CHANGE', "User #$id", "Role set to $role.");
            go('users.php', "Role updated to $role.", 'info');
        }

        if ($action === 'toggle_user_status') {
            requireAdmin('users.php');
            $id = (int)$_POST['id'];
            if ($id === (int)currentUser()['id']) go('users.php', 'Cannot deactivate your own account.', 'warning');
            $st = validateEnum($_POST['new_status'] ?? '', ['Active','Inactive'], 'Active');
            $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$st, $id]);
            logAudit($pdo, 'USER_STATUS', "User #$id", "Status set to $st.");
            go('users.php', "User status set to $st.", 'info');
        }

        if ($action === 'delete_user') {
            requireAdmin('users.php');
            $id = (int)$_POST['id'];
            if ($id === (int)currentUser()['id']) go('users.php', 'Cannot delete your own account.', 'warning');
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            logAudit($pdo, 'DELETE_USER', "User #$id", 'Deleted user login.');
            go('users.php', 'User deleted.', 'danger');
        }

        // ---------- SECURITY, BACKUP RESTORE & SETTINGS ----------
        if ($action === 'clear_lockouts') {
            requireAdmin('security.php');
            $pdo->exec("DELETE FROM login_attempts WHERE success = 0");
            logAudit($pdo, 'LOCKOUTS_CLEARED', 'System', 'Reset all failed login lockouts.');
            go('security.php', 'All login lockouts cleared.');
        }

        if ($action === 'clear_audit_logs') {
            requireAdmin('security.php');
            $pdo->exec("DELETE FROM audit_logs");
            logAudit($pdo, 'AUDIT_CLEARED', 'System', 'Cleared audit history.');
            go('security.php', 'Audit logs cleared.', 'info');
        }

        if ($action === 'restore_backup') {
            requireAdmin('security.php');
            if (empty($_FILES['backup_file']['tmp_name'])) go('security.php', 'No backup file selected.', 'danger');
            $json = json_decode(file_get_contents($_FILES['backup_file']['tmp_name']), true);
            if (!$json || empty($json['tables']) || !is_array($json['tables'])) {
                go('security.php', 'Invalid backup JSON file.', 'danger');
            }
            $order = ['settings', 'employees', 'customers', 'key_persons', 'interactions', 'invoices', 'invoice_items', 'message_templates'];
            $pdo->beginTransaction();
            try {
                if ($db_driver === 'mysql') $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
                else $pdo->exec("PRAGMA foreign_keys = OFF");

                foreach (array_reverse($order) as $t) {
                    if (isset($json['tables'][$t])) $pdo->exec("DELETE FROM $t");
                }
                foreach ($order as $t) {
                    if (empty($json['tables'][$t])) continue;
                    foreach ($json['tables'][$t] as $row) {
                        $cols = array_keys($row);
                        $placeholders = implode(',', array_fill(0, count($cols), '?'));
                        $colSql = implode(',', $cols);
                        $pdo->prepare("INSERT INTO $t ($colSql) VALUES ($placeholders)")->execute(array_values($row));
                    }
                }
                if ($db_driver === 'mysql') $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
                else $pdo->exec("PRAGMA foreign_keys = ON");
                $pdo->commit();
                logAudit($pdo, 'BACKUP_RESTORE', 'Database', 'Restored database from JSON backup.');
                go('security.php', 'Database restored successfully from backup!');
            } catch (Exception $ex) {
                $pdo->rollBack();
                go('security.php', 'Restore failed: ' . $ex->getMessage(), 'danger');
            }
        }

        if ($action === 'save_settings') {
            requireAdmin('settings.php');
            $gst = strtoupper(trim($_POST['company_gst'] ?? ''));
            if (!validateGst($gst)) go('settings.php', 'Invalid Company GSTIN format.', 'danger');
            if (!validateEmail(trim($_POST['company_email'] ?? ''))) go('settings.php', 'Invalid billing email.', 'danger');
            $pdo->prepare("UPDATE settings SET company_name=?, company_gst=?, company_email=?, company_phone=?, company_address=?, invoice_terms=? WHERE id = (SELECT id FROM (SELECT id FROM settings LIMIT 1) tmp)")
                ->execute([trim($_POST['company_name']), $gst, trim($_POST['company_email']), trim($_POST['company_phone']), trim($_POST['company_address']), trim($_POST['invoice_terms'])]);
            logAudit($pdo, 'SETTINGS_UPDATED', 'Company Profile', 'Updated branding & GST settings.');
            go('settings.php', 'Company settings saved!');
        }

    } catch (PDOException $e) {
        go('dashboard.php', 'Database error: Duplicate entry or invalid data.', 'danger');
    }
}

header("Location: dashboard.php");
exit;
