(function () {
    'use strict';

    // Mobile menu
    var menuBtn = document.querySelector('[data-menu]');
    if (menuBtn) {
        menuBtn.addEventListener('click', function () {
            var open = document.body.classList.toggle('menu-open');
            menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // Photo gallery
    var main = document.getElementById('mainPic');
    document.querySelectorAll('.thumbs button').forEach(function (b) {
        b.addEventListener('click', function () {
            main.src = b.dataset.src;
            document.querySelectorAll('.thumbs button').forEach(function (x) { x.classList.toggle('on', x === b); });
        });
    });

    // Page tabs
    document.querySelectorAll('[data-tabs]').forEach(function (bar) {
        var tabs = bar.querySelectorAll('[data-tab]');
        var panels = document.querySelectorAll('[data-panel]');
        var show = function (name) {
            tabs.forEach(function (t) {
                var on = t.dataset.tab === name;
                t.classList.toggle('on', on);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            panels.forEach(function (p) { p.hidden = p.dataset.panel !== name; });
        };
        tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.dataset.tab); }); });
        show('ov');
    });

    // Other model
    document.querySelectorAll('[data-other-toggle]').forEach(function (select) {
        var box = document.getElementById(select.dataset.otherToggle);
        var input = box.querySelector('input');
        var update = function () {
            var other = select.value === '0';
            box.hidden = !other;
            input.required = other;
            input.disabled = !other;
        };
        select.addEventListener('change', update);
        update();
    });

    // Checkout totals
    var summary = document.querySelector('[data-summary]');
    if (summary) {
        var block = document.getElementById('address-block');
        var address = document.getElementById('delivery_address');
        var paperwork = document.querySelector('[data-paperwork]');
        var n = function (key) { return parseInt(summary.dataset[key], 10) || 0; };
        var fmt = function (x) { return summary.dataset.currency + ' ' + x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ','); };
        var out = function (key, value) { summary.querySelector('[data-out="' + key + '"]').textContent = fmt(value); };
        var update = function () {
            var deliver = document.querySelector('[data-delivery]:checked').value === 'deliver';
            var full = document.querySelector('[data-plan]:checked').value === 'full';
            var delivery = deliver ? n('deliveryFee') : 0;
            var paper = paperwork.checked ? n('paperworkFee') : 0;
            var total = n('price') + n('import') + delivery + paper;
            // Deposit rule
            var deposit = Math.min(total, Math.max(100, Math.ceil(total * n('pct') / 100 / 100) * 100));
            var now = full ? total : deposit;
            block.hidden = !deliver;
            address.disabled = !deliver;
            address.required = deliver;
            out('delivery', delivery);
            out('paperwork', paper);
            out('total', total);
            out('now', now);
            out('later', total - now);
        };
        document.querySelectorAll('[data-delivery], [data-plan], [data-paperwork]').forEach(function (r) { r.addEventListener('change', update); });
        update();
    }

    // Test payment
    var methods = document.querySelectorAll('[data-paymethod]');
    if (methods.length) {
        var label = document.querySelector('label[for="number"]');
        var input = document.getElementById('number');
        var setLabel = function () {
            var card = document.querySelector('[data-paymethod]:checked').value === 'card';
            label.textContent = card ? label.dataset.labelCard : label.dataset.labelMobile;
            input.autocomplete = card ? 'cc-number' : 'tel';
        };
        methods.forEach(function (m) { m.addEventListener('change', setLabel); });
        setLabel();
    }

    // Print
    document.querySelectorAll('[data-print]').forEach(function (b) {
        b.addEventListener('click', function () { window.print(); });
    });
})();

// Less motion
(function () {
    var v = document.querySelector('[data-hero-video]');
    if (v && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        v.removeAttribute('autoplay');
        v.pause();
    }
})();

// Model fields
(function () {
    var model = document.getElementById('model');
    var known = document.querySelector('[data-model-known]');
    var other = document.querySelector('[data-model-other]');
    if (!model || !known || !other) { return; }
    var update = function () {
        var isOther = model.value === 'other';
        known.hidden = isOther || model.value === '';
        other.hidden = !isOther;
        document.getElementById('name').required = isOther;
    };
    model.addEventListener('change', update);
    update();
})();
