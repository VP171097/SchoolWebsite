<?php
declare(strict_types=1);
require __DIR__ . '/../includes/portal.php';
require __DIR__ . '/../includes/portal-layout.php';
$g = require_guardian();

if (isset($_GET['new'])) { $id = new_application((int)$g['id']); header("Location: apply.php?id=$id&step=1"); exit; }
$app = app_for_guardian((int)($_GET['id'] ?? $_POST['id'] ?? 0), (int)$g['id']);
if (!$app) { header('Location: ./'); exit; }
$id = (int)$app['id'];
$editable = $app['status'] === 'draft';
$step = max(1, min(4, (int)($_GET['step'] ?? $app['step'] ?? 1)));
if (!$editable) $step = 4;
$errors = []; $flash = '';

function back(int $id, int $step, string $q = ''): never { header("Location: apply.php?id=$id&step=$step$q"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $editable) {
    if (!csrf_ok($_POST['csrf'] ?? null)) { $errors['_'] = 'This page expired. Please try again.'; }
    else {
        $action = $_POST['action'] ?? '';
        $t = fn(string $k, int $n = 120) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $n);
        if ($action === 'step1') {
            $d = ['child_name' => $t('child_name', 80), 'dob' => $t('dob', 10), 'gender' => $t('gender', 10), 'class_applying' => $t('class_applying', 20), 'previous_school' => $t('previous_school', 120)];
            if (mb_strlen($d['child_name']) < 2) $errors['child_name'] = "Enter your child's full name.";
            $dt = DateTime::createFromFormat('Y-m-d', $d['dob']);
            if (!$dt || $dt->format('Y-m-d') !== $d['dob'] || $dt > new DateTime('today') || $dt < new DateTime('-25 years')) $errors['dob'] = 'Enter a valid date of birth.';
            if (!in_array($d['gender'], ['Male', 'Female', 'Other'], true)) $errors['gender'] = 'Choose a gender.';
            if (!in_array($d['class_applying'], class_options(), true)) $errors['class_applying'] = 'Choose a class.';
            if (!$errors) {
                db()->prepare('UPDATE applications SET child_name=?, dob=?, gender=?, class_applying=?, previous_school=?, step=MAX(step,2), updated_at=? WHERE id=?')
                    ->execute([$d['child_name'], $d['dob'], $d['gender'], $d['class_applying'], $d['previous_school'] ?: null, now_utc(), $id]);
                back($id, 2);
            }
            $app = $d + $app; $step = 1;
        } elseif ($action === 'step2') {
            $d = ['father_name' => $t('father_name', 80), 'mother_name' => $t('mother_name', 80), 'address' => $t('address', 300), 'notes' => $t('notes', 400)];
            if (mb_strlen($d['father_name']) < 2) $errors['father_name'] = "Enter the father's name.";
            if (mb_strlen($d['mother_name']) < 2) $errors['mother_name'] = "Enter the mother's name.";
            if (mb_strlen($d['address']) < 8) $errors['address'] = 'Enter the full home address.';
            if (!$errors) {
                db()->prepare('UPDATE applications SET father_name=?, mother_name=?, address=?, notes=?, step=MAX(step,3), updated_at=? WHERE id=?')
                    ->execute([$d['father_name'], $d['mother_name'], $d['address'], $d['notes'] ?: null, now_utc(), $id]);
                back($id, 3);
            }
            $app = $d + $app; $step = 2;
        } elseif ($action === 'upload') {
            $r = save_upload($id, (string)($_POST['kind'] ?? ''), $_FILES['doc'] ?? []);
            if ($r['ok']) { audit('guardian:' . $g['id'], 'document_uploaded', 'application', $id, (string)$_POST['kind']); back($id, 3, '&msg=uploaded'); }
            $errors['doc'] = $r['error']; $step = 3;
        } elseif ($action === 'delete_doc') {
            $doc = one('SELECT * FROM documents WHERE id = ? AND application_id = ?', [(int)($_POST['doc_id'] ?? 0), $id]);
            if ($doc) { @unlink(docs_dir() . '/' . $doc['stored_name']); db()->prepare('DELETE FROM documents WHERE id = ?')->execute([$doc['id']]); }
            back($id, 3);
        } elseif ($action === 'next3') {
            db()->prepare('UPDATE applications SET step = MAX(step,4) WHERE id = ?')->execute([$id]); back($id, 4);
        } elseif ($action === 'submit') {
            $miss = app_missing($app);
            if ($miss) $errors['_'] = 'Please complete: ' . implode(', ', $miss) . '.';
            elseif (empty($_POST['agree'])) $errors['agree'] = 'Please tick the box to confirm.';
            else {
                db()->prepare("UPDATE applications SET status='submitted', submitted_at=?, updated_at=? WHERE id=? AND status='draft'")->execute([now_utc(), now_utc(), $id]);
                audit('guardian:' . $g['id'], 'application_submitted', 'application', $id, $app['app_no']);
                header('Location: ./?msg=submitted'); exit;
            }
            $step = 4;
        }
    }
}
if (($_GET['msg'] ?? '') === 'uploaded') $flash = 'Document uploaded.';
$docs = all('SELECT * FROM documents WHERE application_id = ? ORDER BY id', [$id]);
$page = portal_open('Application ' . $app['app_no'], $g);
$titles = [1 => 'About your child', 2 => 'Family details', 3 => 'Documents', 4 => $editable ? 'Review and submit' : 'Your application'];
$err = fn(string $k) => isset($errors[$k]) ? '<p class="err" role="alert">' . e($errors[$k]) . '</p>' : '';
$bad = fn(string $k) => isset($errors[$k]) ? ' bad' : '';
$v = fn(string $k) => e((string)($app[$k] ?? ''));
?>
<section class="section p-section">
  <div class="wrap p-wrap narrow-w">
    <p class="crumb"><a href="./">&larr; My account</a> &nbsp;|&nbsp; <?= e($app['app_no']) ?></p>
    <h1 class="p-title"><?= e($titles[$step]) ?></h1>
    <?php if ($editable): ?>
    <ol class="stepper" aria-label="Progress">
      <?php foreach ([1 => 'Child', 2 => 'Family', 3 => 'Documents', 4 => 'Review'] as $n => $l): ?>
        <li class="<?= $n < $step ? 'done' : ($n === $step ? 'now' : '') ?>"><?php if ($n < $step): ?><a href="apply.php?id=<?= $id ?>&step=<?= $n ?>"><?= e($l) ?></a><?php else: ?><?= e($l) ?><?php endif; ?></li>
      <?php endforeach; ?>
    </ol>
    <p class="fine">Step <?= $step ?> of 4. Your answers are saved each time you continue.</p>
    <?php endif; ?>
    <?php if ($flash): ?><p class="alert ok" role="status"><?= e($flash) ?></p><?php endif; ?>
    <?= isset($errors['_']) ? '<p class="alert bad" role="alert">' . e($errors['_']) . '</p>' : '' ?>

    <div class="p-card">
    <?php if ($step === 1): ?>
      <form method="post" class="form" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="step1"><input type="hidden" name="id" value="<?= $id ?>">
        <div class="field full<?= $bad('child_name') ?>"><label for="cn">Child's full name</label><input id="cn" name="child_name" value="<?= $v('child_name') ?>" required maxlength="80" autocomplete="off"><?= $err('child_name') ?></div>
        <div class="field<?= $bad('dob') ?>"><label for="dob">Date of birth</label><input id="dob" name="dob" type="date" value="<?= $v('dob') ?>" max="<?= date('Y-m-d') ?>" required><?= $err('dob') ?></div>
        <div class="field<?= $bad('gender') ?>"><label for="gd">Gender</label>
          <select id="gd" name="gender" required><option value="">Choose</option><?php foreach (['Male', 'Female', 'Other'] as $o): ?><option<?= ($app['gender'] ?? '') === $o ? ' selected' : '' ?>><?= $o ?></option><?php endforeach; ?></select><?= $err('gender') ?></div>
        <div class="field<?= $bad('class_applying') ?>"><label for="cl">Class applying for</label>
          <select id="cl" name="class_applying" required><option value="">Choose a class</option><?php foreach (class_options() as $o): ?><option<?= ($app['class_applying'] ?? '') === $o ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select><?= $err('class_applying') ?></div>
        <div class="field"><label for="ps">Previous school <span class="opt">optional</span></label><input id="ps" name="previous_school" value="<?= $v('previous_school') ?>" maxlength="120"></div>
        <div class="full actions"><button class="btn btn-primary" type="submit">Save and continue</button></div>
      </form>
    <?php elseif ($step === 2): ?>
      <form method="post" class="form" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="step2"><input type="hidden" name="id" value="<?= $id ?>">
        <div class="field<?= $bad('father_name') ?>"><label for="fn">Father's name</label><input id="fn" name="father_name" value="<?= $v('father_name') ?>" required maxlength="80"><?= $err('father_name') ?></div>
        <div class="field<?= $bad('mother_name') ?>"><label for="mn">Mother's name</label><input id="mn" name="mother_name" value="<?= $v('mother_name') ?>" required maxlength="80"><?= $err('mother_name') ?></div>
        <div class="field full<?= $bad('address') ?>"><label for="ad">Home address</label><textarea id="ad" name="address" rows="3" required maxlength="300"><?= $v('address') ?></textarea><?= $err('address') ?></div>
        <div class="field full"><label for="nt">Anything the school should know <span class="opt">optional</span></label><textarea id="nt" name="notes" rows="2" maxlength="400"><?= $v('notes') ?></textarea></div>
        <div class="full actions"><a class="btn btn-ghost" href="apply.php?id=<?= $id ?>&step=1">Back</a><button class="btn btn-primary" type="submit">Save and continue</button></div>
      </form>
    <?php elseif ($step === 3): ?>
      <p>Upload a clear photo or scan. PDF, JPG or PNG, up to <?= (int)cfg('portal.doc_max_mb') ?> MB each.</p>
      <ul class="doc-list">
        <?php foreach ($docs as $d): ?>
          <li><svg class="ic"><use href="#i-check"/></svg><span><strong><?= e(DOC_KINDS[$d['kind']] ?? $d['kind']) ?></strong><br><small class="mute"><?= e($d['original_name']) ?></small></span>
            <form method="post" class="push"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_doc"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="doc_id" value="<?= (int)$d['id'] ?>"><button class="link-btn" type="submit">Remove</button></form></li>
        <?php endforeach; ?>
        <?php if (!$docs): ?><li class="mute">No documents yet. The birth certificate is required.</li><?php endif; ?>
      </ul>
      <form method="post" enctype="multipart/form-data" class="form upload" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="upload"><input type="hidden" name="id" value="<?= $id ?>">
        <div class="field<?= $bad('doc') ?>"><label for="dk">Document</label><select id="dk" name="kind"><?php foreach (DOC_KINDS as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="field<?= $bad('doc') ?>"><label for="df">File</label><input id="df" type="file" name="doc" accept=".pdf,.jpg,.jpeg,.png,image/*,application/pdf"><?= $err('doc') ?></div>
        <div class="full actions"><button class="btn btn-ghost" type="submit">Upload document</button></div>
      </form>
      <form method="post" class="actions top-gap"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="next3"><input type="hidden" name="id" value="<?= $id ?>">
        <a class="btn btn-ghost" href="apply.php?id=<?= $id ?>&step=2">Back</a><button class="btn btn-primary" type="submit">Continue to review</button></form>
    <?php else: ?>
      <dl class="review">
        <div><dt>Child</dt><dd><?= $v('child_name') ?: '<span class="mute">Missing</span>' ?></dd></div>
        <div><dt>Date of birth</dt><dd><?= e(fmt_date($app['dob'] ?? '')) ?: '<span class="mute">Missing</span>' ?></dd></div>
        <div><dt>Gender</dt><dd><?= $v('gender') ?: '<span class="mute">Missing</span>' ?></dd></div>
        <div><dt>Class</dt><dd><?= $v('class_applying') ?: '<span class="mute">Missing</span>' ?></dd></div>
        <div><dt>Previous school</dt><dd><?= $v('previous_school') ?: '<span class="mute">None given</span>' ?></dd></div>
        <div><dt>Father</dt><dd><?= $v('father_name') ?: '<span class="mute">Missing</span>' ?></dd></div>
        <div><dt>Mother</dt><dd><?= $v('mother_name') ?: '<span class="mute">Missing</span>' ?></dd></div>
        <div class="wide"><dt>Address</dt><dd><?= nl2br($v('address')) ?: '<span class="mute">Missing</span>' ?></dd></div>
        <div class="wide"><dt>Documents</dt><dd><?php foreach ($docs as $d): ?><a href="file.php?id=<?= (int)$d['id'] ?>" target="_blank" rel="noopener"><?= e(DOC_KINDS[$d['kind']] ?? $d['kind']) ?></a><br><?php endforeach; ?><?= $docs ? '' : '<span class="mute">None uploaded</span>' ?></dd></div>
      </dl>
      <?php if ($editable): ?>
        <?php $miss = app_missing($app); if ($miss): ?><p class="alert bad">Still needed: <?= e(implode(', ', $miss)) ?>. Use the steps above to complete them.</p><?php endif; ?>
        <form method="post" class="stack"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="submit"><input type="hidden" name="id" value="<?= $id ?>">
          <label class="check<?= $bad('agree') ?>"><input type="checkbox" name="agree" value="1"> <span>I confirm these details are correct and agree to the <a href="../privacy.php" target="_blank" rel="noopener">privacy policy</a>.</span></label><?= $err('agree') ?>
          <div class="actions"><a class="btn btn-ghost" href="apply.php?id=<?= $id ?>&step=3">Back</a><button class="btn btn-primary" type="submit"<?= $miss ? ' disabled' : '' ?>>Submit application</button></div>
        </form>
      <?php else: ?><p class="fine">This application was submitted on <?= e(ist($app['submitted_at'])) ?> and can no longer be edited. To change something, call the office.</p><?php endif; ?>
    <?php endif; ?>
    </div>
  </div>
</section>
<?php portal_close($page);
