<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/paystack.php';

$plan = (string)($_GET['plan'] ?? $_POST['plan'] ?? 'standard');
if (!in_array($plan, ['standard', 'pro'], true)) $plan = 'standard';
$term = valid_term((string)($_GET['term'] ?? $_POST['term'] ?? 'year'));
$price = plan_price($plan, $term);
$unit = term_unit($term);
$user = require_login();
$info = plan_info($plan);
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!paystack_enabled()) $err = 'Online payment is being set up. Please try again later.';
    else {
        try { redirect(paystack_start($user, $plan, $term)); }
        catch (Throwable $ex) { $err = 'Payment could not start (' . $ex->getMessage() . '). Please try again in a moment.'; }
    }
}

page_head('Buy ' . plan_name($plan), $user);
$cur = current_licence((int)$user['id']);
$cur3 = strtoupper($CFG['paystack_currency']);
$local = $cur3 === 'USD' ? '' : '₦' . number_format(paystack_amount($plan, $term) / 100);
?>
<main class="narrow">
  <h1>Van Link <?= e(plan_name($plan)) ?></h1>
  <p class="term-switch" role="group" aria-label="How long to pay for">
    <a class="btn small<?= $term === 'month' ? '' : ' ghost' ?>" href="buy.php?plan=<?= e($plan) ?>&amp;term=month">Monthly: <?= money(plan_price($plan, 'month')) ?></a>
    <a class="btn small<?= $term === 'year' ? '' : ' ghost' ?>" href="buy.php?plan=<?= e($plan) ?>&amp;term=year">Yearly: <?= money(plan_price($plan, 'year')) ?></a>
  </p>
  <p><b><?= money($price) ?> for <?= e(term_name($term)) ?>.</b> <?= $term === 'month' ? 'Pay again each month to keep going. Paying for a year costs less.' : 'Works out cheaper than paying every month.' ?></p>
  <?php if (licence_active($cur) && $cur['plan'] === $plan): ?>
    <p class="ok-box">You already have <?= e(plan_name($plan)) ?> until <?= fmt_date($cur['expires_at']) ?>. Paying now adds <?= e(term_name($term)) ?> on top.</p>
  <?php elseif (licence_active($cur) && $cur['plan'] !== 'trial'): ?>
    <p class="note">You have <?= e(plan_name($cur['plan'])) ?> until <?= fmt_date($cur['expires_at']) ?>. Buying <?= e(plan_name($plan)) ?> switches you to it for <?= e(term_name($term)) ?> from today, and your <?= e(plan_name($cur['plan'])) ?> time left ends.</p>
  <?php endif ?>
  <p style="margin:8px 0"><a href="buy.php?plan=<?= $plan === 'pro' ? 'standard' : 'pro' ?>&amp;term=<?= e($term) ?>">Switch to <?= $plan === 'pro' ? 'Standard' : 'Pro' ?> instead</a></p>
  <?php if ($err): ?><p class="err-box"><?= e($err) ?></p><?php endif ?>

  <form method="post" class="card"><?= csrf_field() ?>
    <input type="hidden" name="plan" value="<?= e($plan) ?>">
    <input type="hidden" name="term" value="<?= e($term) ?>">
    <h3><?= money($price) ?> <small class="muted">/ <?= e($unit) ?></small></h3>
    <p class="cards-line">We accept all cards: <b>Visa</b>, <b>Mastercard</b>, <b>Verve</b> and <b>American Express</b>, from any country. Bank transfer and USSD also work in Nigeria.</p>
    <p class="muted">Your registration code appears as soon as the payment is confirmed, and is emailed to you.</p>
    <button class="btn">Pay <?= money($price) ?> by card</button>
    <p class="muted" style="font-size:.85em;margin-top:10px">Secure checkout by Paystack.<?php if ($local): ?> Payments are settled in Nigeria, so the checkout page and your bank statement may show the naira equivalent (<?= e($local) ?>).<?php endif ?></p>
  </form>
</main>
<?php page_foot();
