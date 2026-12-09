/**
 * Form controls bergaya tema (pengganti popup bawaan browser yang tidak bisa di-styling).
 *
 * - <select class="form-select">            → dropdown kustom (pencarian bila opsi > 8)
 * - <input type="date|month" class="form-control"> → kalender / pemilih bulan kustom
 *
 * Elemen asli tetap ada di form (disembunyikan) sehingga name, value, `change`/`input`,
 * onchange="..." dan form.reset() tetap bekerja. Set nilai lewat JS (el.value = ...) juga
 * langsung tercermin. Lewati elemen tertentu dengan atribut data-native.
 */
(() => {
    if (window.FormControls) return;

    const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const DAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    const pad = n => String(n).padStart(2, '0');
    const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const todayIso = () => { const d = new Date(); return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; };

    /* ------------------------------------------------------------ popover bersama */
    let current = null; // { trigger, panel, place, close }

    function closeCurrent() {
        if (!current) return;
        const c = current;
        current = null;
        c.panel.remove();
        c.trigger.classList.remove('fc-open');
        c.trigger.setAttribute('aria-expanded', 'false');
    }

    function openPanel(trigger, panel) {
        closeCurrent();
        // Di dalam modal, panel ditempel ke modal agar focus-trap Bootstrap tidak mengganggu.
        (trigger.closest('.modal') || document.body).appendChild(panel);
        panel.classList.add('fc-panel');
        const place = () => {
            const r = trigger.getBoundingClientRect();
            panel.style.minWidth = r.width + 'px';
            const h = panel.offsetHeight, w = panel.offsetWidth;
            const top = window.innerHeight - r.bottom < h + 8 && r.top > h + 8 ? r.top - h - 6 : r.bottom + 6;
            panel.style.top = top + 'px';
            panel.style.left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8)) + 'px';
        };
        // mousedown di panel tidak boleh memindahkan fokus (kecuali kolom pencarian)
        panel.addEventListener('mousedown', e => { if (!e.target.closest('input')) e.preventDefault(); });
        current = { trigger, panel, place };
        trigger.classList.add('fc-open');
        trigger.setAttribute('aria-expanded', 'true');
        place();
        return current;
    }

    document.addEventListener('mousedown', e => {
        if (current && !current.panel.contains(e.target) && !current.trigger.contains(e.target)) closeCurrent();
    }, true);
    window.addEventListener('resize', () => current?.place());
    window.addEventListener('scroll', e => { if (current && !current.panel.contains(e.target)) current.place(); }, true);
    document.addEventListener('hide.bs.modal', closeCurrent);

    /* ------------------------------------------------------------ util */
    function makeTrigger(el, icon) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = el.className.replace(/\bis-invalid\b/, '') + ' fc-trigger';
        btn.style.cssText = el.style.cssText;
        btn.setAttribute('aria-haspopup', 'true');
        btn.setAttribute('aria-expanded', 'false');
        if (el.title) btn.title = el.title;
        if (el.getAttribute('aria-label')) btn.setAttribute('aria-label', el.getAttribute('aria-label'));
        if (el.id) {
            const label = document.querySelector(`label[for="${CSS.escape(el.id)}"]`);
            if (label) {
                label.addEventListener('click', e => { e.preventDefault(); btn.focus(); btn.click(); });
                if (!btn.hasAttribute('aria-label')) btn.setAttribute('aria-label', label.textContent.trim());
            }
        }
        btn.innerHTML = `<span class="fc-label"></span><i class="bi ${icon} fc-icon" aria-hidden="true"></i>`;
        el.classList.add('fc-native');
        el.tabIndex = -1;
        el.after(btn);
        return btn;
    }

    /** Nilai yang diset lewat JS (el.value = x / selectedIndex) ikut memperbarui tampilan. */
    function watchValue(el, proto, props, refresh) {
        props.forEach(prop => {
            const d = Object.getOwnPropertyDescriptor(proto, prop);
            Object.defineProperty(el, prop, {
                configurable: true,
                get() { return d.get.call(this); },
                set(v) { d.set.call(this, v); refresh(); },
            });
        });
        el.form?.addEventListener('reset', () => setTimeout(refresh));
    }

    function fire(el) {
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    /* ------------------------------------------------------------ select */
    function enhanceSelect(sel) {
        const btn = makeTrigger(sel, 'bi-chevron-down');
        const label = btn.querySelector('.fc-label');

        const refresh = () => {
            const o = sel.options[sel.selectedIndex];
            label.textContent = o ? o.textContent.trim() : '';
            label.classList.toggle('fc-placeholder', !o || o.value === '');
            btn.disabled = sel.disabled;
        };
        watchValue(sel, HTMLSelectElement.prototype, ['value', 'selectedIndex'], refresh);
        sel.addEventListener('change', refresh);
        new MutationObserver(refresh).observe(sel, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });
        refresh();

        let active = -1;
        const choose = i => {
            if (i !== sel.selectedIndex) { sel.selectedIndex = i; fire(sel); }
            closeCurrent();
            btn.focus();
        };

        function open() {
            const opts = [...sel.options];
            const panel = document.createElement('div');
            panel.className = 'fc-menu';
            panel.setAttribute('role', 'listbox');
            const searchable = opts.length > 8;
            panel.innerHTML = (searchable ? '<div class="fc-search"><i class="bi bi-search"></i><input type="search" placeholder="Cari…" aria-label="Cari pilihan"></div>' : '')
                + '<ul>' + opts.map((o, i) => `<li role="option" data-i="${i}" class="${o.disabled ? 'disabled' : ''} ${i === sel.selectedIndex ? 'selected' : ''} ${o.value === '' ? 'fc-placeholder' : ''}">${esc(o.textContent.trim())}${i === sel.selectedIndex ? '<i class="bi bi-check2"></i>' : ''}</li>`).join('') + '</ul>'
                + '<div class="fc-empty d-none">Tidak ditemukan</div>';
            const items = [...panel.querySelectorAll('li')];
            const visible = () => items.filter(li => !li.hidden && !li.classList.contains('disabled'));
            const setActive = li => {
                items.forEach(x => x.classList.toggle('active', x === li));
                active = li ? +li.dataset.i : -1;
                li?.scrollIntoView({ block: 'nearest' });
            };
            panel.addEventListener('click', e => { const li = e.target.closest('li'); if (li && !li.classList.contains('disabled')) choose(+li.dataset.i); });
            panel.addEventListener('mousemove', e => { const li = e.target.closest('li'); if (li && !li.classList.contains('disabled')) setActive(li); });

            const onKey = e => {
                const list = visible();
                const idx = list.findIndex(li => +li.dataset.i === active);
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    setActive(list[Math.max(0, Math.min(list.length - 1, idx + (e.key === 'ArrowDown' ? 1 : -1)))]);
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (active >= 0) choose(active);
                } else if (e.key === 'Escape') {
                    e.preventDefault(); e.stopPropagation(); closeCurrent(); btn.focus();
                } else if (e.key === 'Tab') {
                    closeCurrent();
                }
            };
            const c = openPanel(btn, panel);
            c.onKey = onKey;
            setActive(items[sel.selectedIndex] ?? visible()[0]);

            if (searchable) {
                const input = panel.querySelector('input');
                input.addEventListener('keydown', onKey);
                input.addEventListener('input', () => {
                    const q = input.value.toLowerCase();
                    items.forEach(li => { li.hidden = !li.textContent.toLowerCase().includes(q); });
                    panel.querySelector('.fc-empty').classList.toggle('d-none', visible().length > 0);
                    setActive(visible()[0]);
                    c.place();
                });
                input.focus();
            }
        }

        btn.addEventListener('click', () => (current?.trigger === btn ? (closeCurrent(), btn.focus()) : open()));
        btn.addEventListener('keydown', e => {
            if (current?.trigger === btn) return current.onKey(e);
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); open(); }
        });
    }

    /* ------------------------------------------------------------ date & month */
    function enhanceDate(inp) {
        const mode = inp.type; // 'date' | 'month'
        const required = inp.required;
        inp.type = 'hidden';
        inp.required = false;
        if (required) inp.dataset.fcRequired = '1';
        const btn = makeTrigger(inp, mode === 'month' ? 'bi-calendar-month' : 'bi-calendar3');
        const label = btn.querySelector('.fc-label');
        const placeholder = inp.getAttribute('placeholder') || (mode === 'month' ? 'Semua bulan' : 'Pilih tanggal');

        const parse = v => {
            const m = /^(\d{4})-(\d{2})(?:-(\d{2}))?$/.exec(v || '');
            return m ? { y: +m[1], m: +m[2], d: m[3] ? +m[3] : 1 } : null;
        };
        const format = v => {
            const p = parse(v);
            if (!p) return '';
            return mode === 'month' ? `${MONTHS[p.m - 1]} ${p.y}` : `${pad(p.d)} ${MONTHS[p.m - 1]} ${p.y}`;
        };
        const refresh = () => {
            label.textContent = format(inp.value) || placeholder;
            label.classList.toggle('fc-placeholder', !inp.value);
            btn.disabled = inp.disabled;
            if (inp.value) btn.classList.remove('is-invalid');
        };
        watchValue(inp, HTMLInputElement.prototype, ['value'], refresh);
        refresh();

        // Perbandingan string ISO cukup karena formatnya seragam (YYYY-MM[-DD]).
        const outOfRange = v => (inp.min && v < inp.min.slice(0, v.length)) || (inp.max && v > inp.max.slice(0, v.length));

        const set = v => {
            if (inp.value !== v) { inp.value = v; fire(inp); }
            closeCurrent();
            btn.focus();
        };

        function open() {
            const base = parse(inp.value) || parse(inp.max && todayIso() > inp.max ? inp.max : todayIso());
            const view = { y: base.y, m: base.m };
            const panel = document.createElement('div');
            panel.className = 'fc-calendar';
            const c = openPanel(btn, panel);

            const render = () => {
                const sel = parse(inp.value);
                const now = parse(todayIso());
                let body;
                if (mode === 'month') {
                    body = `<div class="fc-cal-head"><button type="button" data-nav="-1" aria-label="Tahun sebelumnya"><i class="bi bi-chevron-left"></i></button><strong>${view.y}</strong><button type="button" data-nav="1" aria-label="Tahun berikutnya"><i class="bi bi-chevron-right"></i></button></div>`
                        + '<div class="fc-months">' + MONTHS_SHORT.map((name, i) => {
                            const v = `${view.y}-${pad(i + 1)}`;
                            const cls = [sel && sel.y === view.y && sel.m === i + 1 ? 'selected' : '', now.y === view.y && now.m === i + 1 ? 'today' : ''].join(' ');
                            return `<button type="button" class="${cls}" data-v="${v}" ${outOfRange(v) ? 'disabled' : ''}>${name}</button>`;
                        }).join('') + '</div>';
                } else {
                    const first = new Date(view.y, view.m - 1, 1);
                    const offset = (first.getDay() + 6) % 7; // Senin = kolom pertama
                    const days = new Date(view.y, view.m, 0).getDate();
                    let cells = '<span></span>'.repeat(offset);
                    for (let d = 1; d <= days; d++) {
                        const v = `${view.y}-${pad(view.m)}-${pad(d)}`;
                        const cls = [v === inp.value ? 'selected' : '', v === todayIso() ? 'today' : ''].join(' ');
                        cells += `<button type="button" class="${cls}" data-v="${v}" ${outOfRange(v) ? 'disabled' : ''}>${d}</button>`;
                    }
                    body = `<div class="fc-cal-head"><button type="button" data-nav="-1" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></button><strong>${MONTHS[view.m - 1]} ${view.y}</strong><button type="button" data-nav="1" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></button></div>`
                        + '<div class="fc-days">' + DAYS.map(d => `<small>${d}</small>`).join('') + cells + '</div>';
                }
                const nowValue = mode === 'month' ? todayIso().slice(0, 7) : todayIso();
                panel.innerHTML = body + '<div class="fc-cal-foot">'
                    + (required ? '<span></span>' : '<button type="button" data-clear>Hapus</button>')
                    + `<button type="button" data-v="${nowValue}" ${outOfRange(nowValue) ? 'disabled' : ''}>${mode === 'month' ? 'Bulan ini' : 'Hari ini'}</button></div>`;
                c.place();
            };

            panel.addEventListener('click', e => {
                const b = e.target.closest('button');
                if (!b || b.disabled) return;
                if (b.dataset.nav) {
                    if (mode === 'month') view.y += +b.dataset.nav;
                    else {
                        view.m += +b.dataset.nav;
                        if (view.m < 1) { view.m = 12; view.y--; }
                        if (view.m > 12) { view.m = 1; view.y++; }
                    }
                    render();
                } else if ('clear' in b.dataset) set('');
                else if (b.dataset.v) set(b.dataset.v);
            });
            c.onKey = e => { if (e.key === 'Escape') { e.preventDefault(); closeCurrent(); btn.focus(); } else if (e.key === 'Tab') closeCurrent(); };
            render();
        }

        btn.addEventListener('click', () => (current?.trigger === btn ? (closeCurrent(), btn.focus()) : open()));
        btn.addEventListener('keydown', e => {
            if (current?.trigger === btn) return current.onKey(e);
            if (e.key === 'ArrowDown') { e.preventDefault(); open(); }
        });
    }

    // Input tanggal wajib tidak lagi divalidasi browser (sudah hidden) → cek sendiri saat submit.
    document.addEventListener('submit', e => {
        const empty = [...e.target.querySelectorAll('[data-fc-required]')].find(i => !i.value);
        if (!empty) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        const btn = empty.nextElementSibling;
        btn.classList.add('is-invalid');
        btn.focus();
        btn.click();
    }, true);

    /* ------------------------------------------------------------ inisialisasi */
    const SELECTOR = 'select.form-select:not([multiple]):not([size]):not([data-native]), input.form-control[type=date]:not([data-native]), input.form-control[type=month]:not([data-native])';

    function enhance(root = document) {
        const nodes = root.matches?.(SELECTOR) ? [root] : [...(root.querySelectorAll?.(SELECTOR) ?? [])];
        nodes.forEach(el => {
            if (el.dataset.fcReady || el.closest('template')) return;
            el.dataset.fcReady = '1';
            el.tagName === 'SELECT' ? enhanceSelect(el) : enhanceDate(el);
        });
    }

    window.FormControls = { enhance, close: closeCurrent };
    const start = () => {
        enhance();
        new MutationObserver(list => list.forEach(m => m.addedNodes.forEach(n => n.nodeType === 1 && enhance(n))))
            .observe(document.body, { childList: true, subtree: true });
    };
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', start) : start();
})();
