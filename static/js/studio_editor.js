/* A draft is rendered by the same PHP palette generator and template engine as the site. */
(() => {
    'use strict';

    function initStudio() {
        const form = document.getElementById('studio');
        if (!form || form.dataset.ready) return;
        form.dataset.ready = 'yes';
        const defaults = JSON.parse(form.dataset.defaults);
        const field = key => form.elements.namedItem('design[' + key + ']');
        const keys = Object.keys(defaults).filter(field);
        const get = id => document.getElementById('studio-' + id);
        const status = get('status');
        const report = get('report');
        const page = get('page');
        const device = get('device');
        const light = get('light');
        const canvas = get('canvas');
        const frame = canvas.querySelector('iframe');
        const blocks = get('sections');
        const overrides = form.querySelectorAll('[data-result]');
        const initial = palette();
        const originalOrder = Array.from(blocks.children);
        const presets = {
            dating: { primary: '#b02458', secondary: '#8b3fc5', style: 'rounded', sections: 'intro,profiles,plans' },
            match: { primary: '#203e62', secondary: '#92562d', font: 'serif', style: 'square', hero: 'center', sections: 'intro,plans' },
            clubs: { primary: '#116153', secondary: '#995600', density: 'airy', hero: 'join', sections: 'profiles,intro' },
            members: { primary: '#483db4', secondary: '#126979', style: 'soft', sections: 'plans,profiles,intro' }
        };
        let timer;
        let request;
        let currentPalette;

        function resize() {
            if (!canvas.clientWidth) return;
            const width = Number(device.value);
            const scale = Math.min(1, canvas.clientWidth / width);
            frame.style.width = width + 'px';
            frame.style.height = Math.ceil(canvas.clientHeight / scale) + 'px';
            frame.style.transform = 'scale(' + scale + ')';
        }

        function syncLighting() {
            light.disabled = field('mode').value !== 'system';
            if (light.disabled) light.value = field('mode').value;
        }

        function sync() {
            syncLighting();
            form.querySelectorAll('[data-color]').forEach(picker => {
                picker.value = field(picker.dataset.color).value || field('primary').value;
            });
            const order = field('sections').value.split(',');
            for (const section of Array.from(blocks.children)) {
                section.querySelector('input').checked = order.includes(section.dataset.section);
            }
            for (const key of order) {
                const item = Array.from(blocks.children).find(li => li.dataset.section === key);
                if (item) blocks.append(item);
            }
            for (const item of blocks.children) {
                item.querySelector('[data-step="-1"]').disabled = !item.previousElementSibling;
                item.querySelector('[data-step="1"]').disabled = !item.nextElementSibling;
            }
        }

        function palette() {
            return Object.fromEntries(keys.map(key => [key, field(key).value]));
        }

        function apply(values) {
            for (const key of keys) {
                if (Object.hasOwn(values, key)) field(key).value = values[key];
            }
            sync();
            schedule();
        }

        form.addEventListener('submit', event => {
            if (['restore', 'reset'].includes(event.submitter?.value) && !window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });

        // Never round a near miss up to a passing ratio.
        function ratioLabel(value) {
            return (Math.floor(value * 100) / 100).toFixed(2) + ':1';
        }

        function contrast(a, b) {
            const lum = hex => {
                const channels = Array.isArray(hex) ? hex : hex.match(/[a-f0-9]{2}/gi).map(part => parseInt(part, 16));
                const rgb = channels.slice(0, 3).map(value => value / 255)
                    .map(c => c <= .04045 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4);
                return .2126 * rgb[0] + .7152 * rgb[1] + .0722 * rgb[2];
            };
            const x = lum(a);
            const y = lum(b);
            return (Math.max(x, y) + .05) / (Math.min(x, y) + .05);
        }

        // Measure text in the rendered preview. Never guess the colour behind a photo or gradient.
        function measure(doc) {
            const styles = new Map();
            const style = el => {
                if (!styles.has(el)) styles.set(el, doc.defaultView.getComputedStyle(el));
                return styles.get(el);
            };
            const rgba = color => color.match(/^rgba?\(([\d., ]+)\)$/)?.[1].split(',').map(Number);
            function composite(fg, bg) {
                return fg.slice(0, 3).map((c, i) => c * (fg[3] ?? 1) + bg[i] * (1 - (fg[3] ?? 1)));
            }
            function background(el) {
                if (!el || style(el).backgroundImage !== 'none' || style(el).filter !== 'none'
                    || style(el).opacity !== '1' || style(el).mixBlendMode !== 'normal') return null;
                const color = rgba(style(el).backgroundColor);
                if (!color || color[3] === undefined || color[3] === 1) return color;
                const parent = background(el.parentElement);
                return parent && composite(color, parent);
            }

            let lowest = Infinity;
            let edge = Infinity;
            let unknown = false;
            const warnings = [];
            for (const el of doc.body.querySelectorAll('*')) {
                if (!el.getClientRects().length || style(el).visibility !== 'visible') continue;
                const input = el.matches('textarea,select,input:not([type=hidden],[type=checkbox],[type=radio],' +
                    '[type=file],[type=submit],[type=button],[type=reset])');
                if (input && !el.disabled) {
                    const behind = background(el.parentElement);
                    const line = rgba(style(el).borderTopColor);
                    if (!behind || !line || !parseFloat(style(el).borderTopWidth) || style(el).opacity !== '1') {
                        unknown = true;
                    } else {
                        const ratio = contrast(composite(line, behind), behind);
                        edge = Math.min(edge, ratio);
                        if (ratio < 3) {
                            warnings.push(el.getAttribute('aria-label') || el.name || el.tagName);
                            el.style.outline = '3px dashed var(--ph7-error)';
                        }
                    }
                }
                if (!input && !Array.from(el.childNodes).some(n => n.nodeType === 3 && n.textContent.trim())) continue;
                if (input && !el.value && !el.placeholder && !el.matches('select')) continue;
                const text = el.matches(':placeholder-shown') ? doc.defaultView.getComputedStyle(el, '::placeholder') : style(el);
                const fg = rgba(text.color);
                const bg = background(el);
                if (!fg || !bg || el.closest('video') || style(el).mixBlendMode !== 'normal') {
                    unknown = true;
                    continue;
                }
                let opacity = text === style(el) ? 1 : Number(text.opacity);
                for (let node = el; node; node = node.parentElement) opacity *= Number(style(node).opacity);
                if (opacity === 0) continue;
                if (opacity < 1) {
                    unknown = true;
                    continue;
                }
                const size = parseFloat(text.fontSize);
                const large = size >= 24 || (size >= 18.67 && Number(text.fontWeight) >= 700);
                const ratio = contrast(composite(fg, bg), bg);
                lowest = Math.min(lowest, ratio);
                if (ratio < (large ? 3 : 4.5)) {
                    el.style.outline = '3px dashed var(--ph7-error)';
                    warnings.push((el.textContent.trim() || el.placeholder || el.name || el.tagName).slice(0, 42));
                }
            }
            const summary = [];
            if (Number.isFinite(lowest)) summary.push(report.dataset.measured + ' ' + ratioLabel(lowest));
            if (Number.isFinite(edge)) summary.push(report.dataset.edge + ' ' + ratioLabel(edge));
            if (warnings.length) summary.push(report.dataset.warning + ' ' + warnings.slice(0, 3).join(', '));
            if (unknown) summary.push(report.dataset.unknown);
            return {summary: summary.join('. '), warnings: warnings.length};
        }

        function previewApp(colors) {
            const app = get('app');
            if (!app) return;
            app.hidden = !colors;
            if (!colors) {
                app.querySelector('img').removeAttribute('src');
                return;
            }
            app.querySelector('strong').textContent = field('short').value || field('name').value || field('name').placeholder;
            app.querySelector('.studio-bar').style.backgroundColor = colors.chrome;
            app.querySelector('.studio-launch').style.backgroundColor = colors.launch;
            app.querySelector('small').textContent = colors.chrome + ' / ' + colors.launch;
            const icon = app.querySelector('img');
            const saved = get('saved-icon');
            const removed = form.elements.remove_icon?.checked;
            icon.hidden = removed || !saved || form.elements.icon.files.length > 0;
            if (!icon.hidden) icon.src = saved.src;
        }

        function compareAppearances(colors) {
            for (const result of overrides) {
                const {result: key, token, adjusted} = result.dataset;
                const selected = field(key).value.toLowerCase();
                const rendered = colors?.[light.value][token];
                const corrected = selected && rendered && selected !== rendered;
                result.textContent = rendered ? (corrected ? adjusted + ' ' : '') + rendered : '';
                if (rendered && !selected) form.querySelector('[data-color="' + key + '"]').value = rendered;
            }
            const panel = get('palette');
            if (!panel) return;
            panel.hidden = !colors;
            if (!colors) return;

            for (const row of panel.querySelectorAll('[data-ink]')) {
                const {ink, paper} = row.dataset;
                ['light', 'dark'].forEach((mode, index) => {
                    const label = colors[mode][ink];
                    const surface = colors[mode][paper];
                    const ratio = contrast(label, surface);
                    const cell = row.cells[index + 1];
                    const chip = document.createElement('span');
                    chip.className = 'studio-swatch';
                    if (ratio >= Number(row.dataset.target)) {
                        chip.style.backgroundColor = surface;
                        chip.style.color = label;
                    } else {
                        chip.textContent = panel.dataset.below + ' ';
                    }
                    chip.textContent += ratioLabel(ratio);
                    const codes = document.createElement('small');
                    codes.textContent = label + ' / ' + surface;
                    cell.replaceChildren(chip, codes);
                });
            }
        }

        function describe(colors) {
            currentPalette = colors;
            previewApp(colors.app);
            const target = colors[light.value];
            const buttonChanged = field('button').type !== 'hidden' && ((field('button').value || field('primary').value).toLowerCase() !== target.primary
                || (field('label').value && field('label').value.toLowerCase() !== target['on-primary'])
                || (field('hover').value && field('hover').value.toLowerCase() !== target['primary-dark']));
            compareAppearances(colors);
            const adjusted = buttonChanged || Object.keys(adjustedColours(target)).length > 0;
            report.textContent = (adjusted ? report.dataset.fixed + ' · ' : '') + report.dataset.check + ' · ' +
                report.dataset.note;
            get('fix').disabled = !adjusted;
            get('fix').dataset.adjust = buttonChanged ? 'yes' : 'no';
            get('fix').dataset.solid = 'no';
        }

        function previewFailed() {
            status.textContent = status.dataset.failed;
            report.textContent = '';
            compareAppearances(null);
            previewApp(null);
            currentPalette = null;
            get('fix').disabled = true;
        }

        async function preview() {
            request?.abort();
            clearTimeout(timer);
            if (!form.checkValidity()) {
                get('fix').disabled = true;
                report.textContent = '';
                compareAppearances(null);
                previewApp(null);
                currentPalette = null;
                canvas.removeAttribute('aria-busy');
                status.textContent = field('theme').value ? status.dataset.failed : field('theme').validationMessage;
                return;
            }
            syncLighting();
            get('fix').disabled = true;
            compareAppearances(null);
            previewApp(null);
            currentPalette = null;
            report.textContent = '';
            const payload = new FormData();
            payload.set('preview_token', form.dataset.previewToken);
            payload.set('screen', page.value);
            payload.set('device', device.value);
            payload.set('lighting', light.value);
            for (const [key, value] of Object.entries(palette())) {
                payload.set('design[' + key + ']', value);
            }
            for (const key of ['icon', 'cover']) {
                if (form.elements['remove_' + key]?.checked) payload.set('remove_' + key, '1');
            }
            const job = new AbortController();
            request = job;
            try {
                const response = await fetch(form.dataset.preview, {
                    method: 'POST', body: payload, signal: job.signal, credentials: 'same-origin', redirect: 'error'
                });
                if (!response.ok || !response.headers.has('X-Studio-Palette')) throw new Error();
                const markup = await response.text();
                if (job.signal.aborted) return;
                frame.srcdoc = markup;
                describe(JSON.parse(response.headers.get('X-Studio-Palette')));
            } catch (error) {
                if (!job.signal.aborted) {
                    previewFailed();
                }
            } finally {
                if (!job.signal.aborted) canvas.removeAttribute('aria-busy');
            }
        }

        function schedule() {
            request?.abort();
            clearTimeout(timer);
            get('fix').disabled = true;
            report.textContent = '';
            compareAppearances(null);
            previewApp(null);
            currentPalette = null;
            get('revert').disabled = false;
            status.textContent = status.dataset.changed;
            canvas.setAttribute('aria-busy', 'true');
            timer = setTimeout(preview, 220);
        }

        form.addEventListener('input', event => {
            const control = event.target;
            if (control === get('include-layout')) return;
            if (['icon', 'cover'].includes(control.name) && form.elements['remove_' + control.name]) {
                form.elements['remove_' + control.name].checked = false;
            }
            if (control.name?.startsWith('remove_') && control.checked) form.elements[control.name.slice(7)].value = '';
            if (control.dataset.color) field(control.dataset.color).value = control.value;
            if (control.matches('[name^="design["]') && /^#[0-9a-f]{6}$/i.test(control.value)) {
                const picker = form.querySelector('[data-color="' + control.name.slice(7, -1) + '"]');
                if (picker) picker.value = control.value;
            }
            if (control.closest('#studio-sections')) {
                field('sections').value = Array.from(blocks.children)
                    .filter(item => item.querySelector('input').checked).map(item => item.dataset.section).join(',');
            }
            if (control === field('mode')) syncLighting();
            if (control === device) resize();
            if (control === page || control === light || control === device) {
                preview();
                return;
            }
            if (control.name || control.dataset.color || control.closest('#studio-sections')) schedule();
        });
        blocks.addEventListener('click', event => {
            const button = event.target.closest('[data-step]');
            if (!button) return;
            const item = button.parentElement;
            const sibling = button.dataset.step === '-1' ? item.previousElementSibling : item.nextElementSibling;
            if (!sibling) return;
            if (button.dataset.step === '-1') sibling.before(item);
            else sibling.after(item);
            item.querySelector('input').dispatchEvent(new Event('input', {bubbles: true}));
            sync();
            if (!button.disabled) button.focus();
            else item.querySelector('input').focus();
        });
        form.querySelectorAll('[data-show]').forEach(btn => btn.addEventListener('click', () => {
            if (btn.dataset.device) {
                device.value = btn.dataset.device;
                resize();
            }
            page.value = btn.dataset.show;
            page.focus();
            preview();
        }));
        get('revert').addEventListener('click', () => {
            for (const key of ['icon', 'cover']) {
                form.elements[key].value = '';
                const remove = form.elements['remove_' + key];
                if (remove) remove.checked = false;
            }
            blocks.append(...originalOrder);
            apply(initial);
            status.textContent = status.dataset.reverted;
            get('revert').disabled = true;
            get('preset').focus();
        });
        get('preset').addEventListener('change', event => {
            const preset = presets[event.target.value];
            if (preset) {
                const values = {...preset};
                for (const key of ['font', 'style', 'density', 'hero']) values[key] ??= defaults[key];
                if (!get('include-layout').checked) {
                    delete values.sections;
                    delete values.hero;
                } else if (!blocks.querySelector('[data-section="plans"]')) {
                    values.sections = values.sections.split(',').filter(key => key !== 'plans').join(',');
                }
                apply(values);
            }
            event.target.value = '';
        });
        function adjustedColours(palette) {
            const changes = {};
            for (const result of overrides) {
                const {result: key, token} = result.dataset;
                const selected = field(key).value.toLowerCase();
                if (selected && palette[token] !== selected) changes[key] = palette[token];
            }
            return changes;
        }

        form.querySelectorAll('[data-auto]').forEach(button => button.addEventListener('click', () => {
            apply({[button.dataset.auto]: ''});
        }));
        get('auto-palette').addEventListener('click', event => {
            // Only reset visible palette overrides. Brand, app and site-wide button settings stay independent.
            const colours = event.currentTarget.closest('details').querySelectorAll('[data-color]');
            apply(Object.fromEntries(Array.from(colours, picker => [picker.dataset.color, ''])));
        });
        get('fix').addEventListener('click', () => {
            if (!currentPalette) return;
            const palette = currentPalette[light.value];
            const changes = adjustedColours(palette);
            if (get('fix').dataset.adjust === 'yes') {
                Object.assign(changes, {button: palette.primary, label: palette['on-primary'], hover: palette['primary-dark']});
            }
            if (get('fix').dataset.solid === 'yes') changes.contrast = 'solid';
            apply(changes);
            status.textContent = status.dataset.fix;
        });
        keys.forEach(key => {
            const label = field(key).closest('label') || field(key).closest('.studio-color')?.querySelector('.studio-colour-name');
            if (label) get('property').add(new Option(label.firstChild.textContent.trim(), key));
        });
        get('reset-one').addEventListener('click', () => {
            const key = get('property').value;
            apply({[key]: defaults[key]});
        });
        get('clear').addEventListener('click', () => {
            for (const key of ['icon', 'cover']) {
                form.elements[key].value = '';
                const remove = form.elements['remove_' + key];
                if (remove) remove.checked = true;
            }
            apply(defaults);
        });
        get('export').addEventListener('click', () => {
            if (!form.reportValidity()) return;
            const link = document.createElement('a');
            link.href = URL.createObjectURL(new Blob([JSON.stringify({version: 1, design: palette()}, null, 2)], {type:'application/json'}));
            link.download = 'community-design.json';
            link.click();
            URL.revokeObjectURL(link.href);
        });
        get('import').addEventListener('change', async event => {
            try {
                const file = event.target.files[0];
                if (!file || file.size > 16000) throw new Error();
                const data = JSON.parse(await file.text());
                // Earlier files lack settings added after version 1.
                if (data.version === 1 && data.design && typeof data.design === 'object') {
                    for (const key of ['contrast', 'reading', 'page', 'card', 'ink', 'link']) {
                        if (!Object.hasOwn(data.design, key)) data.design[key] = defaults[key];
                    }
                }
                if (data.version !== 1 || !data.design || Object.keys(data.design).length !== keys.length) throw new Error();
                for (const key of keys) {
                    const value = data.design[key];
                    const control = field(key).cloneNode(true);
                    if (typeof value !== 'string' || /[<>{}\x00-\x1f]/.test(value)) throw new Error();
                    control.value = value;
                    if (control.value !== value || !control.checkValidity() || (control.maxLength > 0 && value.length > control.maxLength)) throw new Error();
                }
                const sections = data.design.sections ? data.design.sections.split(',') : [];
                if (new Set(sections).size !== sections.length || sections.some(key => !['intro', 'profiles', 'plans'].includes(key))) throw new Error();
                apply(data.design);
            } catch {
                status.textContent = status.dataset.import;
            }
            event.target.value = '';
        });
        // Use the live artwork rules, but keep the selected files in this tab until the owner saves.
        async function previewImage(doc, key) {
            const file = form.elements[key].files[0];
            const appIcon = key === 'icon' && get('app')?.querySelector('img');
            if (!file || (!appIcon && !doc.querySelector(key === 'cover' ? '.splash_signup_block' : '#logo'))) return;
            if (file.size > 2097152 || !['image/jpeg', 'image/png'].includes(file.type)) throw new Error();

            const image = new Image();
            const url = URL.createObjectURL(file);
            try {
                await new Promise((resolve, reject) => {
                    image.onload = resolve;
                    image.onerror = reject;
                    image.src = url;
                });
            } catch (error) {
                URL.revokeObjectURL(url);
                throw error;
            }
            if (doc !== frame.contentDocument) {
                URL.revokeObjectURL(url);
                return;
            }
            if (appIcon) {
                appIcon.src = url;
                appIcon.hidden = false;
            }
            doc.body.style.setProperty('--ph7-' + key + '-image', 'url("' + url + '")');
            doc.body.classList.add('studio-with-' + key);
            frame.addEventListener('load', () => URL.revokeObjectURL(url), {once: true});
        }

        frame.addEventListener('load', async () => {
            const doc = frame.contentDocument;
            if (!doc?.body || !doc.body.classList.contains('ph7-studio') || request?.signal.aborted) return;
            doc.body.inert = true;
            doc.addEventListener('click', event => event.preventDefault(), true);
            const job = request;
            const isCurrent = () => !job.signal.aborted && doc === frame.contentDocument;
            try {
                await Promise.all(['cover', 'icon'].map(key => previewImage(doc, key)));
            } catch {
                if (isCurrent()) previewFailed();
                return;
            }
            if (!isCurrent()) return;

            const result = measure(doc);
            report.textContent += ' ' + result.summary;
            const solid = result.warnings > 0 && field('contrast').value !== 'solid';
            get('fix').dataset.solid = solid ? 'yes' : 'no';
            if (solid && currentPalette && !canvas.hasAttribute('aria-busy')) get('fix').disabled = false;
        });
        new ResizeObserver(resize).observe(canvas);
        sync();
        resize();
        preview();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initStudio);
    else initStudio();
})();
