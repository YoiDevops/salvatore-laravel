const storageKey = 'salvatore-accessibility-settings';
const defaults = {
	fontScale: '100',
	highContrast: false,
	lowSaturation: false,
	pauseAnimations: false,
	readableFont: false,
	lineSpacing: 'normal',
	letterSpacing: 'normal',
	colorSupport: false,
	underlineLinks: false,
	highlightHeadings: false,
};
const allowedValues = {
	fontScale: ['100', '115', '130', '150'],
	lineSpacing: ['normal', 'relaxed', 'wide'],
	letterSpacing: ['normal', 'relaxed', 'wide'],
};

const loadSettings = () => {
	const stored = localStorage.getItem(storageKey);

	if (!stored) return { ...defaults };

	try {
		const parsed = JSON.parse(stored);

		return Object.fromEntries(Object.entries(defaults).map(([key, defaultValue]) => {
			const value = parsed?.[key];
			const valid = Array.isArray(allowedValues[key])
				? allowedValues[key].includes(value)
				: typeof value === typeof defaultValue;

			return [key, valid ? value : defaultValue];
		}));
	} catch (error) {
		console.warn('No se pudieron leer las preferencias de accesibilidad guardadas.', error);
		return { ...defaults };
	}
};

let settings = loadSettings();
let activeUtterance = null;

