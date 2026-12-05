<?php if ($isOwner): ?>
<div class="card mb-4">
    <div class="card-header bg-transparent border-0 pt-3 fw-semibold fs-5"><?= $edit ? 'Edit Item' : 'Add Item' ?></div>
    <div class="card-body">
        <form method="post" action="<?= url('menu_save') ?>" class="row g-3">
<?= csrf_field() ?>
            <input type="hidden" name="item_id" value="<?= e($edit['item_id'] ?? '') ?>">
            <div class="col-md-5">
                <label class="form-label">Name</label>
                <input name="item_name" class="form-control" required value="<?= e($edit['item_name'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select" required>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['category_id'] ?>" <?= ($edit['category_id'] ?? 0) == $c['category_id'] ? 'selected' : '' ?>>
                            <?= e($c['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Price</label>
                <input type="number" step="0.01" min="0.01" name="price" class="form-control" required value="<?= e($edit['price'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Portions per day</label>
                <input type="number" min="0" name="portions_left" class="form-control" placeholder="No limit" value="<?= e($edit['portions_left'] ?? '') ?>">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Save</button>
                <?php if ($edit): ?><a href="<?= url('menu') ?>" class="btn btn-outline-dark">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php else: ?>
<p class="text-secondary fs-5">Switch an item off and waiters can no longer order it.</p>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th>Item</th><th>Category</th><th>Price</th><th>Portions left</th><th>Available</th><?php if ($isOwner): ?><th></th><?php endif; ?></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $m): ?>
                    <tr class="<?= $m['is_available'] ? '' : 'text-secondary' ?>">
                        <td class="fw-semibold"><?= e($m['item_name']) ?></td>
                        <td><?= e($m['category_name']) ?></td>
                        <td><?= money($m['price']) ?></td>
                        <td><?= $m['portions_left'] === null ? 'No limit' : $m['portions_left'] ?></td>
                        <td>
                            <form method="post" action="<?= url('menu_toggle') ?>">
<?= csrf_field() ?>
                                <input type="hidden" name="toggle" value="<?= $m['item_id'] ?>">
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input" type="checkbox" role="switch" onchange="this.form.submit()" <?= $m['is_available'] ? 'checked' : '' ?> aria-label="<?= e($m['item_name']) ?> available">
                                </div>
                            </form>
                        </td>
                        <?php if ($isOwner): ?>
                            <td class="text-end">
                                <a class="btn btn-outline-dark btn-sm" href="<?= url('menu', ['edit' => $m['item_id']]) ?>">Edit</a>
                                <form method="post" action="<?= url('menu_delete') ?>" class="d-inline" onsubmit="return confirm('Delete this item?')">
<?= csrf_field() ?>
                                    <input type="hidden" name="delete" value="<?= $m['item_id'] ?>">
                                    <button type="submit" class="btn btn-outline-dark btn-sm">Delete</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
