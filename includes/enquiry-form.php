<?php /** Admission enquiry form. Posts to api/enquiry.php. $formId is set by the including page. */
$formId = $formId ?? 'enquiry';
?>
<form class="form" id="<?= e($formId) ?>" method="post" action="<?= e(($page['root'] ?? '') . 'api/enquiry.php') ?>" novalidate data-enquiry>
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="t" value="<?= time() ?>">
  <input type="hidden" name="source" value="<?= e($page['nav'] ?? 'site') ?>">
  <div class="hp" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

  <div class="field">
    <label for="<?= $formId ?>-parent">Parent or guardian name</label>
    <input id="<?= $formId ?>-parent" name="parent_name" autocomplete="name" required maxlength="80">
    <p class="err" data-err="parent_name"></p>
  </div>
  <div class="field">
    <label for="<?= $formId ?>-phone">Mobile number</label>
    <input id="<?= $formId ?>-phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel-national" placeholder="10-digit number" required maxlength="14">
    <p class="err" data-err="phone"></p>
  </div>
  <div class="field">
    <label for="<?= $formId ?>-child">Child's name <span class="opt">optional</span></label>
    <input id="<?= $formId ?>-child" name="child_name" maxlength="80">
  </div>
  <div class="field">
    <label for="<?= $formId ?>-class">Class applying for</label>
    <select id="<?= $formId ?>-class" name="class_applying" required>
      <option value="">Choose a class</option>
      <?php foreach (class_options() as $c): ?><option><?= e($c) ?></option><?php endforeach; ?>
    </select>
    <p class="err" data-err="class_applying"></p>
  </div>
  <div class="field">
    <label for="<?= $formId ?>-email">Email <span class="opt">optional</span></label>
    <input id="<?= $formId ?>-email" name="email" type="email" autocomplete="email" maxlength="120">
    <p class="err" data-err="email"></p>
  </div>
  <div class="field">
    <label for="<?= $formId ?>-visit">Preferred visit date <span class="opt">optional</span></label>
    <input id="<?= $formId ?>-visit" name="visit_date" type="date" min="<?= date('Y-m-d') ?>">
    <p class="err" data-err="visit_date"></p>
  </div>
  <div class="field full">
    <label for="<?= $formId ?>-msg">Anything we should know <span class="opt">optional</span></label>
    <textarea id="<?= $formId ?>-msg" name="message" rows="3" maxlength="800"></textarea>
  </div>
  <div class="full actions">
    <button class="btn btn-primary" type="submit">Send enquiry</button>
    <p class="fine">We use these details only to contact you about admission. See the <a href="privacy.php">privacy policy</a>.</p>
  </div>
  <p class="form-status full" role="status" aria-live="polite" data-status></p>
</form>