const widgetMarkup = `
	<button class="accessibility-trigger" type="button" aria-label="Abrir opciones de accesibilidad" aria-controls="accessibility-panel" aria-expanded="false">
		<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="4.5" r="2"/><path d="M12 8v7M4.5 9.5 12 12l7.5-2.5M12 15l-5 6m5-6 5 6"/></svg>
	</button>
	<aside class="accessibility-panel" id="accessibility-panel" role="dialog" aria-labelledby="accessibility-title" hidden>
		<header class="accessibility-header">
			<div class="accessibility-heading-icon" aria-hidden="true"><svg class="accessibility-person-icon" viewBox="0 0 24 24"><circle cx="12" cy="4.5" r="2"/><path d="M12 8v7M4.5 9.5 12 12l7.5-2.5M12 15l-5 6m5-6 5 6"/></svg></div>
			<div>
				<h2 id="accessibility-title">Accesibilidad</h2>
				<p>Mejora tu experiencia personalizándola</p>
			</div>
			<button class="accessibility-close" type="button" aria-label="Cerrar opciones de accesibilidad">×</button>
		</header>
		<div class="accessibility-content">
			<div class="accessibility-grid">
				<button class="accessibility-tile accessibility-reader" type="button" data-action="reader" aria-pressed="false">
					<span class="accessibility-icon" aria-hidden="true">◉</span>
					<span class="accessibility-tile-label">Lectura en voz alta</span>
				</button>
				<div class="accessibility-tile accessibility-choice-tile">
					<span class="accessibility-icon" aria-hidden="true">T</span>
					<span class="accessibility-tile-label">Tamaño de texto</span>
					<div class="accessibility-choice-row" role="group" aria-label="Tamaño de texto">
						<button type="button" data-setting="fontScale" data-value="100" aria-label="Tamaño normal" aria-pressed="false">A</button>
						<button type="button" data-setting="fontScale" data-value="115" aria-label="Tamaño grande" aria-pressed="false">A</button>
						<button type="button" data-setting="fontScale" data-value="130" aria-label="Tamaño muy grande" aria-pressed="false">A</button>
						<button type="button" data-setting="fontScale" data-value="150" aria-label="Tamaño máximo" aria-pressed="false">A</button>
					</div>
				</div>
				<button class="accessibility-tile" type="button" data-setting="highContrast" aria-pressed="false">
					<span class="accessibility-icon" aria-hidden="true">◐</span>
					<span class="accessibility-tile-label">Alto contraste</span>
				</button>
				<button class="accessibility-tile" type="button" data-setting="lowSaturation" aria-pressed="false">
					<span class="accessibility-icon" aria-hidden="true">◎</span>
					<span class="accessibility-tile-label">Reducir saturación</span>
					<span class="accessibility-meter" aria-hidden="true"></span>
				</button>
				<button class="accessibility-tile" type="button" data-setting="pauseAnimations" aria-pressed="false">
					<span class="accessibility-icon" aria-hidden="true">Ⅱ</span>
					<span class="accessibility-tile-label">Pausar animaciones</span>
				</button>
				<button class="accessibility-tile" type="button" data-setting="readableFont" aria-pressed="false">
					<span class="accessibility-icon" aria-hidden="true">A</span>
					<span class="accessibility-tile-label">Fuente legible</span>
				</button>
				<div class="accessibility-tile accessibility-choice-tile">
					<span class="accessibility-icon" aria-hidden="true">↕</span>
					<span class="accessibility-tile-label">Interlineado</span>
					<div class="accessibility-choice-row" role="group" aria-label="Interlineado">
						<button type="button" data-setting="lineSpacing" data-value="normal" aria-label="Interlineado normal" aria-pressed="false">1</button>
						<button type="button" data-setting="lineSpacing" data-value="relaxed" aria-label="Interlineado amplio" aria-pressed="false">2</button>
						<button type="button" data-setting="lineSpacing" data-value="wide" aria-label="Interlineado muy amplio" aria-pressed="false">3</button>
					</div>
				</div>
				<div class="accessibility-tile accessibility-choice-tile">
					<span class="accessibility-icon" aria-hidden="true">↔</span>
					<span class="accessibility-tile-label">Interletrado</span>
					<div class="accessibility-choice-row" role="group" aria-label="Espaciado entre letras">
						<button type="button" data-setting="letterSpacing" data-value="normal" aria-label="Espaciado normal" aria-pressed="false">1</button>
						<button type="button" data-setting="letterSpacing" data-value="relaxed" aria-label="Espaciado amplio" aria-pressed="false">2</button>
						<button type="button" data-setting="letterSpacing" data-value="wide" aria-label="Espaciado muy amplio" aria-pressed="false">3</button>
					</div>
				</div>
			</div>
			<button class="accessibility-switch-row" type="button" role="switch" data-setting="colorSupport" aria-checked="false">
				<span class="accessibility-heading-icon" aria-hidden="true">◉</span>
				<span>Apoyos para daltonismo</span>
				<span class="accessibility-switch" aria-hidden="true"></span>
			</button>
			<section class="accessibility-advanced" aria-labelledby="accessibility-advanced-title">
				<h3 id="accessibility-advanced-title">Opciones avanzadas</h3>
				<button class="accessibility-advanced-option" type="button" data-setting="underlineLinks" aria-pressed="false">
					<span>Subrayar todos los enlaces</span><span class="accessibility-check" aria-hidden="true"></span>
				</button>
				<button class="accessibility-advanced-option" type="button" data-setting="highlightHeadings" aria-pressed="false">
					<span>Resaltar encabezados</span><span class="accessibility-check" aria-hidden="true"></span>
				</button>
			</section>
			<p class="accessibility-status" aria-live="polite"></p>
		</div>
		<footer class="accessibility-footer">
			<button type="button" data-action="reset">Restablecer configuración</button>
		</footer>
	</aside>
`;

const persistSettings = () => {
	localStorage.setItem(storageKey, JSON.stringify(settings));
};

const updatePageStyles = () => {
	const root = document.documentElement;
	root.style.fontSize = settings.fontScale === '100' ? '' : `${settings.fontScale}%`;
	root.dataset.a11yContrast = String(settings.highContrast);
	root.dataset.a11ySaturation = String(settings.lowSaturation);
	root.dataset.a11yMotion = String(settings.pauseAnimations);
	root.dataset.a11yFont = String(settings.readableFont);
	root.dataset.a11yLineSpacing = settings.lineSpacing;
	root.dataset.a11yLetterSpacing = settings.letterSpacing;
	root.dataset.a11yColorSupport = String(settings.colorSupport);
	root.dataset.a11yUnderlineLinks = String(settings.underlineLinks);
	root.dataset.a11yHighlightHeadings = String(settings.highlightHeadings);

	const filters = [];
	if (settings.highContrast) filters.push('contrast(1.25)');
	if (settings.lowSaturation) filters.push('saturate(0.45)');

	Array.from(document.body.children)
		.filter((element) => element.id !== 'accessibility-widget')
		.forEach((element) => {
			element.style.filter = filters.join(' ') || '';
		});
};

