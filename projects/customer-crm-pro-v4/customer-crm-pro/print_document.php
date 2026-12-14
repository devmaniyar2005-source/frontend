<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT i.*, c.company, c.full_name, c.email, c.phone, c.city, c.gst_number
     FROM invoices i
     LEFT JOIN customers c ON i.customer_id = c.id
     WHERE i.id = ?"
);
$stmt->execute([$id]);
$doc = $stmt->fetch();

if (!$doc || (!isAdmin() && (int)$doc['employee_id'] !== currentEmployeeId())) {
    die("Document not found or access denied.");
}

$itemsStmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ?");
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();
$settings = getAppSettings($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= e($doc['doc_number']) ?> | <?= e($doc['doc_type']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 0; padding: 24px; background: #f1f5f9; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; padding: 36px; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,0.08); }
        .top { display: flex; justify-content: space-between; border-bottom: 2px solid #4f46e5; padding-bottom: 18px; margin-bottom: 22px; }
        .title { font-size: 26px; font-weight: 800; color: #4f46e5; margin: 0; }
        .meta { text-align: right; font-size: 13px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 22px; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 13.5px; }
        th { background: #f8fafc; text-align: left; padding: 10px; border-bottom: 2px solid #cbd5e1; }
        td { padding: 10px; border-bottom: 1px solid #e2e8f0; }
        .num { text-align: right; }
        .totals { width: 320px; margin-left: auto; font-size: 14px; }
        .totals td { border: none; padding: 5px 8px; }
        .grand { font-size: 17px; font-weight: 800; border-top: 2px solid #0f172a !important; padding-top: 8px !important; }
        .no-print { max-width: 820px; margin: 0 auto 14px; display: flex; justify-content: space-between; }
        .btn { padding: 8px 16px; border-radius: 8px; border: none; cursor: pointer; font-weight: 700; background: #4f46e5; color: #fff; text-decoration: none; font-size: 13px; }
        .btn-gray { background: #334155; }
        @media print { body { background: #fff; padding: 0; } .sheet { box-shadow: none; padding: 10px; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <a href="invoices.php" class="btn btn-gray">← Back to Invoices</a>
        <button onclick="window.print()" class="btn">🖨️ Print / Save as PDF</button>
    </div>

    <div class="sheet">
        <div class="top">
            <div>
                <h1 class="title"><?= $doc['doc_type'] === 'Invoice' ? 'TAX INVOICE' : 'QUOTATION' ?></h1>
                <div style="font-weight:700;margin-top:6px;"><?= e($settings['company_name']) ?></div>
                <div style="font-size:12.5px;color:#475569;"><?= e($settings['company_address']) ?></div>
                <div style="font-size:12.5px;color:#475569;">
                    GSTIN: <strong><?= e($settings['company_gst'] ?: 'N/A') ?></strong> |
                    <?= e($settings['company_phone']) ?> | <?= e($settings['company_email']) ?>
                </div>
            </div>
            <div class="meta">
                <div style="font-size:16px;font-weight:800;"><?= e($doc['doc_number']) ?></div>
                <div>Issue Date: <strong><?= e($doc['issue_date']) ?></strong></div>
                <div>Due / Valid Until: <strong><?= e($doc['due_date'] ?: '—') ?></strong></div>
                <div>Status: <strong><?= e($doc['status']) ?></strong></div>
            </div>
        </div>

        <div class="grid-2">
            <div>
                <div style="font-size:11px;text-transform:uppercase;color:#64748b;font-weight:700;">Bill To</div>
                <div style="font-weight:700;font-size:15px;margin-top:4px;"><?= e($doc['company'] ?: $doc['full_name']) ?></div>
                <div>Attn: <?= e($doc['full_name']) ?></div>
                <div><?= e($doc['city']) ?></div>
                <div><?= e($doc['email']) ?> | <?= e($doc['phone']) ?></div>
                <?php if ($doc['gst_number']): ?><div>Customer GSTIN: <strong><?= e($doc['gst_number']) ?></strong></div><?php endif; ?>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width:40px;">#</th>
                    <th>Description</th>
                    <th class="num" style="width:80px;">Qty</th>
                    <th class="num" style="width:130px;">Unit Price</th>
                    <th class="num" style="width:140px;">Amount (₹)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $idx => $it): ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <td><?= e($it['description']) ?></td>
                        <td class="num"><?= e($it['qty']) ?></td>
                        <td class="num">₹<?= number_format((float)$it['unit_price'], 2) ?></td>
                        <td class="num">₹<?= number_format((float)$it['line_total'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <table class="totals">
            <tr>
                <td>Subtotal</td>
                <td class="num">₹<?= number_format((float)$doc['subtotal'], 2) ?></td>
            </tr>
            <?php if ($doc['gst_type'] === 'IGST'): ?>
                <tr>
                    <td>IGST (<?= e($doc['gst_rate']) ?>%)</td>
                    <td class="num">₹<?= number_format((float)$doc['tax_amount'], 2) ?></td>
                </tr>
            <?php else: $halfRate = (float)$doc['gst_rate'] / 2; $halfTax = (float)$doc['tax_amount'] / 2; ?>
                <tr>
                    <td>CGST (<?= $halfRate ?>%)</td>
                    <td class="num">₹<?= number_format($halfTax, 2) ?></td>
                </tr>
                <tr>
                    <td>SGST (<?= $halfRate ?>%)</td>
                    <td class="num">₹<?= number_format($halfTax, 2) ?></td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="grand">Grand Total</td>
                <td class="num grand">₹<?= number_format((float)$doc['grand_total'], 2) ?></td>
            </tr>
        </table>

        <?php if ($doc['notes']): ?>
            <div style="margin-top:20px;font-size:12.5px;"><strong>Notes:</strong> <?= e($doc['notes']) ?></div>
        <?php endif; ?>
        <?php if ($settings['invoice_terms']): ?>
            <div style="margin-top:14px;padding-top:12px;border-top:1px solid #e2e8f0;font-size:12px;color:#475569;">
                <strong>Terms & Conditions:</strong> <?= e($settings['invoice_terms']) ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
