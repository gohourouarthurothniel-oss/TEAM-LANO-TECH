const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

const csrfToken = () => $('meta[name="csrf-token"]')?.getAttribute('content') || '';
const nf = new Intl.NumberFormat('fr-FR');

function dismissToast(toast) {
    if (!toast) return;
    toast.classList.add('is-leaving');
    window.setTimeout(() => toast.closest('.toast-wrap')?.remove(), 200);
}

function toast(message, { duration = 5000 } = {}) {
    const root = $('#toast-root');
    if (!root || !message) return;

    const wrap = document.createElement('div');
    wrap.className = 'toast-wrap';
    wrap.innerHTML = `
        <div class="toast" role="status">
            <svg class="icon size-5 shrink-0 text-[#8ee0b0]" aria-hidden="true"><use href="#i-check-circle"></use></svg>
            <p></p>
            <button type="button" aria-label="Fermer la notification">
                <svg class="icon size-4" aria-hidden="true"><use href="#i-x"></use></svg>
            </button>
        </div>`;
    $('p', wrap).textContent = message;
    $('button', wrap).addEventListener('click', () => dismissToast($('.toast', wrap)));
    root.appendChild(wrap);
    const toastEl = $('.toast', wrap);
    if (duration > 0) window.setTimeout(() => dismissToast(toastEl), duration);
}

function initToasts() {
    $$('[data-server-toast] .toast').forEach((el) => {
        $('[data-toast-close]', el)?.addEventListener('click', () => dismissToast(el));
        window.setTimeout(() => dismissToast(el), 6500);
    });
}

function initDialogs() {
    $$('[data-dialog-open]').forEach((button) => {
        button.addEventListener('click', () => {
            const dialog = document.getElementById(button.dataset.dialogOpen);
            if (!dialog) return;
            dialog.showModal();
            window.setTimeout(() => $('input, select, textarea, button', dialog)?.focus(), 60);
        });
    });

    $$('[data-dialog-close]').forEach((button) => {
        button.addEventListener('click', () => button.closest('dialog')?.close());
    });

    $$('dialog').forEach((dialog) => {
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
    });

    const auto = $('[data-auto-open]');
    if (auto) {
        const dialog = document.getElementById(auto.dataset.autoOpen);
        if (dialog) {
            dialog.showModal();
            window.setTimeout(() => $('input, select, textarea, button', dialog)?.focus(), 60);
        }
    }
}

function initTabs() {
    $$('[data-tab-group]').forEach((group) => {
        const buttons = $$('[data-tab]', group);
        const panels = $$('[data-tab-panel]', group);
        if (!buttons.length) return;

        const activate = (name) => {
            buttons.forEach((button) => {
                const active = button.dataset.tab === name;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-selected', active ? 'true' : 'false');
                button.tabIndex = active ? 0 : -1;
            });
            panels.forEach((panel) => {
                panel.hidden = panel.dataset.tabPanel !== name;
            });
        };

        buttons.forEach((button) => {
            button.addEventListener('click', () => activate(button.dataset.tab));
            button.addEventListener('keydown', (event) => {
                if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
                event.preventDefault();
                const index = buttons.indexOf(button);
                const next = buttons[(index + (event.key === 'ArrowRight' ? 1 : -1) + buttons.length) % buttons.length];
                next.focus();
                activate(next.dataset.tab);
            });
        });

        const initial =
            group.dataset.defaultTab ||
            buttons.find((button) => button.getAttribute('aria-selected') === 'true')?.dataset.tab ||
            buttons[0].dataset.tab;
        activate(initial);
    });
}

let customSelectId = 0;
let customSelectPanel = null;

function closeCustomSelect({ restoreFocus = false } = {}) {
    if (!customSelectPanel) return;

    const { panel, trigger } = customSelectPanel;
    panel.remove();
    trigger.setAttribute('aria-expanded', 'false');
    trigger.removeAttribute('aria-activedescendant');

    if (restoreFocus) trigger.focus();
    customSelectPanel = null;
}

function setCustomSelectActive(panel, trigger, option) {
    if (!option) return;

    $$('.custom-select-option', panel).forEach((item) => {
        item.classList.toggle('is-active', item === option);
    });
    trigger.setAttribute('aria-activedescendant', option.id);
    option.scrollIntoView({ block: 'nearest' });
}

function chooseCustomOption(select, trigger, panel, value) {
    const index = Array.from(select.options).findIndex((option) => option.value === value);
    if (index >= 0) {
        select.selectedIndex = index;
        select.dispatchEvent(new Event('change', { bubbles: true }));
    }
    closeCustomSelect({ restoreFocus: true });
}

function openCustomSelect(select, trigger) {
    closeCustomSelect();
    if (select.disabled) return;

    const panel = document.createElement('div');
    panel.className = 'custom-select-panel';
    panel.id = `custom-select-panel-${++customSelectId}`;
    panel.setAttribute('role', 'listbox');

    Array.from(select.options).forEach((option, index) => {
        if (option.disabled) return;

        const item = document.createElement('button');
        item.type = 'button';
        item.id = `${panel.id}-option-${index}`;
        item.className = 'custom-select-option';
        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
        item.dataset.value = option.value;
        item.tabIndex = -1;
        item.innerHTML = '<span></span><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg>';
        $('span', item).textContent = option.textContent.trim();

        if (option.selected) item.classList.add('is-selected');

        item.addEventListener('click', () => chooseCustomOption(select, trigger, panel, option.value));
        item.addEventListener('mouseenter', () => setCustomSelectActive(panel, trigger, item));
        panel.appendChild(item);
    });

    trigger.setAttribute('aria-expanded', 'true');
    trigger.setAttribute('aria-controls', panel.id);

    const anchor = trigger.closest('form, .select-wrap') ?? trigger;
    const rect = anchor.getBoundingClientRect();
    const width = Math.min(Math.max(rect.width, 220), 360, window.innerWidth - 16);
    panel.style.width = `${width}px`;
    panel.style.visibility = 'hidden';

    const container = select.closest('dialog') ?? document.body;
    container.appendChild(panel);

    const panelRect = panel.getBoundingClientRect();
    const naturalHeight = Math.min(panelRect.height, 360);
    const spaceBelow = window.innerHeight - rect.bottom - 8;
    const spaceAbove = rect.top - 8;
    const openAbove = spaceBelow < Math.min(naturalHeight, 260) && spaceAbove > spaceBelow;
    const available = Math.max(140, (openAbove ? spaceAbove : spaceBelow) - 6);
    const maxHeight = Math.min(naturalHeight, available);
    panel.style.maxHeight = `${maxHeight}px`;
    const top = openAbove ? Math.max(8, rect.top - maxHeight - 6) : rect.bottom + 6;

    let left = rect.left;
    if (left + width > window.innerWidth - 8) {
        left = Math.max(8, rect.right - width);
    }

    panel.style.top = `${top}px`;
    panel.style.left = `${left}px`;
    panel.style.visibility = 'visible';

    const selected = $('.custom-select-option.is-selected', panel) || $('.custom-select-option', panel);
    setCustomSelectActive(panel, trigger, selected);
    panel.scrollTop = 0;

    customSelectPanel = { panel, trigger, select };
}