const updateControls = (widget) => {
	widget.querySelectorAll('[data-setting]').forEach((control) => {
		const { setting, value } = control.dataset;
		const selected = value ? settings[setting] === value : settings[setting];

		if (control.hasAttribute('aria-checked')) {
			control.setAttribute('aria-checked', String(Boolean(selected)));
		} else if (control.hasAttribute('aria-pressed')) {
			control.setAttribute('aria-pressed', String(Boolean(selected)));
		}

		control.classList.toggle('is-active', Boolean(selected));
	});

	const readerButton = widget.querySelector('[data-action="reader"]');
	readerButton?.setAttribute('aria-pressed', String(Boolean(activeUtterance)));
	readerButton?.classList.toggle('is-active', Boolean(activeUtterance));
};

const setSetting = (key, value) => {
	settings[key] = value;
	persistSettings();
	updatePageStyles();
};

const stopReading = (widget) => {
	window.speechSynthesis?.cancel();
	activeUtterance = null;
	updateControls(widget);
};

const startReading = (widget) => {
	if (!('speechSynthesis' in window) || !('SpeechSynthesisUtterance' in window)) {
		widget.querySelector('.accessibility-status').textContent = 'La lectura en voz alta no está disponible en este navegador.';
		return;
	}

	const content = document.body.cloneNode(true);
	content.querySelector('#accessibility-widget')?.remove();
	const text = content.innerText.replace(/\s+/g, ' ').trim();

	if (!text) {
		widget.querySelector('.accessibility-status').textContent = 'No hay texto disponible para leer en esta página.';
		return;
	}

	window.speechSynthesis.cancel();
	activeUtterance = new SpeechSynthesisUtterance(text);
	activeUtterance.lang = document.documentElement.lang || 'es-CO';
	activeUtterance.onend = () => {
		activeUtterance = null;
		updateControls(widget);
	};
	activeUtterance.onerror = (event) => {
		activeUtterance = null;
		widget.querySelector('.accessibility-status').textContent = `No se pudo completar la lectura: ${event.error}.`;
		updateControls(widget);
	};
	widget.querySelector('.accessibility-status').textContent = 'Lectura en voz alta activada. Presiona para detenerla.';
	window.speechSynthesis.speak(activeUtterance);
	updateControls(widget);
};

const initializeAccessibilityWidget = () => {
	if (!document.body || document.getElementById('accessibility-widget')) return;

	const widget = document.createElement('div');
	widget.id = 'accessibility-widget';
	widget.innerHTML = widgetMarkup;
	document.body.appendChild(widget);
	updatePageStyles();
	updateControls(widget);

	const trigger = widget.querySelector('.accessibility-trigger');
	const panel = widget.querySelector('.accessibility-panel');
	const closeButton = widget.querySelector('.accessibility-close');

	const closePanel = (returnFocus = false) => {
		panel.hidden = true;
		trigger.setAttribute('aria-expanded', 'false');
		if (returnFocus) trigger.focus();
	};

	trigger.addEventListener('click', () => {
		panel.hidden = !panel.hidden;
		trigger.setAttribute('aria-expanded', String(!panel.hidden));
		if (!panel.hidden) closeButton.focus();
	});
	closeButton.addEventListener('click', () => closePanel(true));

	widget.addEventListener('click', (event) => {
		const control = event.target.closest('[data-setting], [data-action]');
		if (!control) return;

		if (control.dataset.action === 'reset') {
			settings = { ...defaults };
			persistSettings();
			updatePageStyles();
			updateControls(widget);
			widget.querySelector('.accessibility-status').textContent = 'La configuración se restableció.';
			return;
		}

		if (control.dataset.action === 'reader') {
			if (activeUtterance) stopReading(widget);
			else startReading(widget);
			return;
		}

		const { setting, value } = control.dataset;
		setSetting(setting, value || !settings[setting]);
		updateControls(widget);
	});

	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && !panel.hidden) closePanel(true);
	});

	document.addEventListener('livewire:navigated', () => {
		if (activeUtterance) stopReading(widget);
		updatePageStyles();
	});
};

document.addEventListener('DOMContentLoaded', initializeAccessibilityWidget);
document.addEventListener('livewire:navigated', initializeAccessibilityWidget);
