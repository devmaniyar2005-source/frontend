<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

$page_title = 'Email & WhatsApp Templates';
$templates = $pdo->query("SELECT * FROM message_templates ORDER BY id DESC")->fetchAll();
require_once 'includes/header.php';
?>

<div class="flex justify-between items-center mb-3">
    <div class="text-sm text-muted">Use placeholders <code>{{name}}</code> and <code>{{company}}</code> — they auto-fill when messaging any customer.</div>
    <button type="button" class="btn btn-sm btn-primary" onclick="openModal('tplModal')">+ New Template</button>
</div>

<div class="grid grid-3">
    <?php foreach ($templates as $t): ?>
    <div class="card">
        <div class="flex justify-between items-center mb-1">
            <div class="fw-bold"><?= e($t['name']) ?></div>
            <span class="badge badge-indigo"><?= e($t['channel']) ?></span>
        </div>
        <?php if ($t['subject']): ?><div class="text-xs fw-semibold mb-1">Subject: <?= e($t['subject']) ?></div><?php endif; ?>
        <div class="text-xs text-muted" style="white-space:pre-line;background:#f8fafc;padding:10px;border-radius:8px;border:1px solid #e2e8f0;"><?= e($t['body']) ?></div>
        <?php if (isAdmin()): ?>
        <div class="text-right mt-2">
            <form method="POST" action="actions.php" style="display:inline;" onsubmit="return confirm('Delete this template?');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete_template">
                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                <button type="submit" class="btn btn-sm btn-light-danger">Delete</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<div class="modal-backdrop" id="tplModal">
    <div class="modal-box">
        <form method="POST" action="actions.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add_template">
            <div class="modal-header">
                <h3 class="modal-title">Create Message Template</h3>
                <button type="button" class="modal-close" onclick="closeModal('tplModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="grid grid-2">
                    <div class="form-group"><label class="form-label">Template Name *</label><input type="text" name="name" class="form-control" required></div>
                    <div class="form-group">
                        <label class="form-label">Channel</label>
                        <select name="channel" class="form-select">
                            <option value="Both">Both (Email & WhatsApp)</option>
                            <option value="WhatsApp">WhatsApp</option>
                            <option value="Email">Email</option>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label class="form-label">Email Subject</label><input type="text" name="subject" class="form-control" placeholder="e.g. Proposal for {{company}}"></div>
                <div class="form-group"><label class="form-label">Message Body *</label><textarea name="body" class="form-control" rows="5" placeholder="Hello {{name}}, ..." required></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('tplModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Template</button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