function initCustomSelects() {
    $$('select').forEach((select) => {
        if (select.dataset.customSelect === 'true' || select.multiple || (select.size && select.size > 1)) return;
        select.dataset.customSelect = 'true';

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = `${select.className} custom-select-trigger`.trim();
        trigger.setAttribute('role', 'combobox');
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        const label = document.createElement('span');
        label.className = 'custom-select-label';
        trigger.appendChild(label);

        const labelEl = select.id ? document.querySelector(`label[for="${CSS.escape(select.id)}"]`) : null;
        if (labelEl) {
            if (!labelEl.id) labelEl.id = `${select.id}-label`;
            trigger.setAttribute('aria-labelledby', labelEl.id);
        } else if (select.getAttribute('aria-label')) {
            trigger.setAttribute('aria-label', select.getAttribute('aria-label'));
        }

        const syncLabel = () => {
            const option = select.options[select.selectedIndex];
            label.textContent = option ? option.textContent.trim() : '';
            trigger.disabled = select.disabled;
        };

        select.classList.add('custom-select-native');
        select.setAttribute('tabindex', '-1');
        select.setAttribute('aria-hidden', 'true');
        select.parentNode.insertBefore(trigger, select);

        syncLabel();
        select.addEventListener('change', syncLabel);

        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            if (customSelectPanel?.trigger === trigger) {
                closeCustomSelect();
            } else {
                openCustomSelect(select, trigger);
            }
        });

        trigger.addEventListener('keydown', (event) => {
            const isOpen = customSelectPanel?.trigger === trigger;

            if (!isOpen) {
                if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(event.key)) {
                    event.preventDefault();
                    openCustomSelect(select, trigger);
                }
                return;
            }

            const options = $$('.custom-select-option', customSelectPanel.panel);
            if (options.length === 0) return;

            const active = $('.custom-select-option.is-active', customSelectPanel.panel) || options[0];
            const index = options.indexOf(active);

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                setCustomSelectActive(customSelectPanel.panel, trigger, options[(index + 1) % options.length]);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                setCustomSelectActive(customSelectPanel.panel, trigger, options[(index - 1 + options.length) % options.length]);
            } else if (event.key === 'Home') {
                event.preventDefault();
                setCustomSelectActive(customSelectPanel.panel, trigger, options[0]);
            } else if (event.key === 'End') {
                event.preventDefault();
                setCustomSelectActive(customSelectPanel.panel, trigger, options[options.length - 1]);
            } else if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                if (active) chooseCustomOption(select, trigger, customSelectPanel.panel, active.dataset.value);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                closeCustomSelect({ restoreFocus: true });
            } else if (event.key === 'Tab') {
                closeCustomSelect();
            }
        });

        const opener = select.id ? document.querySelector(`[data-open-select="${CSS.escape(select.id)}"]`) : null;
        if (opener) {
            opener.addEventListener('click', (event) => {
                event.preventDefault();
                trigger.focus();
                if (customSelectPanel?.trigger === trigger) {
                    closeCustomSelect();
                } else {
                    openCustomSelect(select, trigger);
                }
            });
        }

        if (labelEl) {
            labelEl.addEventListener('click', (event) => {
                event.preventDefault();
                trigger.focus();
                if (customSelectPanel?.trigger === trigger) {
                    closeCustomSelect();
                } else {
                    openCustomSelect(select, trigger);
                }
            });
        }
    });

    document.addEventListener('click', (event) => {
        if (!customSelectPanel) return;
        if (customSelectPanel.panel.contains(event.target) || customSelectPanel.trigger.contains(event.target)) return;
        if (event.target.closest?.('[data-open-select]')) return;
        closeCustomSelect();
    }, true);

    document.addEventListener('scroll', (event) => {
        if (!customSelectPanel) return;
        if (event.target instanceof Node && customSelectPanel.panel.contains(event.target)) return;
        closeCustomSelect();
    }, true);

    window.addEventListener('resize', () => closeCustomSelect());
}

function initCounters() {
    $$('[data-counter]').forEach((input) => {
        const target = document.querySelector(input.dataset.counter);
        if (!target) return;
        const max = input.getAttribute('maxlength') || input.dataset.max || '';
        const update = () => {
            target.textContent = `${input.value.length}${max ? ' / ' + max : ''}`;
        };
        input.addEventListener('input', update);
        update();
    });
}

function initSteppers() {
    $$('[data-step]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = button.parentElement?.querySelector('input[type="number"]');
            if (!input) return;
            const min = input.min === '' ? -Infinity : Number(input.min);
            const max = input.max === '' ? Infinity : Number(input.max);
            const current = Number(input.value) || 0;
            const next = Math.min(max, Math.max(min, current + Number(button.dataset.step)));
            const precision = (String(input.step).split('.')[1] || '').length;
            input.value = precision > 0 ? next.toFixed(precision) : String(Math.round(next));
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });
}

