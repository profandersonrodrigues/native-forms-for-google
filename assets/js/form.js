(() => {
	'use strict';

	// Copia apenas a formatação permitida, nunca atributos arbitrários.
	function confirmation(status, data) {
		status.textContent = data.message;
		if (!data.formatted || typeof data.formatted !== 'string') return;
		const template = document.createElement('template');
		template.innerHTML = data.formatted;
		const allowed = new Set(['P','BR','B','STRONG','EM','I','U','UL','OL','LI','A']);
		for (const node of template.content.querySelectorAll('*')) {
			if (!allowed.has(node.tagName)) return;
			const href = node.getAttribute('href');
			for (const name of node.getAttributeNames()) node.removeAttribute(name);
			if (node.tagName === 'A' && href) {
				try {
					const url = new URL(href, location.href);
					if (['https:', 'http:', 'mailto:'].includes(url.protocol)) node.href = url.href;
				} catch { /* Mantém apenas o texto. */ }
			}
		}
		status.replaceChildren(template.content);
	}

	function init(form) {
		// Um otimizador pode executar o mesmo arquivo mais de uma vez.
		if (form.dataset.nfgMounted === '1') return;
		form.dataset.nfgMounted = '1';
		const pages = Array.from(form.querySelectorAll('section'));
		const fields = Array.from(form.querySelectorAll('fieldset'));
		const back = form.querySelector('.nfg-back');
		const submit = form.querySelector('[type=submit]');
		const status = form.querySelector('.nfg-status');
		const labels = JSON.parse(form.dataset.labels);
		const history = [0];
		let busy = false;
		let pending = null;
		let started = 0;
		const current = () => pages[history[history.length - 1]];

		function value(field) {
			const selected = field.querySelectorAll(':checked');
			switch (field.dataset.type) {
				case 'CHECKBOX':
					return selected.length ? Array.from(selected, input => input.value) : null;
				case 'MULTIPLE_CHOICE':
					return selected.length ? selected[0].value : null;
				case 'SCALE':
					return selected.length ? Number(selected[0].value) : null;
				case 'LIST':
					return field.querySelector('select').value || null;
				default:
					return field.querySelector('input, textarea').value.trim() || null;
			}
		}

		function nextPage() {
			const index = history[history.length - 1];
			if (index === pages.length - 1) return 'SUBMIT';
			let next = JSON.parse(current().dataset.next);
			for (const field of current().querySelectorAll('fieldset')) {
				const routes = JSON.parse(field.dataset.routes);
				if (!routes.length) continue;
				const list = field.querySelector('select');
				const selected = list ? list.selectedIndex - 1 :
					Array.from(field.querySelectorAll('input')).findIndex(input => input.checked);
				if (routes[selected] != null) next = routes[selected];
			}
			if (next === 'CONTINUE') return index + 1;
			return next === 'RESTART' ? 0 : next;
		}

		function update() {
			submit.textContent = pending ? labels.retry : nextPage() === 'SUBMIT' ? labels.submit : labels.next;
			back.hidden = history.length === 1 || Boolean(pending);
		}

		function show(focus) {
			pages.forEach(page => { page.hidden = page !== current(); });
			status.textContent = '';
			update();
			if (focus) current().focus();
		}

		function validate(field) {
			const error = field.querySelector('.nfg-error');
			const invalid = field.dataset.required === '1' && value(field) === null;
			error.hidden = !invalid;
			error.textContent = invalid ? labels.required : '';
			for (const input of field.querySelectorAll('input, textarea, select')) {
				if (invalid) input.setAttribute('aria-invalid', 'true');
				else input.removeAttribute('aria-invalid');
			}
			return !invalid;
		}

		form.addEventListener('input', event => {
			if (pending) return;
			const field = event.target.closest('fieldset');
			if (field && !field.querySelector('.nfg-error').hidden) validate(field);
			status.textContent = '';
			update();
		});
		back.addEventListener('click', () => {
			if (busy || pending || history.length <= 1) return;
			history.pop();
			show(true);
		});

		async function send() {
			const retry = Boolean(pending);
			if (!pending) {
				const operation = Array.from(crypto.getRandomValues(new Uint8Array(16)),
					n => n.toString(16).padStart(2, '0')).join('');
				const answers = fields.map(field => history.includes(pages.indexOf(field.closest('section'))) ? value(field) : null);
				if (answers.every(answer => answer === null)) {
					status.textContent = labels.empty;
					status.focus();
					return;
				}
				pending = JSON.stringify({ operation, answers, website: form.elements.website.value });
				if (new Blob([pending]).size > 65536) {
					pending = null;
					status.textContent = labels.large;
					return;
				}
				started = Date.now();
			}
			if (Date.now() - started > 86400000) {
				status.textContent = labels.expired;
				return;
			}
			busy = true;
			submit.disabled = back.disabled = true;
			fields.forEach(field => { field.disabled = true; });
			form.setAttribute('aria-busy', 'true');
			status.textContent = '';
			submit.textContent = labels.wait;
			const slow = setTimeout(() => {
				submit.textContent = labels.slow || labels.wait;
			}, 6000);
			const controller = new AbortController();
			const timer = setTimeout(() => controller.abort(), 45000);
			try {
				const response = await fetch(form.dataset.endpoint, {
					method: 'POST', credentials: 'omit', redirect: 'error', signal: controller.signal,
					headers: { 'Content-Type': 'application/json', 'X-NFG-Token': form.dataset.token },
					body: pending
				});
				const data = await response.json();
				if (response.ok && data.confirmed === true && typeof data.message === 'string') {
					pending = null;
					form.reset();
					pages.forEach(page => { page.hidden = true; });
					form.querySelector('.nfg-actions').hidden = true;
					confirmation(status, data);
					if (data.redirect && /^\/(?!\/)[a-z0-9/_-]*$/i.test(data.redirect)) {
						window.setTimeout(() => window.location.assign(data.redirect), 1200);
					}
					return;
				}
				// Após perda da confirmação, recarregar a página descartaria a operação.
				if (retry && ['stale', 'invalid', 'unavailable'].includes(data.code)) {
					status.textContent = labels.verify;
					return;
				}
				if (!retry && ['limited', 'invalid', 'unavailable', 'stale'].includes(data.code)) {
					pending = null;
					fields.forEach(field => { field.disabled = false; });
				}
				status.textContent = typeof data.message === 'string' && ['limited', 'invalid', 'unavailable', 'stale', 'uncertain'].includes(data.code)
					? data.message : labels.unknown;
			} catch {
				status.textContent = labels.unknown;
			} finally {
				clearTimeout(slow);
				clearTimeout(timer);
				form.removeAttribute('aria-busy');
				status.focus();
				if (!form.querySelector('.nfg-actions').hidden) {
					busy = false;
					submit.disabled = back.disabled = false;
					update();
				}
			}
		}

		form.addEventListener('submit', event => {
			event.preventDefault();
			if (busy) return;
			if (pending) return send();
			const invalid = Array.from(current().querySelectorAll('fieldset')).filter(field => !validate(field));
			if (invalid.length) {
				invalid[0].querySelector('input, textarea, select').focus();
				return;
			}
			const next = nextPage();
			if (next === 'SUBMIT') return send();
			if (history.includes(next) || !pages[next]) {
				status.textContent = labels.cycle;
				status.focus();
				return;
			}
			history.push(next);
			show(true);
		});
		show(false);
		form.hidden = false;
	}

	function mount() {
		const forms = document.querySelectorAll('form.nfg-form');
		if (!forms.length) return;
		const form = forms[0];
		// Se um otimizador remover a folha incorporada, recupere a cópia local.
		if (!getComputedStyle(form).getPropertyValue('--nfg-loaded').trim() && form.dataset.nfgCss) {
			const url = new URL(form.dataset.nfgCss, location.href);
			if (url.origin === location.origin && !document.getElementById('nfg-css-recovery')) {
				const link = document.createElement('link');
				link.id = 'nfg-css-recovery';
				link.rel = 'stylesheet';
				link.href = url.href;
				document.head.appendChild(link);
			}
		}
		forms.forEach(init);
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mount, {once:true});
	else mount();
})();
