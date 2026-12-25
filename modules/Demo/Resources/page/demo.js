(function () {
    'use strict';

    var noticeTimer = 0;

    function all(place, selector) {
        return Array.from(place.querySelectorAll(selector));
    }

    function notice(text) {
        var box = document.querySelector('[data-notice]');
        box.textContent = 'Sample only: ' + text;
        clearTimeout(noticeTimer);
        noticeTimer = setTimeout(function () { box.textContent = ''; }, 4000);
    }

    /* Menu */

    /** On a phone the menu hangs under the top bar, wherever the page is scrolled to. */
    function openMenu(isOpen) {
        var menu = document.getElementById('menu');

        if (isOpen) {
            menu.style.top = document.querySelector('.top').getBoundingClientRect().bottom + 6 + 'px';
        }
        menu.classList.toggle('open', isOpen);
        document.querySelector('[data-do="menu"]').setAttribute('aria-expanded', String(isOpen));
    }

    function go(id) {
        var target = document.getElementById(id);

        all(document, '[data-screen]').forEach(function (screen) { screen.hidden = screen !== target; });
        all(document, 'nav [data-go]').forEach(function (button) {
            if (button.dataset.go === id) {
                button.setAttribute('aria-current', 'page');
            } else {
                button.removeAttribute('aria-current');
            }
        });
        openMenu(false);
        target.querySelector('h1').focus({ preventScroll: true });
        document.documentElement.scrollTop = 0;
        document.body.scrollTop = 0;
    }

    /* Tables */

    function statuses(block) {
        return all(block, 'select[data-find="status"] option').slice(1).map(function (option) { return option.textContent; });
    }

    function showStatus(row, known) {
        var status = row.querySelector('[data-status]');
        var place = status ? known.indexOf(status.textContent) : 0;

        if (status) {
            status.dataset.place = place === known.length - 1 ? 'last' : (place > 0 ? 'middle' : 'first');
            row.querySelector('[data-do="next-status"]').disabled = place === known.length - 1;
        }
    }

    function refresh(block) {
        var words = block.querySelector('[data-find="text"]').value.trim().toLowerCase();
        var filter = block.querySelector('[data-find="status"]');
        var wanted = filter ? filter.value : '';
        var rows = all(block, 'tbody tr');
        var shown = 0;

        rows.forEach(function (row) {
            var status = row.querySelector('[data-status]');
            var cells = all(row, 'td:not(:has(button))').map(function (cell) { return cell.textContent; });
            var fits = cells.join(' ').toLowerCase().indexOf(words) !== -1;
            row.hidden = !fits || (wanted !== '' && status.textContent !== wanted);
            shown += row.hidden ? 0 : 1;
        });
        block.querySelector('[data-empty]').hidden = shown !== 0;
        block.querySelector('[data-count]').textContent = 'Showing ' + shown + ' of ' + rows.length + ' sample entries';
    }

    function nextStatus(button) {
        var row = button.closest('tr');
        var block = button.closest('[data-kind]');
        var known = statuses(block);
        var status = row.querySelector('[data-status]');

        status.textContent = known[known.indexOf(status.textContent) + 1] || status.textContent;
        showStatus(row, known);
        refresh(block);
        notice('status is now "' + status.textContent + '".');
    }

    function addRow(block, values) {
        var known = statuses(block);
        var row = document.createElement('tr');
        var headings = all(block, 'thead th').map(function (cell) { return cell.textContent.trim().toLowerCase(); });

        headings.slice(0, known.length ? -2 : undefined).forEach(function (heading) {
            var cell = document.createElement('td');
            cell.textContent = values[heading] || '-';
            row.appendChild(cell);
        });

        if (known.length) {
            var pill = document.createElement('span');
            var button = document.createElement('button');
            pill.className = 'pill';
            pill.dataset.status = 'now';
            pill.textContent = known[0];
            button.type = 'button';
            button.className = 'small';
            button.dataset.do = 'next-status';
            button.textContent = 'Next status';
            [pill, button].forEach(function (item) {
                var cell = document.createElement('td');
                cell.appendChild(item);
                row.appendChild(cell);
            });
            showStatus(row, known);
        }

        row.className = 'new';
        block.querySelector('tbody').prepend(row);
        all(block, '[data-find]').forEach(function (field) { field.value = ''; });
        refresh(block);
    }

    /* Forms */

    function problem(type, name, input) {
        var value = input.value.trim();

        if (input.validity.badInput) {
            return type === 'date' ? 'Enter a full date.' : 'Enter a number.';
        }
        if (value === '') {
            return input.required ? (type === 'choice' ? 'Choose: ' : 'Enter: ') + name + '.' : '';
        }
        if (type === 'phone' && !/^(\+91)?[6-9]\d{9}$/.test(value.replace(/[\s-]/g, ''))) {
            return 'Enter a 10-digit mobile number.';
        }
        if (type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            return 'Enter an email address like name@business.in.';
        }
        return '';
    }

    function check(field) {
        var input = field.querySelector('input, select, textarea');
        var error = field.querySelector('[data-error]');
        var message = problem(field.dataset.field, field.querySelector('[data-name]').textContent, input);

        error.textContent = message;
        error.hidden = message === '';
        input.setAttribute('aria-invalid', String(message !== ''));
        return message === '';
    }

    function send(form) {
        var fields = all(form, '[data-field]');
        var wrong = fields.filter(function (field) { return !check(field); });
        var done = form.querySelector('[data-done]');
        var values = {};

        done.hidden = wrong.length !== 0;
        if (wrong.length) {
            wrong[0].scrollIntoView({ block: 'center' });
            wrong[0].querySelector('input, select, textarea').focus({ preventScroll: true });
            return;
        }

        fields.forEach(function (field) {
            var value = field.querySelector('input, select, textarea').value.trim();
            var name = field.querySelector('[data-name]').textContent.trim().toLowerCase();
            values[name] = field.dataset.field === 'date' ? value.split('-').reverse().join('/') : value;
        });
        if (form.dataset.addsTo) {
            addRow(document.getElementById(form.dataset.addsTo), values);
        }
        form.reset();
        notice('nothing was sent.');
    }

    /* Cards and workflows */

    function choose(button) {
        var block = button.closest('[data-kind]');
        var isChosen = button.getAttribute('aria-pressed') !== 'true';

        button.setAttribute('aria-pressed', String(isChosen));
        block.querySelector('[data-count]').textContent = all(block, '[aria-pressed="true"]').length + ' chosen';
        notice(button.closest('.card').querySelector('h3').textContent + (isChosen ? ' is chosen.' : ' is no longer chosen.'));
    }

    function step(button) {
        var steps = all(button.closest('[data-kind]'), '[data-step]');
        var place = steps.findIndex(function (item) { return item.dataset.step === 'current'; });

        if (place === -1) {
            steps.forEach(function (item, index) {
                item.dataset.step = index === 0 ? 'current' : 'open';
                item.querySelector('[data-result]').hidden = true;
            });
        } else {
            steps[place].dataset.step = 'done';
            steps[place].querySelector('[data-result]').hidden = false;
            if (steps[place + 1]) {
                steps[place + 1].dataset.step = 'current';
            }
        }
        button.textContent = place === steps.length - 1 ? 'Start again' : 'Do this step';
    }

    /* Start */

    var actions = {
        'menu': function (button) { openMenu(button.getAttribute('aria-expanded') !== 'true'); },
        'next-status': nextStatus,
        'send': function (button) { send(button.closest('form')); },
        'choose': choose,
        'step': step
    };

    document.addEventListener('click', function (event) {
        var button = event.target.closest('button');

        if (!event.target.closest('#menu, [data-do="menu"]')) {
            openMenu(false);
        }
        if (button && button.dataset.go) {
            go(button.dataset.go);
            // "See the entry" also goes to the table, which can be far down the same screen.
            if (button.closest('form')) {
                document.getElementById(button.closest('form').dataset.addsTo).scrollIntoView({ block: 'start' });
            }
        } else if (button && button.dataset.do) {
            actions[button.dataset.do](button);
        }
    });
    document.addEventListener('submit', function (event) { event.preventDefault(); });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            openMenu(false);
        }
        if (event.key === 'Enter' && event.target.matches('form input')) {
            event.preventDefault();
            send(event.target.closest('form'));
        }
    });
    document.addEventListener('input', function (event) {
        var field = event.target.closest('[data-field]');

        if (event.target.matches('[data-find]')) {
            refresh(event.target.closest('[data-kind]'));
        } else if (field && !field.querySelector('[data-error]').hidden) {
            check(field);
        }
    });
    all(document, '[data-kind="table"]').forEach(function (block) {
        var known = statuses(block);
        all(block, 'tbody tr').forEach(function (row) { showStatus(row, known); });
        refresh(block);
    });
}());