function initAutoSubmit() {
    $$('[data-auto-submit]').forEach((control) => {
        control.addEventListener('change', () => control.form?.requestSubmit());
    });
}

function initPasswordToggles() {
    $$('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.togglePassword);
            if (!input) return;
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.setAttribute('aria-label', showing ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
            $('use', button)?.setAttribute('href', showing ? '#i-eye' : '#i-eye-off');
        });
    });
}

function initDemoLogin() {
    $$('[data-demo-email]').forEach((button) => {
        button.addEventListener('click', () => {
            const email = $('#loginEmail');
            const password = $('#loginPassword');
            if (!email || !password) return;
            email.value = button.dataset.demoEmail;
            password.value = button.dataset.demoPassword || 'Demo2026';
            email.dispatchEvent(new Event('input', { bubbles: true }));
            password.dispatchEvent(new Event('input', { bubbles: true }));
            email.focus();
            toast('Identifiants de démonstration insérés.', { duration: 2500 });
        });
    });
}

function initFeedFilters() {
    $$('[data-feed-filter]').forEach((button) => {
        button.addEventListener('click', () => {
            const filter = button.dataset.feedFilter;
            $$('[data-feed-filter]').forEach((other) => {
                const active = other === button;
                other.classList.toggle('is-active', active);
                other.setAttribute('aria-pressed', active ? 'true' : 'false');
            });

            let visible = 0;
            $$('[data-feed-type]').forEach((card) => {
                const show = filter === 'all' || card.dataset.feedType === filter;
                card.hidden = !show;
                if (show) visible += 1;
            });

            const count = $('[data-feed-count]');
            if (count) count.textContent = `${visible} message${visible > 1 ? 's' : ''}`;
        });
    });
}

function initExpanders() {
    $$('[data-expand]').forEach((button) => {
        button.addEventListener('click', () => {
            const card = button.closest('[data-expandable]');
            const body = card ? $('[data-message-body]', card) : null;
            if (!body) return;

            const open = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', open ? 'false' : 'true');
            body.classList.toggle('line-clamp-3', open);
            $('[data-more-label]', button)?.toggleAttribute('hidden', !open);
            $('[data-less-label]', button)?.toggleAttribute('hidden', open);
            $('[data-more-icon]', button)?.classList.toggle('rotate-180', !open);
        });
    });
}

function initLocalityChips() {
    $$('[data-select-all-localities]').forEach((button) => {
        button.addEventListener('click', () => {
            const group = document.getElementById(button.dataset.selectAllLocalities);
            if (!group) return;
            const boxes = $$('input[type="checkbox"]', group);
            const allChecked = boxes.every((box) => box.checked);
            boxes.forEach((box) => { box.checked = !allChecked; });
            button.textContent = allChecked ? 'Tout sélectionner' : 'Tout désélectionner';
        });
    });
}

function initMessageForm() {
    const form = document.getElementById('message-form');
    if (!form) return;

    const localityGroup = document.getElementById('message-localities');
    const localityError = document.getElementById('locality-error');

    form.addEventListener('submit', (event) => {
        const checked = localityGroup ? $$('input[type="checkbox"]:checked', localityGroup) : [];
        if (checked.length === 0) {
            event.preventDefault();
            if (localityError) localityError.hidden = false;
            localityGroup?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            toast('Sélectionnez au moins une localité.', { duration: 3500 });
        }
    });

    $$('[data-unlink-alert]').forEach((button) => {
        button.addEventListener('click', () => {
            const banner = document.getElementById('linked-alert');
            if (banner) banner.hidden = true;
            const hidden = form.querySelector('input[name="alert_id"]');
            if (hidden) hidden.disabled = true;
            toast('Lien avec l’alerte retiré.', { duration: 2500 });
        });
    });
}

function initAccountSearch() {
    const search = document.getElementById('account-search');
    if (!search) return;
    search.addEventListener('input', () => {
        const term = search.value.trim().toLowerCase();
        let visible = 0;
        $$('[data-account-row]').forEach((row) => {
            const show = !term || (row.dataset.search || '').includes(term);
            row.hidden = !show;
            if (show) visible += 1;
        });
        const count = $('[data-account-count]');
        if (count) count.textContent = `${visible} compte${visible > 1 ? 's' : ''}`;
    });
}

function initRoleLocality() {
    const role = document.getElementById('account-role');
    const field = document.getElementById('account-locality-field');
    if (!role || !field) return;
    const sync = () => {
        const isAsc = role.value === 'asc';
        field.hidden = !isAsc;
        const select = $('select', field);
        if (select) select.disabled = !isAsc;
    };
    role.addEventListener('change', sync);
    sync();
}

function initConfirmActions() {
    $$('[data-confirm]').forEach((element) => {
        element.addEventListener('click', (event) => {
            if (!window.confirm(element.dataset.confirm)) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        });
    });
}

