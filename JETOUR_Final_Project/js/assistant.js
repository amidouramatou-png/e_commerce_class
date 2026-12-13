/*
 * AI declaration
 * Guided assistant steps: helping by AI, AI explained it to me and debugged it.
 */
(function () {
    'use strict';

    // Guided assistant
    var box = document.getElementById('bot');
    if (!box) { return; }
    var T = JSON.parse(box.dataset.texts);
    var cars = JSON.parse(box.dataset.catalog);
    var log = document.getElementById('bot-log');
    var input = document.getElementById('bot-input');
    var form = document.getElementById('bot-form');
    // Show chat
    log.hidden = false;
    input.hidden = false;
    var who = box.dataset.who;
    var KEY = 'jetour_assistant';
    var a = {};
    var shown = [];

    var say = function (text, cls) {
        var p = document.createElement('div');
        p.className = 'msg ' + (cls || 'from-bot');
        p.textContent = text;                       // safe text
        log.appendChild(p);
        log.scrollTop = log.scrollHeight;
        return p;
    };
    var you = function (text) { say(text, 'from-you'); };
    var clear = function () { input.textContent = ''; };
    var fmt = function (n) { return 'GH₵ ' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ','); };
    var save = function () { try { sessionStorage.setItem(KEY, JSON.stringify(a)); } catch (e) { /* storage not available */ } };

    // Answer buttons
    var choices = function (list, done) {
        clear();
        var row = document.createElement('div');
        row.className = 'bot-choices';
        list.forEach(function (c) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'chip';
            b.textContent = c[0];
            b.addEventListener('click', function () { you(c[0]); clear(); done(c[1]); });
            row.appendChild(b);
        });
        input.appendChild(row);
        var first = row.querySelector('button');
        if (first) { first.focus({ preventScroll: true }); }
    };

    // Text field
    var ask = function (placeholder, test, error, done, optional) {
        clear();
        var f = document.createElement('form');
        f.className = 'bot-type';
        var field = document.createElement(optional ? 'textarea' : 'input');
        field.placeholder = placeholder;
        field.setAttribute('aria-label', placeholder);
        field.maxLength = optional ? 1000 : 20;
        if (!optional) { field.inputMode = 'numeric'; }
        var b = document.createElement('button');
        b.type = 'submit';
        b.className = 'btn sm';
        b.textContent = T.ok;
        f.appendChild(field);
        f.appendChild(b);
        if (optional) {
            var skip = document.createElement('button');
            skip.type = 'button';
            skip.className = 'btn ghost sm';
            skip.textContent = T.skip;
            skip.addEventListener('click', function () { you(T.skip); clear(); done(''); });
            f.appendChild(skip);
        }
        var err = document.createElement('p');
        err.className = 'field-error';
        err.hidden = true;
        f.appendChild(err);
        f.addEventListener('submit', function (e) {
            e.preventDefault();
            var v = field.value.trim();
            if (!test(v)) { err.textContent = error; err.hidden = false; field.focus(); return; }
            you(v);
            clear();
            done(v);
        });
        input.appendChild(f);
        field.focus({ preventScroll: true });
    };

    // Questions
    // Budget steps
    var STEPS = [150000, 250000, 400000];
    var stepBudget = function () {
        say(T.q_budget);
        var list = STEPS.map(function (n) { return [T.up_to.replace('{n}', fmt(n)), n]; });
        list.push([T.more_than.replace('{n}', fmt(STEPS[STEPS.length - 1])), STEPS[STEPS.length - 1] * 3]);
        list.push([T.budget_other, 0]);
        choices(list, function (v) {
            if (v > 0) { a.budget = v; stepSeats(); return; }
            ask(T.budget_ph, function (x) { return /^[1-9]\d{0,9}$/.test(x.replace(/[\s.,]/g, '')); }, T.budget_err, function (x) {
                a.budget = parseInt(x.replace(/[\s.,]/g, ''), 10); stepSeats();
            });
        });
    };
    var stepSeats = function () {
        say(T.q_seats);
        choices([2, 5, 7].map(function (n) { return [T.seats_n.replace('{n}', n), n]; }), function (v) { a.seats = v; stepUsage(); });
    };
    var stepUsage = function () {
        say(T.q_usage);
        choices(['city', 'family', 'offroad', 'long_trips', 'business'].map(function (u) { return [T['usage_' + u], u]; }), function (v) { a.usage = v; stepFuel(); });
    };
    var stepFuel = function () {
        say(T.q_fuel);
        choices(['any', 'petrol', 'diesel', 'hybrid', 'electric'].map(function (f) { return [T['fuel_' + f], f]; }), function (v) { a.fuel = v; stepOrigin(); });
    };
    var stepOrigin = function () {
        say(T.q_origin);
        say(T.origin_hint, 'from-bot soft');
        choices(['any', 'benin', 'china'].map(function (o) { return [T['origin_' + o], o]; }), function (v) { a.origin = v; save(); results(); });
    };

    // Matching cars
    var score = function (c) {
        var s = 0;
        if (c.price <= a.budget) { s += 4; } else if (c.price <= a.budget * 1.1) { s += 1; } else { return -1; }
        if (c.seats < a.seats) { return -1; }
        if (a.fuel !== 'any') { if (c.fuel !== a.fuel) { return -1; } s += 2; }
        if (a.usage === 'offroad' && c.drive !== '2wd') { s += 2; }
        if (a.usage === 'family' && c.seats >= 7) { s += 2; }
        if (a.usage === 'long_trips' && (c.fuel === 'diesel' || c.fuel === 'hybrid')) { s += 1; }
        if (c.stock > 0) { s += 1; }
        return s + c.price / a.budget;          // closest first
    };
    var card = function (c) {
        var el = document.createElement('a');
        el.className = 'bot-car';
        el.href = c.link;
        var img = document.createElement('img');
        img.src = c.pic; img.alt = '';
        img.addEventListener('error', function () { img.src = box.dataset.nophoto; }, { once: true }); img.width = 120; img.height = 80; img.loading = 'lazy';
        var body = document.createElement('span');
        var name = document.createElement('b'); name.textContent = c.name;
        var line = document.createElement('small'); line.textContent = c.tagline;
        var price = document.createElement('em');
        price.textContent = c.priceText + (c.price > a.budget ? ' · ' + T.over : '');
        var info = document.createElement('small');
        info.textContent = (c.stock > 0 ? T.in_stock : T.lead.replace('{n}', c.days)) + ' · ' + T.seats_n.replace('{n}', c.seats) + ' · ' + T['fuel_' + c.fuel];
        [name, line, price, info].forEach(function (x) { body.appendChild(x); });
        el.appendChild(img);
        el.appendChild(body);
        return el;
    };
    var results = function () {
        clear();
        var wait = say(T.thinking, 'from-bot typing');
        setTimeout(function () {
            wait.remove();
            shown = cars.map(function (c) { return { c: c, s: score(c) }; }).filter(function (x) { return x.s >= 0; })
                .sort(function (x, y) { return y.s - x.s; }).slice(0, 3).map(function (x) { return x.c; });
            if (shown.length) {
                say(T.found);
                var list = document.createElement('div');
                list.className = 'msg from-bot bot-cars';
                shown.forEach(function (c) { list.appendChild(card(c)); });
                log.appendChild(list);
                say(T.price_note, 'from-bot soft');
            } else {
                say(T.none);
            }
            log.scrollTop = log.scrollHeight;
            say(T.q_send);
            choices([[T.yes, 'yes'], [T.restart, 'restart']], function (v) { if (v === 'restart') { restart(); } else { stepContact(); } });
        }, 700);
    };

    // Send request
    var stepContact = function () {
        if (who === 'admin') { say(T.admin); choices([[T.restart, 'restart']], restart); return; }
        if (who !== 'client') {
            say(T.login_needed);
            clear();
            var row = document.createElement('div');
            row.className = 'bot-choices';
            [[T.login, box.dataset.login], [T.register, box.dataset.register]].forEach(function (l, i) {
                var link = document.createElement('a');
                link.className = i === 0 ? 'btn sm' : 'btn ghost sm';
                link.href = l[1];
                link.textContent = l[0];
                row.appendChild(link);
            });
            input.appendChild(row);
            return;
        }
        say(T.q_phone);
        var known = box.dataset.phone;
        var askPhone = function () {
            ask('+227 90 00 00 00', function (x) { return /^\+?\d{8,15}$/.test(x.replace(/[\s.\-()]/g, '')); }, T.phone_err, function (x) {
                a.phone = x.replace(/[\s.\-()]/g, ''); stepDetails();
            });
        };
        if (known) {
            choices([[known, known], [T.other_phone, '']], function (v) { if (v) { a.phone = v; stepDetails(); } else { askPhone(); } });
        } else {
            askPhone();
        }
    };
    var stepDetails = function () {
        say(T.q_details);
        ask(T.details_ph, function () { return true; }, '', function (x) { a.details = x; send(); }, true);
    };
    var send = function () {
        clear();
        say(T.sending, 'from-bot typing');
        var names = shown.map(function (c) { return c.name; }).join(', ');
        var set = function (n, v) { form.querySelector('[name="' + n + '"]').value = v; };
        set('budget', a.budget);
        set('seats_needed', a.seats);
        set('usage_type', a.usage);
        set('fuel_pref', a.fuel);
        set('origin_pref', a.origin);
        set('phone', a.phone);
        set('details', (T.details_auto.replace('{list}', names || '—') + (a.details ? '\n' + a.details : '')).slice(0, 1500));
        try { sessionStorage.removeItem(KEY); } catch (e) { /* nothing */ }
        form.submit();
    };

    var restart = function () {
        a = {};
        shown = [];
        try { sessionStorage.removeItem(KEY); } catch (e) { /* nothing */ }
        log.textContent = '';
        start();
    };

    var start = function () {
        say(T.hello);
        stepBudget();
    };

    // Restore answers
    var kept = null;
    try { kept = JSON.parse(sessionStorage.getItem(KEY) || 'null'); } catch (e) { kept = null; }
    if (kept && kept.budget && kept.seats && kept.usage && kept.fuel && kept.origin) {
        a = kept;
        say(T.hello);
        results();
    } else {
        start();
    }
})();
