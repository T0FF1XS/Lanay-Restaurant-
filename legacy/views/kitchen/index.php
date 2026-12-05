<div class="row g-4">
    <?php foreach ($columns as $status => $orders): ?>
        <div class="col-lg-4">
            <h2 class="h5 mb-3"><?= $status ?>, <?= count($orders) ?></h2>

            <?php foreach ($orders as $o): ?>
                <?php [$label, $tone, $color] = ticket_state($o['secs']); ?>
                <div class="card p-3 mb-3 ticket" data-secs="<?= (int) $o['secs'] ?>">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <b class="fs-4 d-block">Table <?= $o['table_no'] ?></b>
                            <span class="badge rounded-pill badge-<?= $tone ?> px-3 py-2 mt-1 timer-label"><?= $label ?></span>
                        </div>
                        <div class="ring-timer" style="background:conic-gradient(<?= $color ?> <?= min($o['secs'] / 12, 100) ?>%, #ECEAE4 0)">
                            <div class="timer-time"><?= clock($o['secs']) ?></div>
                        </div>
                    </div>

                    <div class="fs-5 mb-2">
                        <?php foreach ($o['lines'] as $line): ?><?= e($line) ?><br><?php endforeach; ?>
                    </div>

                    <?php if ($o['note']): ?>
                        <span class="badge rounded-pill badge-warn align-self-start px-3 py-2 mb-2"><?= e($o['note']) ?></span>
                    <?php endif; ?>

                    <form method="post" action="<?= url('kitchen_step') ?>">
<?= csrf_field() ?>
                        <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <?= ['New' => 'Start cooking', 'Preparing' => 'Mark ready', 'Ready' => 'Mark served'][$status] ?>
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>

<script>
var started = Date.now();

function pad(number) {
    return String(number).padStart(2, '0');
}

function tick() {
    var extra = (Date.now() - started) / 1000;
    var tickets = document.querySelectorAll('.ticket');

    for (var i = 0; i < tickets.length; i++) {
        var secs = parseInt(tickets[i].dataset.secs) + extra;
        var minutes = secs / 60;
        var tone = minutes < 10 ? 'ok' : (minutes < 20 ? 'warn' : 'late');
        var label = minutes < 10 ? 'On time' : (minutes < 20 ? 'Hurry' : 'Late');
        var color = minutes < 10 ? '#6E9E78' : (minutes < 20 ? '#E9B949' : '#E07A5F');

        tickets[i].querySelector('.timer-time').textContent = pad(Math.floor(secs / 60)) + ':' + pad(Math.floor(secs % 60));
        tickets[i].querySelector('.ring-timer').style.background = 'conic-gradient(' + color + ' ' + Math.min(secs / 12, 100) + '%, #ECEAE4 0)';
        tickets[i].querySelector('.timer-label').className = 'badge rounded-pill badge-' + tone + ' px-3 py-2 mt-1 timer-label';
        tickets[i].querySelector('.timer-label').textContent = label;
    }
}

setInterval(tick, 1000);
setTimeout(function () { location.reload(); }, 10000);
</script>
