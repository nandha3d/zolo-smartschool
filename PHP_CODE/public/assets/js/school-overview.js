(() => {
    const root = document.getElementById('school-overview');
    if (!root) return;
    const get = id => root.querySelector('#so-' + id);
    const node = (tag, text, cls) => {
        const el = document.createElement(tag);
        if (text != null) el.textContent = text;
        if (cls) el.className = cls;
        return el;
    };
    const row = (name, value) => {
        const el = node('div', null, 'so-row');
        el.append(node('span', name), node('small', value));
        return el;
    };
    const state = (target, label, icon = 'inbox') => {
        const box = node('div', null, 'so-empty');
        const symbol = node('span', icon, 'ms');
        symbol.setAttribute('aria-hidden', 'true');
        box.append(symbol, label);
        target.replaceChildren(box);
        return box;
    };
    const requests = new WeakMap();
    async function load(target, path, render) {
        requests.get(target)?.abort();
        const controller = new AbortController();
        requests.set(target, controller);
        state(target, 'Loading…', 'hourglass_empty');
        const timeout = setTimeout(() => controller.abort(), 15000);
        try {
            const response = await fetch(root.dataset.root + path, {
                signal: controller.signal, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const json = await response.json();
            if (!response.ok || json.error || json.data == null) throw Error();
            if (requests.get(target) !== controller) return;
            target.replaceChildren();
            render(json.data);
        } catch {
            if (requests.get(target) !== controller) return;
            const retry = node('button', 'Retry');
            retry.type = 'button';
            retry.onclick = () => load(target, path, render);
            state(target, 'Unable to load records', 'cloud_off').append(retry);
        } finally {
            clearTimeout(timeout);
        }
    }
    const bind = (id, callback) => {
        const input = get(id);
        if (!input) return;
        input.onchange = () => callback(input.value, input.selectedOptions[0]);
        input.onchange();
    };
    const plot = get('plot');
    function chart(items, expenses) {
        const fmt = n => (expenses ? root.dataset.currency + ' ' : '') + n.toLocaleString('en-IN', {maximumFractionDigits:2});
        const sum = items.reduce((total, item) => total + item.count, 0);
        const max = Math.max(0, ...items.map(item => item.count));
        get('total').textContent = fmt(sum) + (expenses ? ' spent' : ' students');
        if (!items.length) return state(plot, expenses ? 'No expenses in this session' : 'No classes available', 'bar_chart');
        items.forEach(({label, count}, index) => {
            const short = expenses ? label.slice(0,3) : label.split(' - ')[0].replace(/^class\s+/i, '');
            const col = node('button', null, 'so-column');
            col.type = 'button';
            col.title = label + ' · ' + fmt(count);
            col.setAttribute('aria-label', col.title);
            col.setAttribute('aria-pressed','false');
            const track = node('span');
            const bar = node('i');
            bar.style.height = (max ? 80 * count / max : 0) + '%';
            if (!expenses) track.append(node('b', count));
            track.append(bar);
            col.append(track, short);
            col.onclick = () => {
                plot.querySelector('[aria-pressed=true]')?.setAttribute('aria-pressed', 'false');
                col.setAttribute('aria-pressed','true');
                get('detail').textContent = col.title;
            };
            plot.append(col);
            if (index === items.findIndex(item => item.count === max)) col.click();
        });
    }
    function showPlot(mode) {
        requests.get(plot)?.abort();
        requests.delete(plot);
        plot.replaceChildren();
        get('detail').textContent = get('total').textContent = '';
        const expenses = mode === 'expenses';
        root.querySelectorAll('[data-plot]').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.plot === mode)));
        get('plot-title').textContent = expenses ? 'Monthly expenses' : 'Students by class';
        get('year').hidden = !expenses;
        if (!expenses) return chart(JSON.parse(root.querySelector('.so-chart').dataset.classes), false);
        if (!get('year').value) return state(plot, 'No session available');
        load(plot, '/expense/filter/' + get('year').value, data => {
            chart(data.expense_months.map((label, i) => ({label, count:Number(data.expense_amount[i])})), true);
        });
    }
    root.querySelectorAll('[data-plot]').forEach(b => b.onclick = () => showPlot(b.dataset.plot));
    get('year').onchange = () => showPlot('expenses');
    showPlot('students');

    bind('class', id => {
        const target = get('att');
        if (!id) return state(target, 'No class available');
        load(target, '/class/attendance/' + id, data => {
            const total = Number(data.records), present = Number(data.present), absent = Number(data.absent);
            if (!total) return state(target, 'No attendance recorded for this class', 'fact_check');
            const ring = node('div', null, 'so-donut');
            ring.style.setProperty('--pct', 100 * present / total + '%');
            ring.style.setProperty('--end', 100 * (present + absent) / total + '%');
            const label = node('span');
            label.append(node('b', Math.round(100 * present / total) + '%'), 'Present');
            ring.append(label);
            const details = node('div');
            for (const [text,count,color] of [['Present', present, '#109985'],['Absent', absent, '#f08182'],['Other', total-present-absent, '#e5e4ed']]) {
                if (text === 'Other' && !count) continue;
                const line = node('div', null, 'so-line');
                const dot = node('i');
                dot.style.background = color;
                line.append(dot, text, node('strong', count));
                details.append(line);
            }
            details.append(row('Total', total));
            target.append(ring, details);
        });
    });
    bind('exam', (exam, option) => {
        const target = get('results');
        if (!exam) return state(target, 'No published exams', 'assignment');
        load(target, '/exams/result-report/' + option.dataset.year + '/' + encodeURIComponent(exam), data => {
            if (!data.length) return state(target, 'No results published');
            for (const result of data) {
                const n = Number(result.total_students), passed = Number(result.pass_students);
                const pct = n > 0 && result.pass_students != null && passed >= 0 && passed <= n ? Math.round(100 * passed / n) : null;
                const name = result.class_name || result.class?.name || 'Class';
                target.append(row(name, pct == null ? 'No results' : passed + ' of ' + n + ' passed · ' + pct + '%'));
                if (pct == null) continue;
                const bar = node('progress');
                bar.setAttribute('aria-label', name + ' pass rate');
                bar.max = 100;
                bar.value = pct;
                target.append(bar);
            }
        });
    });
    bind('leave', period => load(get('absences'), '/leave/filter?filter_leave=' + period, data => {
        if (!data.length) return state(get('absences'), 'No staff on leave', 'event_available');
        data.forEach(d => get('absences').append(row(d.leave.user.full_name, d.leave_date + ' · ' + d.type)));
    }));
    bind('birthday', period => load(get('birthdays'), '/users/birthday/' + period, data => {
        if (!data.length) return state(get('birthdays'), 'No birthdays in this period', 'cake');
        data.forEach(d => get('birthdays').append(row(d.full_name, d.dob_date)));
    }));
    bind('section', id => {
        const form = get('overdue'), target = get('debt'), submit = form.querySelector('button.so-danger');
        submit.hidden = submit.disabled = true;
        if (!id) return state(target, 'No sections available');
        load(target, '/fees/fees-over-due/' + id, data => {
            if (!data.length) return state(target, 'No overdue fees for this section', 'check_circle');
            for (const student of data) {
                const input = node('input');
                input.type = 'checkbox';
                input.value = student.user.id;
                const label = node('label', null, 'so-row');
                label.append(student.user.full_name || student.full_name, input);
                target.append(label);
            }
            const selected = () => Array.from(target.querySelectorAll('input:checked'), el => el.value);
            form.onchange = () => { submit.hidden = submit.disabled = !selected().length; };
            form.onsubmit = async event => {
                event.preventDefault();
                const ids = selected();
                if (!ids.length || !confirm('Deactivate ' + ids.length + ' selected student account(s)? This blocks sign-in.')) return;
                const body = new FormData(form);
                body.set('checked_ids', ids.join(','));
                submit.disabled = get('section').disabled = true;
                try {
                    const res = await fetch(form.action, {method:'POST', body, headers:{Accept:'application/json'}});
                    if (!res.ok || (await res.json()).error) throw Error();
                    get('section').onchange();
                } catch {
                    alert('Could not deactivate accounts. Check their status before retrying.');
                    submit.disabled = false;
                } finally {
                    get('section').disabled = false;
                }
            };
        });
    });
})();
