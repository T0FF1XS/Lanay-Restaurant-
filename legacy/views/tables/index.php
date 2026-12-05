<div class="d-flex flex-wrap gap-2 mb-3">
    <span class="badge rounded-pill bg-white text-dark border border-2 fs-6 px-3 py-2">Free</span>
    <span class="badge rounded-pill badge-warn fs-6 px-3 py-2">Ordering</span>
    <span class="badge rounded-pill badge-ok fs-6 px-3 py-2">Eating</span>
</div>

<div class="row g-3">
    <?php foreach ($tables as $t): ?>
        <div class="col-6 col-md-4 col-lg-3">
            <a class="tile tile-<?= strtolower($t['state']) ?>" href="<?= url('order', ['table' => $t['table_no']]) ?>">
                <?= seats_svg(min($t['guests'], 4)) ?>
                <b>Table <?= $t['table_no'] ?></b>
                <span class="small"><?= $t['state'] == 'Free' ? 'Tap to start' : e($t['guests']) . ' guests, ' . e($t['mins']) . ' min' ?></span>
                <span class="badge rounded-pill align-self-start px-3 py-2 <?= $t['state'] == 'Free' ? 'bg-light text-dark' : 'bg-white text-dark' ?>"><?= $t['state'] ?></span>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<script>
setTimeout(function () { location.reload(); }, 10000);
</script>
