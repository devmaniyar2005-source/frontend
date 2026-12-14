<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireAdmin();

$page_title = 'Company Settings & Branding';
$s = getAppSettings($pdo);
require_once 'includes/header.php';
?>

<div class="card" style="max-width:720px;">
    <h3 style="margin-top:0;font-size:16px;">White-Label Branding & GST Invoice Profile</h3>
    <p class="text-xs text-muted mb-3">These details appear in the CRM sidebar, login screen, and printed Quotations / GST Tax Invoices.</p>

    <form method="POST" action="actions.php">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_settings">
        <div class="grid grid-2">
            <div class="form-group"><label class="form-label">Business / Company Name *</label><input type="text" name="company_name" class="form-control" value="<?= e($s['company_name']) ?>" required></div>
            <div class="form-group"><label class="form-label">Company GSTIN (15-char)</label><input type="text" name="company_gst" class="form-control" value="<?= e($s['company_gst']) ?>" maxlength="15"></div>
        </div>
        <div class="grid grid-2">
            <div class="form-group"><label class="form-label">Billing Email *</label><input type="email" name="company_email" class="form-control" value="<?= e($s['company_email']) ?>" required></div>
            <div class="form-group"><label class="form-label">Business Phone *</label><input type="text" name="company_phone" class="form-control" value="<?= e($s['company_phone']) ?>" required></div>
        </div>
        <div class="form-group"><label class="form-label">Business Address</label><textarea name="company_address" class="form-control" rows="2"><?= e($s['company_address']) ?></textarea></div>
        <div class="form-group"><label class="form-label">Default Invoice / Quotation Terms</label><textarea name="invoice_terms" class="form-control" rows="3"><?= e($s['invoice_terms']) ?></textarea></div>
        <button type="submit" class="btn btn-primary">Save Settings</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
