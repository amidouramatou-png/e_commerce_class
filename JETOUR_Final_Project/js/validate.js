/*
 * AI declaration
 * Live validation: AI helped me understand, I tested it.
 */
(function () {
    'use strict';

    // Regex rules
    var patterns = {
        // Name regex
        name: /^[\p{L}][\p{L}\s'’.-]{1,119}$/u,
        // Email regex
        email: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
        // Phone regex
        phone: /^\+?[\d\s.()-]{8,20}$/,
        // Positive number
        positive: /^[1-9]\d*$/,
        // Stock number
        order: /^\d{1,3}$/
    };

    function check(input) {
        var value = input.value.trim();
        var rule = input.dataset.rule;

        if (input.disabled) { return true; }
        if (input.type === 'checkbox') { return !input.required || input.checked; }
        if (input.type === 'file') { return !input.required || input.files.length > 0; }
        if (input.type === 'radio') {
            return !input.required || input.form.querySelector('input[name="' + input.name + '"]:checked') !== null;
        }

        if (input.required && value === '') { return false; }
        if (value === '' && !input.required) { return true; }

        if (rule === 'password') {
            var min = parseInt(input.dataset.min || '10', 10);
            // Strong password
            var strong = new RegExp('^(?=.*\\p{L})(?=.*\\d).{' + min + ',}$', 'u');
            return strong.test(input.value) && input.value.length <= 72;
        }
        if (rule === 'match') {
            var other = document.getElementById(input.dataset.match);
            return other !== null && input.value === other.value;
        }
        if (rule === 'money') {
            // Money amount
            var digits = value.replace(/[\s.,]/g, '');
            var min = parseInt(input.dataset.min || '0', 10);
            return /^\d{1,9}$/.test(digits) && parseInt(digits, 10) >= min && parseInt(digits, 10) <= 100000000;
        }
        if (rule === 'length') {
            var n = value.length;
            return n >= parseInt(input.dataset.min || '0', 10) && n <= parseInt(input.dataset.max || '100000', 10);
        }
        if (patterns[rule]) {
            return patterns[rule].test(value);
        }
        return true;
    }

    function showError(input, ok) {
        var field = input.closest('.field') || input.parentNode;
        var box = field.querySelector(':scope > .field-error');
        if (ok) {
            field.classList.remove('invalid');
            if (box) { box.remove(); }
            return;
        }
        field.classList.add('invalid');
        if (!box) {
            box = document.createElement('div');
            box.className = 'field-error';
            field.appendChild(box);
        }
        box.textContent = input.dataset.error || 'Please check this field.';   // safe text
    }

    // Show password
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.dataset.togglePassword);
            if (!input) { return; }
            var show = input.type === 'password';          // show it
            input.type = show ? 'text' : 'password';
            button.classList.toggle('is-visible', show);
            button.setAttribute('aria-pressed', show ? 'true' : 'false');
            button.setAttribute('aria-label', show ? button.dataset.labelHide : button.dataset.labelShow);
        });
    });

    // Passwords match
    document.querySelectorAll('[data-match-status]').forEach(function (box) {
        var confirm = document.getElementById(box.dataset.matchStatus);
        var original = document.getElementById(box.dataset.matchWith);
        if (!confirm || !original) { return; }

        function update() {
            if (confirm.value === '') {             // empty field
                box.textContent = '';
                box.className = 'match-status';
                return;
            }
            var same = confirm.value === original.value;
            box.textContent = same ? box.dataset.ok : box.dataset.bad;
            box.className = 'match-status ' + (same ? 'is-ok' : 'is-bad');
        }
        confirm.addEventListener('input', update);
        original.addEventListener('input', update);
    });

    // Password checklist
    document.querySelectorAll('[data-password-rules]').forEach(function (list) {
        var input = document.getElementById(list.dataset.passwordRules);
        if (!input) { return; }
        var tests = {
            length: function (v, li) { return v.length >= parseInt(li.dataset.min || '10', 10); },
            letter: function (v) { return /\p{L}/u.test(v); },
            number: function (v) { return /\d/.test(v); }
        };
        input.addEventListener('input', function () {
            list.querySelectorAll('[data-check]').forEach(function (li) {
                var test = tests[li.dataset.check];
                li.classList.toggle('is-ok', test ? test(input.value, li) : false);
            });
        });
    });

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        var inputs = form.querySelectorAll('[data-rule], [required]');

        // Check field
        inputs.forEach(function (input) {
            input.addEventListener('blur', function () {
                if (input.value !== '') { showError(input, check(input)); }
            });
            // Clear error
            input.addEventListener('input', function () {
                var field = input.closest('.field') || input.parentNode;
                if (field.classList.contains('invalid') && check(input)) { showError(input, true); }
            });
            input.addEventListener('change', function () {
                var field = input.closest('.field') || input.parentNode;
                if (field.classList.contains('invalid') && check(input)) { showError(input, true); }
            });
        });

        // Check form
        form.addEventListener('submit', function (event) {
            var firstBad = null;
            inputs.forEach(function (input) {
                var ok = check(input);
                showError(input, ok);
                if (!ok && !firstBad) { firstBad = input; }
            });

            if (firstBad) {
                event.preventDefault();   // stop form
                firstBad.focus();
                return;
            }

            // Loading button
            var button = form.querySelector('button[type="submit"]');
            if (button && button.dataset.loading) {
                button.disabled = true;
                button.textContent = button.dataset.loading;
            }
        });
    });

    // Confirm delete
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (event.defaultPrevented) { return; }          // form invalid
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
})();
