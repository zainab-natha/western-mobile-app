<?php
session_start();
require_once __DIR__ . '/../../../config/db.php';

if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    exit('Access denied.');
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) exit('Invalid message ID.');

$stmt = $pdo->prepare("SELECT * FROM contact_messages WHERE id = :id");
$stmt->execute(['id' => $id]);
$msg = $stmt->fetch();
if (!$msg) exit('Message not found.');

// Mark as read if new
if ($msg['status'] === 'new') {
    $pdo->prepare("UPDATE contact_messages SET status = 'read' WHERE id = :id")->execute(['id' => $id]);
}
?>
<div class="flex items-center justify-between p-7 border-b border-tropical/40 sticky top-0 bg-white z-10">
    <p class="font-display font-semibold text-xl text-ink">Contact Message</p>
    <button onclick="closeDrawer()" class="text-2xl leading-none text-wethersfield hover:text-carbon">&times;</button>
</div>
<div class="p-7 space-y-5">
    <div class="grid grid-cols-2 gap-4 text-sm">
        <div><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">From</p><p class="font-medium"><?= htmlspecialchars($msg['name']) ?></p></div>
        <div><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Email</p><p><a href="mailto:<?= htmlspecialchars($msg['email']) ?>" class="text-siberian hover:underline"><?= htmlspecialchars($msg['email']) ?></a></p></div>
        <div class="col-span-2"><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Subject</p><p><?= htmlspecialchars($msg['subject'] ?: 'No subject') ?></p></div>
        <div class="col-span-2"><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Message</p><p class="text-sm leading-relaxed bg-glacial p-4 rounded-xl"><?= nl2br(htmlspecialchars($msg['message'])) ?></p></div>
        <div><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Status</p><p><span class="font-mono text-xs px-3 py-1 rounded-full <?= $msg['status'] === 'new' ? 'bg-tropical/20 text-carbon' : 'bg-wethersfield/20 text-wethersfield' ?>"><?= ucfirst($msg['status']) ?></span></p></div>
        <div><p class="text-xs font-mono text-wethersfield uppercase tracking-widest">Received</p><p class="font-mono"><?= date('d M Y, g:i A', strtotime($msg['created_at'])) ?></p></div>
    </div>
    <div class="flex gap-3 pt-4 border-t border-tropical/40">
        <button onclick="closeDrawer()" class="flex-1 border border-tropical py-3 rounded-full font-semibold text-sm">Close</button>
    </div>
</div>