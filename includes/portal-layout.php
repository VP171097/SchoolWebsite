<?php
/** Shared opening and closing for parent-portal pages. */
function portal_open(string $title, ?array $g, string $nav = 'login'): array {
    $page = ['title' => $title . ' | ' . cfg('school.name'), 'desc' => 'Parent portal', 'path' => 'portal/', 'nav' => $nav, 'root' => '../', 'noindex' => true];
    require __DIR__ . '/head.php';
    require __DIR__ . '/header.php';
    if ($g): ?>
<div class="portal-bar"><div class="wrap">
  <span>Signed in as <strong><?= e($g['name']) ?></strong> <span class="mute"><?= e($g['mobile']) ?></span></span>
  <span class="links"><a href="./">My account</a><a href="calendar.php">School calendar</a><a href="logout.php">Sign out</a></span>
</div></div>
    <?php endif;
    return $page;
}
function portal_close(array $page): void { require __DIR__ . '/footer.php'; }

function status_badge(string $status): string {
    $cls = ['draft' => 'b-grey', 'submitted' => 'b-blue', 'under_review' => 'b-blue', 'offered' => 'b-sun', 'accepted' => 'b-green', 'rejected' => 'b-red',
            'paid' => 'b-green', 'due' => 'b-sun', 'overdue' => 'b-red'][$status] ?? 'b-grey';
    $label = APP_STATUS[$status] ?? ['paid' => 'Paid', 'due' => 'Due', 'overdue' => 'Overdue'][$status] ?? ucfirst($status);
    return '<span class="badge ' . $cls . '">' . e($label) . '</span>';
}
