(() => {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const content = document.querySelector('.content');

    document.querySelectorAll('.content .card, .content .panel-card, .content .dashboard-kpi, .login')
        .forEach((element) => element.classList.add('card-lift'));

    document.querySelectorAll('.content .dropdown').forEach((dropdown) => {
        const menu = dropdown.querySelector('.dropdown-menu');
        if (!menu) return;
        dropdown.addEventListener('show.bs.dropdown', () => menu.classList.remove('is-closing'));
        dropdown.addEventListener('hide.bs.dropdown', () => {
            menu.classList.add('is-closing');
            window.setTimeout(() => menu.classList.remove('is-closing'), 170);
        });
    });

    // Highlight a just-saved row only when the redirect has both a success flash and a matching id.
    if (content?.dataset.hasSuccess === '1') {
        const params = new URLSearchParams(window.location.search);
        const id = params.get('id');
        const detailPageByList = {
            orders: 'order', purchases: 'purchase', customers: 'customer',
            suppliers: 'supplier', products: 'product', employees: 'employee',
        };
        const expectedDetailPage = detailPageByList[params.get('page_name')];
        if (id && expectedDetailPage) {
            document.querySelectorAll('.content table tbody tr').forEach((row) => {
                const matches = [...row.querySelectorAll('a[href]')].some((link) => {
                    try {
                        const target = new URL(link.href, window.location.origin);
                        return target.searchParams.get('id') === id
                            && target.searchParams.get('page_name') === expectedDetailPage;
                    } catch {
                        return false;
                    }
                });
                if (matches) row.classList.add('just-saved-row');
            });
        }
    }

    const shakeForm = (form) => {
        if (!form) return;
        form.classList.remove('form-validation-error');
        requestAnimationFrame(() => form.classList.add('form-validation-error'));
    };

    document.addEventListener('invalid', (event) => {
        shakeForm(event.target.form);
    }, true);

    document.querySelectorAll('form').forEach((form) => {
        if (form.querySelector('.is-invalid') || form.closest('.has-validation-errors')) {
            shakeForm(form);
        }
        form.addEventListener('input', () => form.classList.remove('form-validation-error'));

        form.addEventListener('submit', (event) => {
            // Leave custom AJAX, validation, and confirmation handlers alone.
            if (event.defaultPrevented) return;
            const button = event.submitter || form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]');
            if (!button || button.disabled || button.dataset.noLoading === 'true') return;

            button.classList.add('is-submitting');
            button.setAttribute('aria-busy', 'true');
            button.disabled = true;
            const spinner = document.createElement('span');
            spinner.className = 'submit-spinner';
            spinner.setAttribute('aria-hidden', 'true');
            button.appendChild(spinner);
        });
    });

    // Animate only numeric figures explicitly marked by the server-rendered view.
    if (!reduceMotion && !window.matchMedia('print').matches) {
        const figures = [...document.querySelectorAll('[data-count-value][data-count-final]')];
        const duration = 700;
        figures.forEach((element) => {
            const end = Number(element.dataset.countValue);
            const finalText = element.dataset.countFinal;
            if (!Number.isFinite(end) || !finalText) return;

            const match = /-?[\d,]+(?:\.\d+)?/.exec(finalText);
            if (!match) return;
            const prefix = finalText.slice(0, match.index);
            const numberText = match[0];
            const suffix = finalText.slice(match.index + numberText.length);
            const decimals = (numberText.split('.')[1] || '').length;
            const formatter = new Intl.NumberFormat('en-US', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals,
            });
            const startedAt = performance.now();

            const frame = (now) => {
                const progress = Math.min(1, (now - startedAt) / duration);
                const eased = 1 - Math.pow(1 - progress, 3);
                element.textContent = `${prefix}${formatter.format(end * eased)}${suffix}`;
                if (progress < 1) requestAnimationFrame(frame);
                else element.textContent = finalText;
            };
            requestAnimationFrame(frame);
        });
    }

    window.addEventListener('beforeprint', () => {
        document.querySelectorAll('[data-count-final]').forEach((element) => {
            element.textContent = element.dataset.countFinal;
        });
    });
})();
