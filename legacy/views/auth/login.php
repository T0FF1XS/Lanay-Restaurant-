<?php

$cards = [
    'Waiter' => ['Tables and orders', 'role-waiter', 'M3 16h18M5 16a7 7 0 0 1 14 0M12 8V5'],
    'Kitchen' => ['Tickets and timers', 'role-kitchen', 'M12 3c1 4 5 5 5 10a5 5 0 0 1-10 0c0-2 1-3 2-4 0 2 1 3 2 3 0-3 0-6 1-9z'],
    'Cashier' => ['Bills and payments', 'role-cashier', 'M12 4a8 8 0 1 0 0 16 8 8 0 0 0 0-16zM12 7v10M9.5 10c0-2 5-2 5 0s-5 2-5 4 5 2 5 0'],
    'Owner' => ['Menu, stock and reports', 'role-owner', 'M4 20V10M10 20V4M16 20v-7M22 20H2'],
];
?>
<div class="text-center py-4">
    <img class="logo-lg mb-3" src="<?= BASE_URL ?>/assets/images/logo.png" alt="Lanay Restaurant">
    <h1 class="page-title display-4">
        <?= $picked ? 'Hello, ' . e($picked) : 'Who is using Lanay?' ?>
    </h1>
    <p class="text-secondary fs-5"><?= $picked ? 'Enter your 4-digit PIN.' : 'Tap your role, then enter your PIN.' ?></p>
</div>

<?php if (!$picked): ?>

<div class="row g-4 justify-content-center">
    <?php foreach ($roles as $name): ?>
        <?php if (isset($cards[$name])): ?>
            <div class="col-12 col-sm-6 col-lg-3">
                <a class="role-card <?= $cards[$name][1] ?>" href="<?= url('login', ['role' => $name]) ?>">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $cards[$name][2] ?>"/></svg>
                    <b><?= e($name) ?></b>
                    <span><?= $cards[$name][0] ?></span>
                </a>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<?php else: ?>

<form method="post" action="<?= url('login_check') ?>" id="pin-form" class="pin-box mx-auto text-center">
<?= csrf_field() ?>
    <input type="hidden" name="role" value="<?= e($picked) ?>">
    <input type="hidden" name="pin" id="pin">
    <div class="d-flex justify-content-center gap-3 mb-4" id="dots">
        <span class="dot"></span><span class="dot"></span><span class="dot"></span><span class="dot"></span>
    </div>
    <div class="keypad">
        <?php foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9', '', '0', 'Del'] as $key): ?>
            <?php if ($key === ''): ?>
                <span></span>
            <?php else: ?>
                <button type="button" class="btn key" onclick="press('<?= $key ?>')"><?= $key ?></button>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <a class="btn btn-outline-dark w-100 mt-4" href="<?= url('login') ?>">Not you? Back to roles</a>
</form>

<script>
var pin = '';

function showDots() {
    var dots = document.querySelectorAll('#dots .dot');
    for (var i = 0; i < dots.length; i++) {
        dots[i].className = i < pin.length ? 'dot on' : 'dot';
    }
}

function press(key) {
    if (key == 'Del') {
        pin = pin.slice(0, -1);
    } else if (pin.length < 4) {
        pin = pin + key;
    }
    showDots();
    if (pin.length == 4) {
        document.getElementById('pin').value = pin;
        document.getElementById('pin-form').submit();
    }
}

document.addEventListener('keydown', function (event) {
    if (/^[0-9]$/.test(event.key)) {
        press(event.key);
    } else if (event.key == 'Backspace') {
        press('Del');
    }
});
</script>

<?php endif; ?>