function initDashboard() {
    const root = document.getElementById('dashboard-root');
    if (!root) return;

    const urls = {
        summary: root.dataset.summaryUrl,
        series: root.dataset.seriesUrl,
        latest: root.dataset.latestUrl,
    };

    const syndrome = document.getElementById('dash-syndrome');
    const locality = document.getElementById('dash-locality');
    const period = document.getElementById('dash-period');
    const status = document.getElementById('dashboard-status');
    const latestBody = document.getElementById('latest-reports');
    const totalEl = document.getElementById('kpi-total');
    const heroLocality = document.getElementById('hero-top-locality');
    const heroTotal = document.getElementById('hero-top-total');
    const heroWindow = document.getElementById('hero-window');
    const barCanvas = document.getElementById('chart-localities');
    const lineCanvas = document.getElementById('chart-days');

    let barChart = null;
    let lineChart = null;
    let chartLib = null;
    let timer = null;

    const setStatus = (message, isError = false) => {
        if (!status) return;
        status.textContent = message || '';
        status.hidden = !message;
        status.classList.toggle('text-danger', isError);
        status.classList.toggle('text-muted', !isError);
    };

    const range = () => {
        const days = Number(period?.value || 30);
        const to = new Date();
        const from = new Date();
        from.setDate(to.getDate() - (days - 1));
        const iso = (date) => date.toISOString().slice(0, 10);
        return { from: iso(from), to: iso(to), days };
    };

    const query = () => {
        const params = new URLSearchParams();
        const { from, to } = range();
        params.set('from', from);
        params.set('to', to);
        if (syndrome?.value) params.set('syndrome', syndrome.value);
        if (locality?.value) params.set('locality', locality.value);
        return params;
    };

    const getJson = async (url, params) => {
        const response = await fetch(`${url}?${params.toString()}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!response.ok) throw new Error(`Erreur ${response.status}`);
        return response.json();
    };

    const loadChartLib = async () => {
        if (!chartLib) {
            const module = await import('chart.js/auto');
            chartLib = module.default;
            chartLib.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
            chartLib.defaults.color = '#52615F';
        }
        return chartLib;
    };

    const renderLatest = (reports) => {
        if (!latestBody) return;
        latestBody.innerHTML = '';
        if (!reports.length) {
            latestBody.innerHTML = '<p class="px-1 py-6 text-sm text-muted">Aucun signalement sur la période sélectionnée.</p>';
            return;
        }

        reports.forEach((report) => {
            const row = document.createElement('div');
            row.className = 'data-row';
            const date = report.reported_on ? report.reported_on.split('-').reverse().join('/') : '—';
            const level = {
                eleve: ['Vigilance élevée', 'status-high'],
                modere: ['Vigilance modérée', 'status-moderate'],
                faible: ['Vigilance faible', 'status-low'],
            }[report.vigilance_level] || ['Non évaluée', 'status-obsolete'];

            row.innerHTML = `
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold"></p>
                    <p class="meta mt-0.5"></p>
                </div>
                <div class="flex shrink-0 items-center gap-4">
                    <span class="meta hidden sm:inline"></span>
                    <span class="status ${level[1]}"><span class="dot"></span>${level[0]}</span>
                </div>`;

            $('p.font-semibold', row).textContent = `${report.syndrome || 'Syndrome inconnu'} · ${report.locality || 'Localité inconnue'}`;
            $('p.meta', row).textContent = `${date} · ${report.age_group || 'âge non précisé'} · source ${report.source || '—'}`;
            const dateCell = row.querySelector('span.meta');
            if (dateCell) dateCell.textContent = report.reported_on ? date : '';

            latestBody.appendChild(row);
        });
    };

    const renderCharts = async (summary, series) => {
        if (!barCanvas || !lineCanvas) return;
        const Chart = await loadChartLib();

        if (barChart) barChart.destroy();
        if (lineChart) lineChart.destroy();

        const rows = (summary.by_locality || []).slice(0, 8);
        barChart = new Chart(barCanvas, {
            type: 'bar',
            data: {
                labels: rows.map((row) => row.locality),
                datasets: [{
                    label: 'Signalements',
                    data: rows.map((row) => row.total),
                    backgroundColor: rows.map((_, index) => (index === 0 ? '#F77F00' : '#0F5F5C')),
                    borderRadius: 6,
                    barThickness: 16,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 300 },
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, grid: { color: '#EEF2F1' }, ticks: { precision: 0 } },
                    y: { grid: { display: false } },
                },
            },
        });

        const labels = (series.labels || []).map((label) => {
            const parts = label.split('-');
            return parts.length === 3 ? `${parts[2]}/${parts[1]}` : label;
        });

        lineChart = new Chart(lineCanvas, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Signalements',
                    data: series.values || [],
                    borderColor: '#0F5F5C',
                    backgroundColor: 'rgba(15, 95, 92, 0.10)',
                    fill: true,
                    borderWidth: 2,
                    pointRadius: 2,
                    pointBackgroundColor: '#0F5F5C',
                    tension: 0.3,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 300 },
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { maxTicksLimit: 8 } },
                    y: { beginAtZero: true, grid: { color: '#EEF2F1' }, ticks: { precision: 0 } },
                },
            },
        });
    };

    const load = async () => {
        setStatus('Chargement des indicateurs…');
        root.setAttribute('aria-busy', 'true');
        try {
            const params = query();
            const [summary, series, latest] = await Promise.all([
                getJson(urls.summary, params),
                getJson(urls.series, params),
                getJson(urls.latest, params),
            ]);

            if (totalEl) totalEl.textContent = nf.format(summary.total || 0);
            if (heroLocality) heroLocality.textContent = summary.top?.locality || 'Aucune donnée';
            if (heroTotal) heroTotal.textContent = nf.format(summary.top?.total || 0);
            if (heroWindow) heroWindow.textContent = `${range().days} derniers jours`;

            renderLatest(latest.reports || []);
            await renderCharts(summary, series);
            setStatus('');
        } catch (error) {
            console.error(error);
            setStatus('Impossible de charger les indicateurs. Réessayez.', true);
        } finally {
            root.removeAttribute('aria-busy');
        }
    };

    const schedule = () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(load, 180);
    };

    [syndrome, locality, period].forEach((control) => {
        control?.addEventListener('change', schedule);
    });

    load();
}

function initAlertMap() {
    const root = document.getElementById('alert-map');
    const dataEl = document.getElementById('map-data');
    const mapEl = document.getElementById('civ-map');
    if (!root || !dataEl || !mapEl) return;

    let data;

    try {
        data = JSON.parse(dataEl.textContent);
    } catch (error) {
        console.error(error);
        return;
    }

    if (!data) return;

    const panel = document.getElementById('map-panel');
    const statusEl = document.getElementById('map-status');
    const syndromeSelect = document.getElementById('map-syndrome');
    const resetButton = document.getElementById('civ-map-reset');
    const fallback = document.getElementById('civ-map-fallback');

    const statusColors = {
        red: '#B91C1C',
        orange: '#EE7600',
        amber: '#F7B948',
        green: '#6BBF59',
    };
    const statusPills = {
        red: 'pill-danger',
        orange: 'pill-amber',
        amber: 'pill-amber',
        green: 'pill-success',
    };
    const levelOrder = { red: 0, orange: 1, amber: 2, green: 3 };
    const nf = new Intl.NumberFormat('fr-FR');
    const df = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    }[char]));

    const normalize = (value) => String(value ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, ' ')
        .trim();

    const geoAliases = {
        'bas sassandra': 'Bas-Sassandra',
        'comoe': 'Comoé',
        'denguele': 'Denguélé',
        'district autonome d abidjan': 'Abidjan',
        'district autonome de yamoussoukro': 'Yamoussoukro',
        'goh djiboua': 'Gôh-Djiboua',
        'lacs': 'Lacs',
        'lagunes': 'Lagunes',
        'montagnes': 'Montagnes',
        'sassandra marahoue': 'Sassandra-Marahoué',
        'savanes': 'Savanes',
        'valle du bandama': 'Vallée du Bandama',
        'woroba': 'Woroba',
        'zanzan': 'Zanzan',
    };

    const geoDistrictKey = (name) => geoAliases[normalize(name)] || name;

    let map = null;
    let geoLayer = null;
    let calloutPoints = [];
    const districtLayers = new Map();
    let selectedDistrict = null;
    let selectedLocality = null;
    let loading = false;

    const emptyDistrict = (key) => ({
        key,
        name: key,
        reports_7d: 0,
        ref_mean: 0,
        threshold: 0,
        ratio: null,
        dominant_syndrome: null,
        status: 'green',
        status_label: 'Situation normale',
        localities: [],
        locality_ids: [],
        locality_names: [],
    });

    const districtMap = () => new Map((data.districts || []).map((district) => [district.key, district]));
    const localityMap = () => new Map((data.localities || []).map((locality) => [String(locality.id), locality]));
    const districtFor = (key) => districtMap().get(key) || emptyDistrict(key);
    const localityFor = (id) => localityMap().get(String(id));

    const setStatus = (message, isError = false) => {
        if (!statusEl) return;
        statusEl.textContent = message || '';
        statusEl.hidden = !message;
        statusEl.classList.toggle('text-danger', isError);
        statusEl.classList.toggle('text-muted', !isError);
    };

    const dot = (status) => `<span class="size-2.5 shrink-0 rounded-full" style="background-color:${statusColors[status] || statusColors.green}"></span>`;

    const sortedLocalities = () => [...(data.localities || [])].sort((a, b) => {
        return (levelOrder[a.level] ?? 4) - (levelOrder[b.level] ?? 4)
            || a.name.localeCompare(b.name, 'fr');
    });

    const districtStyle = (key, hovered = false) => {
        const district = districtFor(key);
        const active = hovered || selectedDistrict === key;

        return {
            color: active ? '#0F172A' : '#FFFFFF',
            weight: active ? 3 : 1.8,
            opacity: 1,
            fillColor: statusColors[district.status] || statusColors.green,
            fillOpacity: 0.92,
        };
    };

    const refreshDistrictStyles = () => {
        districtLayers.forEach((layer, key) => {
            layer.setStyle(districtStyle(key));

            const element = layer.getElement();
            const district = districtFor(key);
            if (element) {
                element.setAttribute('aria-label', `${district.name} — ${district.status_label} — ${district.reports_7d} cas sur 7 jours`);
            }
        });
    };

    const openDistrictTooltip = (key) => {
        districtLayers.forEach((layer, layerKey) => {
            if (layerKey !== key) layer.closeTooltip();
        });

        const layer = districtLayers.get(key);
        if (!layer) return;

        layer.bringToFront();
        layer.openTooltip();
    };

    const tooltipHtml = (key) => {
        const district = districtFor(key);
        const localityNames = (district.locality_names || []).join(', ') || 'Aucune localité rattachée';

        return `
            <div class="civ-tooltip-name">${esc(district.name)}</div>
            <div class="civ-tooltip-localities">${esc(localityNames)}</div>
            <div class="civ-tooltip-metrics">
                <span>${nf.format(Number(district.reports_7d) || 0)} cas sur 7 jours</span>
                <span>Moyenne hebdo : ${df.format(Number(district.ref_mean) || 0)}</span>
                ${district.dominant_syndrome ? `<span>Syndrome dominant : ${esc(district.dominant_syndrome)}</span>` : ''}
            </div>
            <span class="civ-tooltip-status is-${district.status}">${esc(district.status_label)}</span>`;
    };

    const highlightRows = (ids) => {
        if (!panel) return;
        const matches = new Set((ids || []).map(String));

        $$('[data-map-locality]', panel).forEach((row) => {
            row.classList.toggle('is-district-match', matches.has(row.dataset.mapLocality));
        });
    };

    const renderDistrictDetail = (key) => {
        if (!panel) return;
        const detail = $('[data-bind="detail"]', panel);
        if (!detail) return;

        if (!key) {
            detail.hidden = true;
            detail.innerHTML = '';
            return;
        }

        const district = districtFor(key);
        const localityNames = (district.locality_names || []).join(', ') || 'Aucune localité rattachée';

        detail.hidden = false;
        detail.innerHTML = `
            <div class="district-detail-card">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="meta">District administratif</p>
                        <p class="district-detail-title">${esc(district.name)}</p>
                    </div>
                    <span class="district-detail-status is-${district.status}">${esc(district.status_label)}</span>
                </div>
                <p class="mt-2 text-sm text-slate-700"><strong>${nf.format(Number(district.reports_7d) || 0)}</strong> cas sur 7 jours</p>
                <p class="mt-1 text-xs text-muted">Moyenne hebdo : ${df.format(Number(district.ref_mean) || 0)}</p>
                <p class="mt-1 text-xs text-muted">Syndrome dominant : ${esc(district.dominant_syndrome || '—')}</p>
                <p class="mt-1 text-xs text-muted">Localités : ${esc(localityNames)}</p>
                <button type="button" class="text-btn mt-2" data-map-clear-district>Effacer la sélection</button>
            </div>`;
    };

    const renderOverview = () => {
        if (!panel) return;
        const totals = data.totals || {};

        panel.innerHTML = `
            <div class="flex items-center justify-between gap-2">
                <p class="meta">Vue du district</p>
                <span class="pill pill-teal">7 jours</span>
            </div>
            <p class="mt-2 text-[28px] font-semibold leading-8" data-bind="total"></p>
            <p class="text-sm leading-5 text-muted">signalements sur 7 jours</p>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <div class="rounded-control bg-mint-soft p-3">
                    <p class="meta">Localités en alerte</p>
                    <p class="mt-1 text-lg font-semibold" data-bind="alertLocalities"></p>
                </div>
                <div class="rounded-control bg-mint-soft p-3">
                    <p class="meta">Alertes en attente</p>
                    <p class="mt-1 text-lg font-semibold" data-bind="pending"></p>
                </div>
            </div>
            <p class="mt-4 text-xs font-semibold text-muted">Localités</p>
            <div class="mt-1 max-h-64 space-y-1 overflow-y-auto" data-bind="list"></div>
            <div id="map-district-detail" data-bind="detail" class="mt-3" hidden></div>
            <p class="mt-3 text-xs leading-5 text-muted">Cliquez sur un district ou une localité pour afficher son détail.</p>`;

        $('[data-bind="total"]', panel).textContent = nf.format(Number(totals.reports_7d) || 0);
        $('[data-bind="alertLocalities"]', panel).textContent = nf.format(Number(totals.alert_localities) || 0);
        $('[data-bind="pending"]', panel).textContent = nf.format(Number(totals.pending) || 0);

        const list = $('[data-bind="list"]', panel);

        sortedLocalities().forEach((locality) => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'map-locality-row flex w-full items-center justify-between gap-2 rounded-control px-2 py-2 text-left text-sm transition-colors hover:bg-mint-soft';
            item.dataset.mapLocality = String(locality.id);
            item.dataset.district = locality.district_key || '';
            item.innerHTML = `<span class="flex min-w-0 items-center gap-2">${dot(locality.level)}<span class="truncate" data-bind="name"></span></span><span class="meta shrink-0" data-bind="count"></span>`;
            $('[data-bind="name"]', item).textContent = locality.name;
            $('[data-bind="count"]', item).textContent = nf.format(Number(locality.reports_7d) || 0);
            list.appendChild(item);
        });

        if (selectedDistrict) {
            highlightRows(districtFor(selectedDistrict).locality_ids);
        }

        renderDistrictDetail(selectedDistrict);
    };

    const renderLocality = (locality) => {
        if (!panel) return;

        panel.innerHTML = `
            <button type="button" class="text-btn" data-map-back>← Toutes les localités</button>
            <div class="mt-2 flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <h3 class="truncate text-base font-semibold" data-bind="name"></h3>
                    <p class="meta mt-0.5" data-bind="district"></p>
                </div>
                <span class="pill ${statusPills[locality.level] || 'pill-muted'} shrink-0" data-bind="status"></span>
            </div>
            <p class="mt-3 text-[28px] font-semibold leading-8" data-bind="reports"></p>
            <p class="text-sm leading-5 text-muted">signalements sur 7 jours</p>
            <div class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 border-t border-line pt-3">
                <div>
                    <p class="meta">Moyenne hebdo de référence</p>
                    <p class="mt-0.5 text-sm font-semibold" data-bind="ref"></p>
                </div>
                <div>
                    <p class="meta">Syndrome dominant</p>
                    <p class="mt-0.5 text-sm font-semibold" data-bind="syndrome"></p>
                </div>
                <div>
                    <p class="meta">Seuil d’alerte</p>
                    <p class="mt-0.5 text-sm font-semibold" data-bind="threshold"></p>
                </div>
                <div>
                    <p class="meta">Messages publiés</p>
                    <p class="mt-0.5 text-sm font-semibold" data-bind="messages"></p>
                </div>
            </div>
            <div class="mt-4 space-y-2" data-bind="actions"></div>`;

        $('[data-bind="name"]', panel).textContent = locality.name;
        $('[data-bind="district"]', panel).textContent = locality.district_key || locality.district || 'District non renseigné';
        $('[data-bind="status"]', panel).textContent = locality.status_label;
        $('[data-bind="reports"]', panel).textContent = nf.format(Number(locality.reports_7d) || 0);
        $('[data-bind="ref"]', panel).textContent = df.format(Number(locality.ref_mean) || 0);
        $('[data-bind="syndrome"]', panel).textContent = locality.dominant_syndrome || 'Aucun signalement';
        $('[data-bind="threshold"]', panel).textContent = df.format(Number(locality.threshold) || 0);
        $('[data-bind="messages"]', panel).textContent = nf.format(Number(locality.messages) || 0);

        const actions = $('[data-bind="actions"]', panel);

        if (locality.alert_id) {
            const alertLink = document.createElement('a');
            alertLink.className = 'btn btn-primary btn-block';
            alertLink.href = locality.alert_url || `/superviseur/alertes/${locality.alert_id}`;
            alertLink.textContent = 'Traiter l’alerte';
            actions.appendChild(alertLink);
        }

        const filterButton = document.createElement('button');
        filterButton.type = 'button';
        filterButton.className = locality.alert_id ? 'btn btn-outline btn-block' : 'btn btn-primary btn-block';
        filterButton.dataset.filterLocality = String(locality.id);
        filterButton.textContent = 'Filtrer le tableau sur cette localité';
        actions.appendChild(filterButton);
    };

    const selectDistrict = (key) => {
        selectedDistrict = key;
        selectedLocality = null;
        refreshDistrictStyles();
        renderOverview();
        openDistrictTooltip(key);

    };

    const selectLocality = (id) => {
        const locality = localityFor(id);
        if (!locality) return;

        selectedLocality = locality.id;
        selectedDistrict = locality.district_key || null;
        refreshDistrictStyles();
        renderLocality(locality);

        if (selectedDistrict) {
            openDistrictTooltip(selectedDistrict);
        }
    };

    const applyData = (next) => {
        data = next;
        dataEl.textContent = JSON.stringify(data);
        refreshDistrictStyles();

        if (selectedLocality !== null) {
            const locality = localityFor(selectedLocality);
            if (locality) {
                selectedDistrict = locality.district_key || selectedDistrict;
                renderLocality(locality);
            } else {
                selectedLocality = null;
                renderOverview();
            }
        } else {
            if (selectedDistrict && !districtMap().has(selectedDistrict)) {
                selectedDistrict = null;
            }
            renderOverview();
        }

        if (selectedDistrict) {
            openDistrictTooltip(selectedDistrict);
        }
    };

    const loadMap = async () => {
        if (loading) return;
        loading = true;
        root.setAttribute('aria-busy', 'true');
        setStatus('Chargement de la carte…');

        try {
            const url = new URL(root.dataset.mapUrl, window.location.origin);
            const syndrome = syndromeSelect?.value || '';
            if (syndrome) url.searchParams.set('syndrome', syndrome);

            const response = await fetch(url.toString(), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) throw new Error(`Erreur ${response.status}`);
            applyData(await response.json());
            setStatus('');
        } catch (error) {
            console.error(error);
            setStatus('Impossible de charger la carte. Réessayez.', true);
        } finally {
            loading = false;
            root.removeAttribute('aria-busy');
        }
    };

    const addDistrictLabels = () => {
        const pane = 'districtLabels';

        districtLayers.forEach((layer, key) => {
            const bounds = layer.getBounds();
            const center = bounds.getCenter();
            let labelPoint = center;

            if (key === 'Abidjan') {
                labelPoint = L.latLng(bounds.getSouth() - 0.62, center.lng - 0.05);
            } else if (key === 'Yamoussoukro') {
                labelPoint = L.latLng(center.lat, bounds.getEast() + 0.72);
            }

            if (labelPoint !== center) {
                L.polyline([center, labelPoint], {
                    color: '#475569',
                    weight: 1,
                    opacity: 0.85,
                    interactive: false,
                    pane: 'calloutLines',
                }).addTo(map);
                calloutPoints.push(labelPoint);
            }

            L.marker(labelPoint, {
                icon: L.divIcon({
                    className: 'civ-district-label',
                    html: `<span>${esc(key)}</span>`,
                    iconSize: [0, 0],
                    iconAnchor: [0, 0],
                }),
                interactive: false,
                keyboard: false,
                pane,
            }).addTo(map);
        });
    };

    const addCityMarkers = () => {
        const offsets = {
            Man: [4, 0],
            Abengourou: [8, 8],
        };

        (data.cities || []).forEach((city) => {
            const [dx, dy] = offsets[city.name] || [0, 0];

            L.marker([city.latitude, city.longitude], {
                icon: L.divIcon({
                    className: 'civ-city-marker',
                    html: `<span class="civ-city-inner" style="--city-dx:${dx}px;--city-dy:${dy}px"><span class="civ-city-dot"></span><span class="civ-city-name">${esc(city.name)}</span></span>`,
                    iconSize: [0, 0],
                    iconAnchor: [0, 0],
                }),
                interactive: false,
                keyboard: false,
                pane: 'cityLabels',
            }).addTo(map);
        });
    };

    const fitCountry = () => {
        if (!map) return;

        let bounds = geoLayer ? geoLayer.getBounds() : L.latLngBounds([[4.2, -8.7], [10.8, -2.3]]);

        if (calloutPoints.length > 0) {
            bounds = bounds.extend(L.latLngBounds(calloutPoints));
        }

        map.fitBounds(bounds, { padding: [24, 24], maxZoom: 6.75 });
    };

    const enableDistrictKeyboard = () => {
        districtLayers.forEach((layer, key) => {
            const element = layer.getElement();
            if (!element) return;

            const district = districtFor(key);
            element.setAttribute('tabindex', '0');
            element.setAttribute('role', 'button');
            element.setAttribute('aria-label', `${district.name} — ${district.status_label} — ${district.reports_7d} cas sur 7 jours`);
            element.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    selectDistrict(key);
                }
            });
        });
    };

    const initMap = () => {
        renderOverview();

        if (!window.L) {
            if (fallback) fallback.hidden = false;
            setStatus('La carte interactive n’a pas pu être chargée.', true);
            return;
        }

        map = L.map(mapEl, {
            zoomControl: false,
            attributionControl: false,
            minZoom: 5,
            maxZoom: 8,
            zoomSnap: 0.25,
        });

        map.createPane('calloutLines').style.zIndex = 430;
        map.createPane('districtLabels').style.zIndex = 610;
        map.createPane('cityLabels').style.zIndex = 620;
        map.getPane('tooltipPane').style.zIndex = 700;

        map.setView([7.54, -5.55], 6);

        geoLayer = L.geoJSON(null, {
            style: (feature) => districtStyle(geoDistrictKey(feature.properties.shapeName)),
            onEachFeature: (feature, layer) => {
                const key = geoDistrictKey(feature.properties.shapeName);
                districtLayers.set(key, layer);

                layer.bindTooltip(() => tooltipHtml(key), {
                    sticky: true,
                    direction: 'top',
                    className: 'civ-map-tooltip',
                    opacity: 1,
                    offset: [0, -6],
                });

                layer.on('mouseover', () => {
                    districtLayers.forEach((otherLayer, otherKey) => {
                        if (otherKey !== key) otherLayer.closeTooltip();
                    });

                    if (selectedDistrict !== key) {
                        layer.setStyle({ weight: 3, color: '#0F172A' });
                    }
                    layer.bringToFront();
                });

                layer.on('mouseout', () => {
                    layer.setStyle(districtStyle(key));
                });

                layer.on('click', () => selectDistrict(key));
            },
        }).addTo(map);

        fetch(root.dataset.geojsonUrl, {
            headers: { Accept: 'application/geo+json, application/json' },
        })
            .then((response) => {
                if (!response.ok) throw new Error(`GeoJSON ${response.status}`);
                return response.json();
            })
            .then((geojson) => {
                geoLayer.addData(geojson);
                addDistrictLabels();
                addCityMarkers();
                enableDistrictKeyboard();
                fitCountry();
                applyData(data);
                window.setTimeout(() => map.invalidateSize(), 120);
            })
            .catch((error) => {
                console.error(error);
                if (fallback) fallback.hidden = false;
                setStatus('Impossible de charger les limites des districts.', true);
            });

        resetButton?.addEventListener('click', fitCountry);
    };

    if (panel) {
        panel.addEventListener('click', (event) => {
            const back = event.target.closest('[data-map-back]');
            if (back) {
                selectedLocality = null;
                renderOverview();
                return;
            }

            const row = event.target.closest('[data-map-locality]');
            if (row) {
                selectLocality(Number(row.dataset.mapLocality));
                return;
            }

            const filter = event.target.closest('[data-filter-locality]');
            if (filter) {
                const locality = localityFor(filter.dataset.filterLocality);
                if (locality) filterDashboard(locality);
                return;
            }

            const clear = event.target.closest('[data-map-clear-district]');
            if (clear) {
                const layer = selectedDistrict ? districtLayers.get(selectedDistrict) : null;
                layer?.closeTooltip();
                selectedDistrict = null;
                selectedLocality = null;
                refreshDistrictStyles();
                renderOverview();
            }
        });
    }

    const filterDashboard = (locality) => {
        const select = document.getElementById('dash-locality');
        if (!select) return;

        select.value = String(locality.id);
        select.dispatchEvent(new Event('change', { bubbles: true }));
        document.querySelector('.screen-scroll')?.scrollTo({ top: 0, behavior: 'smooth' });
        window.Sentinelle?.toast(`Tableau filtré sur ${locality.name}.`, { duration: 2500 });
    };

    syndromeSelect?.addEventListener('change', loadMap);

    initMap();
}

function initSettingsPreview() {
    const form = document.getElementById('settings-form');
    if (!form) return;

    const preview = document.getElementById('settings-preview');
    const countEl = document.getElementById('preview-count');
    const listEl = document.getElementById('preview-list');
    const statusEl = document.getElementById('preview-status');
    let timer = null;

    const values = () => ({
        min_cases: Number($('#min_cases')?.value || 5),
        multiplier: Number($('#multiplier')?.value || 2),
        window_days: Number($('#window_days')?.value || 7),
        ref_weeks: Number($('#ref_weeks')?.value || 4),
    });

    const setStatus = (message, isError = false) => {
        if (!statusEl) return;
        statusEl.textContent = message || '';
        statusEl.hidden = !message;
        statusEl.classList.toggle('text-danger', isError);
        statusEl.classList.toggle('text-muted', !isError);
    };

    const run = async () => {
        if (!form.dataset.previewUrl) return;
        setStatus('Calcul de l’aperçu…');
        try {
            const response = await fetch(form.dataset.previewUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify(values()),
            });

            if (!response.ok) throw new Error('preview failed');
            const data = await response.json();

            if (countEl) countEl.textContent = `${data.count} alerte${data.count > 1 ? 's' : ''} déclenchée${data.count > 1 ? 's' : ''}`;
            if (listEl) {
                listEl.innerHTML = '';
                if (!data.triggered?.length) {
                    listEl.innerHTML = '<p class="text-sm text-muted">Aucun seuil atteint avec ces valeurs.</p>';
                } else {
                    data.triggered.forEach((row) => {
                        const item = document.createElement('div');
                        item.className = 'flex items-center justify-between gap-3 border-b border-line py-2.5 last:border-0';
                        item.innerHTML = `
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold"></p>
                                <p class="meta mt-0.5"></p>
                            </div>
                            <span class="status status-high shrink-0"><span class="dot"></span></span>`;
                        $('p.font-semibold', item).textContent = `${row.syndrome} · ${row.locality}`;
                        $('p.meta', item).textContent = `${row.recent_cases} cas observés · seuil ${Number(row.threshold).toFixed(0)}`;
                        $('span.status', item).append(` ${row.recent_cases} cas`);
                        listEl.appendChild(item);
                    });
                }
            }
            setStatus(data.count > 0 ? '' : 'Aucun déclenchement avec ces paramètres.');
        } catch (error) {
            console.error(error);
            setStatus('Aperçu indisponible. Vérifiez les valeurs saisies.', true);
        }
    };

    const schedule = () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(run, 350);
    };

    $$('input[type="number"]', form).forEach((input) => {
        input.addEventListener('input', schedule);
        input.addEventListener('change', schedule);
    });

    $$('[data-reset-params]').forEach((button) => {
        button.addEventListener('click', () => {
            const defaults = { min_cases: 5, multiplier: 2, window_days: 7, ref_weeks: 4 };
            Object.entries(defaults).forEach(([key, value]) => {
                const input = document.getElementById(key);
                if (input) input.value = String(value);
            });
            run();
        });
    });

    if (preview) run();
}

document.addEventListener('DOMContentLoaded', () => {
    initToasts();
    initDialogs();
    initTabs();
    initCustomSelects();
    initCounters();
    initSteppers();
    initAutoSubmit();
    initPasswordToggles();
    initDemoLogin();
    initFeedFilters();
    initExpanders();
    initLocalityChips();
    initMessageForm();
    initAccountSearch();
    initRoleLocality();
    initConfirmActions();
    initDashboard();
    initAlertMap();
    initSettingsPreview();
});

window.Sentinelle = { toast };
