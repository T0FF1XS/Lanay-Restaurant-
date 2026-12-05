<div class="row g-4">

    <div class="col-lg-7 col-xl-8">
        <div class="d-flex flex-wrap gap-2 mb-3" id="cats">
            <button type="button" class="btn btn-sm cat active" onclick="showCategory(0, this)">All</button>
            <?php foreach ($categories as $c): ?>
                <button type="button" class="btn btn-sm cat" onclick="showCategory(<?= $c['category_id'] ?>, this)"><?= e($c['category_name']) ?></button>
            <?php endforeach; ?>
        </div>

        <div class="row g-3">
            <?php foreach ($items as $m): ?>
                <div class="col-6 col-md-4 col-xl-3 menu-col" data-cat="<?= $m['category_id'] ?>">
                    <button type="button" class="item" id="item-<?= $m['item_id'] ?>"
                            data-name="<?= e($m['item_name']) ?>" data-price="<?= $m['price'] ?>"
                            <?= $m['is_available'] ? '' : 'disabled' ?> onclick="addToCart(<?= $m['item_id'] ?>)">
                        <span class="qty-badge" id="badge-<?= $m['item_id'] ?>"></span>
                        <?= art($m['category_name']) ?>
                        <b><?= e($m['item_name']) ?></b>
                        <?php if ($m['is_available']): ?>
                            <span><?= money($m['price']) ?></span>
                        <?php else: ?>
                            <span class="badge rounded-pill badge-late align-self-start px-3 py-2">Sold out</span>
                        <?php endif; ?>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="col-lg-5 col-xl-4">
        <div class="card p-3">
            <form method="post" action="<?= url('order_save') ?>" id="order-form">
<?= csrf_field() ?>
                <input type="hidden" name="table_no" value="<?= $table ?>">
                <input type="hidden" name="cart" id="cart-input">
                <input type="hidden" name="guests" id="guests-input" value="2">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <b class="fs-5">Guests</b>
                    <span class="d-flex align-items-center gap-3">
                        <button type="button" class="btn round-btn" onclick="changeGuests(-1)" aria-label="Fewer guests">−</button>
                        <b class="fs-5" id="guests">2</b>
                        <button type="button" class="btn round-btn" onclick="changeGuests(1)" aria-label="More guests">+</button>
                    </span>
                </div>

                <div id="lines" class="d-grid gap-3 mb-3"></div>

                <b class="d-block mb-2">Quick notes</b>
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <?php foreach (['No wasabi', 'Less spicy', 'Allergy', 'Rush'] as $n): ?>
                        <button type="button" class="btn btn-sm note" onclick="this.classList.toggle('active'); buildNote()"><?= $n ?></button>
                    <?php endforeach; ?>
                </div>
                <input class="form-control mb-3" id="note-extra" placeholder="Other note for the kitchen" oninput="buildNote()" aria-label="Note for the kitchen">
                <input type="hidden" name="note" id="note">

                <div class="d-flex justify-content-between align-items-center border-top border-2 pt-3 mb-3">
                    <b class="fs-4">Total</b>
                    <b class="fs-4" id="total">₱0.00</b>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100 mb-2">Send to kitchen</button>
                <a class="btn btn-outline-dark w-100" href="<?= url('tables') ?>">Back to tables</a>
            </form>

            <form method="post" action="<?= url('table_close') ?>" class="mt-3" onsubmit="return confirm('Clear this table? Open orders will be marked as paid.')">
<?= csrf_field() ?>
                <input type="hidden" name="table_no" value="<?= $table ?>">
                <button type="submit" class="btn btn-outline-dark btn-sm w-100">Clear this table</button>
            </form>
        </div>
    </div>
</div>

<script>
var cart = [];
var guests = 2;

function showCategory(id, button) {
    var buttons = document.querySelectorAll('#cats .cat');
    for (var i = 0; i < buttons.length; i++) {
        buttons[i].classList.remove('active');
    }
    button.classList.add('active');

    var cols = document.querySelectorAll('.menu-col');
    for (var j = 0; j < cols.length; j++) {
        cols[j].style.display = (id == 0 || cols[j].dataset.cat == id) ? '' : 'none';
    }
}

function findInCart(id) {
    for (var i = 0; i < cart.length; i++) {
        if (cart[i].item_id == id) {
            return i;
        }
    }
    return -1;
}

function addToCart(id) {
    var index = findInCart(id);
    if (index >= 0) {
        cart[index].quantity++;
    } else {
        var data = document.getElementById('item-' + id).dataset;
        cart.push({ item_id: id, name: data.name, price: parseFloat(data.price), quantity: 1 });
    }
    showCart();
}

function changeQty(id, amount) {
    var index = findInCart(id);
    cart[index].quantity += amount;
    if (cart[index].quantity < 1) {
        cart.splice(index, 1);
    }
    showCart();
}

function changeGuests(amount) {
    guests = Math.max(1, guests + amount);
    document.getElementById('guests').textContent = guests;
    document.getElementById('guests-input').value = guests;
}

function buildNote() {
    var parts = [];
    var chosen = document.querySelectorAll('.note.active');
    for (var i = 0; i < chosen.length; i++) {
        parts.push(chosen[i].textContent);
    }
    var extra = document.getElementById('note-extra').value.trim();
    if (extra) {
        parts.push(extra);
    }
    document.getElementById('note').value = parts.join(', ');
}

function money(amount) {
    return '₱' + amount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function showCart() {
    var box = document.getElementById('lines');
    var total = 0;
    box.innerHTML = '';

    var badges = document.querySelectorAll('.qty-badge');
    for (var b = 0; b < badges.length; b++) {
        badges[b].textContent = '';
        badges[b].parentNode.classList.remove('picked');
    }

    if (!cart.length) {
        box.innerHTML = '<p class="text-secondary m-0">Tap an item to add it.</p>';
    }

    for (var i = 0; i < cart.length; i++) {
        var item = cart[i];
        total += item.price * item.quantity;

        var row = document.createElement('div');
        row.className = 'd-flex justify-content-between align-items-center gap-2';

        var name = document.createElement('span');
        name.className = 'flex-grow-1';
        name.textContent = item.name;

        var controls = document.createElement('span');
        controls.className = 'd-flex align-items-center gap-2';
        controls.innerHTML = '<button type="button" class="btn round-btn" aria-label="Remove one" onclick="changeQty(' + item.item_id + ', -1)">−</button>'
            + '<b>' + item.quantity + '</b>'
            + '<button type="button" class="btn round-btn" aria-label="Add one" onclick="changeQty(' + item.item_id + ', 1)">+</button>';

        var price = document.createElement('b');
        price.className = 'text-end price-col';
        price.textContent = money(item.price * item.quantity);

        row.appendChild(name);
        row.appendChild(controls);
        row.appendChild(price);
        box.appendChild(row);

        var badge = document.getElementById('badge-' + item.item_id);
        badge.textContent = item.quantity;
        badge.parentNode.classList.add('picked');
    }

    document.getElementById('total').textContent = money(total);
    document.getElementById('cart-input').value = JSON.stringify(cart);
}

showCart();
</script>
