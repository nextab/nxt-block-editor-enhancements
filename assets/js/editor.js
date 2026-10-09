(function (wp, config) {
	'use strict';

	if (!wp || !config || !wp.hooks?.addFilter) {
		return;
	}

	const features = config.features ?? {};
	const { addFilter } = wp.hooks;
	const { subscribe, select } = wp.data ?? {};
	const { createElement: el, Fragment } = wp.element ?? {};
	const { InspectorControls } = wp.blockEditor ?? {};
	const { ToggleControl } = wp.components ?? {};
	const { __ } = wp.i18n ?? { __: (s) => s };

	const LINKED_ICON_PATH = 'M10 17.389H8.444A5.194';
	const EQUAL_HEIGHT_CLASS = 'has-equal-item-height';
	const PADDING_LABELS = ['padding', 'innenabstand'];
	const MARGIN_LABELS = ['margin', 'außenabstand', 'aussenabstand'];
	const INNER_CONTENT_WIDTH_ALIASES = [
		'inner blocks use content width',
		'innenblöcke nutzen inhaltsbreite',
		'innenblocks nutzen inhaltsbreite',
	];
	const LAYOUT_MENU_ALIASES = [
		'inhaltsbreite',
		'erweiterte breite',
		'anordnung',
		'content width',
		'wide width',
		'justification',
	];

	function hasSpacingSupport(spacing, key) {
		if (spacing === true) {
			return true;
		}
		if (!spacing || typeof spacing !== 'object') {
			return false;
		}
		return spacing[key] === true || Array.isArray(spacing[key]);
	}

	function mergeDefaultControls(spacing, next) {
		return {
			...(typeof spacing.defaultControls === 'object' ? spacing.defaultControls : {}),
			...(typeof spacing.__experimentalDefaultControls === 'object'
				? spacing.__experimentalDefaultControls
				: {}),
			...next,
		};
	}

	addFilter(
		'blocks.registerBlockType',
		'nxt-block-editor-enhancements/spacing-default-controls',
		(settings) => {
			if (!features.expand_padding && !features.expand_margin) {
				return settings;
			}

			const spacing = settings.supports?.spacing;
			if (spacing !== true && (!spacing || typeof spacing !== 'object')) {
				return settings;
			}

			const spacingObject = spacing === true
				? { padding: true, margin: true }
				: { ...spacing };

			const nextControls = {};
			if (features.expand_padding && hasSpacingSupport(spacingObject, 'padding')) {
				nextControls.padding = true;
			}
			if (features.expand_margin && hasSpacingSupport(spacingObject, 'margin')) {
				nextControls.margin = true;
			}
			if (!Object.keys(nextControls).length) {
				return settings;
			}

			const defaultControls = mergeDefaultControls(spacingObject, nextControls);

			return {
				...settings,
				supports: {
					...settings.supports,
					spacing: {
						...spacingObject,
						defaultControls,
						__experimentalDefaultControls: defaultControls,
					},
				},
			};
		}
	);

	function hasToken(className, token) {
		return (className ?? '').split(/\s+/).filter(Boolean).includes(token);
	}

	function toggleToken(className, token, enabled) {
		const tokens = new Set((className ?? '').split(/\s+/).filter(Boolean));
		if (enabled) {
			tokens.add(token);
		} else {
			tokens.delete(token);
		}
		return Array.from(tokens).join(' ');
	}

	if (
		features.equal_grid_height &&
		el &&
		InspectorControls &&
		ToggleControl
	) {
		addFilter(
			'editor.BlockEdit',
			'nxt-block-editor-enhancements/equal-grid-height',
			(BlockEdit) => (props) => {
				const isGrid = props.attributes?.layout?.type === 'grid';
				const checked = hasToken(props.attributes?.className, EQUAL_HEIGHT_CLASS);

				return el(
					Fragment,
					null,
					el(BlockEdit, props),
					isGrid
						? el(
							InspectorControls,
							{ group: 'styles' },
							el(ToggleControl, {
								__nextHasNoMarginBottom: true,
								label: __('Equal item height', 'nxt-block-editor-enhancements'),
								help: __(
									'Make every item in this grid the same height.',
									'nxt-block-editor-enhancements'
								),
								checked,
								onChange: (value) => {
									props.setAttributes({
										className: toggleToken(
											props.attributes.className,
											EQUAL_HEIGHT_CLASS,
											value
										),
									});
								},
							})
						)
						: null
				);
			}
		);
	}

	function normalizeLabel(text) {
		return (text ?? '').toLowerCase().replace(/\s+/g, ' ').trim();
	}

	function labelMatches(text, aliases) {
		const normalized = normalizeLabel(text);
		return aliases.some((alias) => normalized.includes(alias));
	}

	function sleep(ms) {
		return new Promise((resolve) => window.setTimeout(resolve, ms));
	}

	function waitFor(getter, timeout, interval) {
		const max = timeout ?? 800;
		const step = interval ?? 25;
		return new Promise((resolve) => {
			const start = Date.now();
			function tick() {
				const value = getter();
				if (value) {
					resolve(value);
					return;
				}
				if (Date.now() - start >= max) {
					resolve(null);
					return;
				}
				window.setTimeout(tick, step);
			}
			tick();
		});
	}

	function getCanvasIframe() {
		return document.querySelector(
			'iframe[name="editor-canvas"], iframe.editor-canvas__iframe, .block-editor-iframe__container iframe'
		);
	}

	function inspectorRoot() {
		return document.querySelector('.block-editor-block-inspector, .interface-interface-skeleton__sidebar');
	}

	function captureFocus() {
		const iframe = getCanvasIframe();
		return {
			parentActive: document.activeElement,
			iframe,
			canvasActive: iframe?.contentDocument?.activeElement ?? null,
		};
	}

	function restoreCanvasFocus(snapshot) {
		const parentActive = snapshot?.parentActive;
		if (parentActive && inspectorRoot()?.contains(parentActive) && parentActive !== document.body) {
			return;
		}

		const iframe = snapshot?.iframe && document.contains(snapshot.iframe)
			? snapshot.iframe
			: getCanvasIframe();

		if (iframe) {
			iframe.focus({ preventScroll: true });
			const doc = iframe.contentDocument;
			const canvasActive = snapshot?.canvasActive && doc?.contains(snapshot.canvasActive)
				? snapshot.canvasActive
				: doc?.querySelector('.block-editor-block-list__block.is-selected, [data-block].is-selected');
			if (canvasActive && canvasActive !== doc.body && typeof canvasActive.focus === 'function') {
				canvasActive.focus({ preventScroll: true });
			}
			return;
		}

		if (parentActive && typeof parentActive.focus === 'function' && document.contains(parentActive)) {
			parentActive.focus({ preventScroll: true });
		}
	}

	function nativeClick(el) {
		if (!el || typeof el.click !== 'function') {
			return;
		}
		el.click();
	}

	function hideOverlay(el) {
		if (!el) {
			return;
		}
		el.style.opacity = '0';
		el.style.pointerEvents = 'none';
	}

	function restoreOverlay(el) {
		if (!el) {
			return;
		}
		el.style.opacity = '';
		el.style.pointerEvents = '';
	}

	function isSpacingLinkButtonLinked(linkButton) {
		const ariaLabel = (linkButton.getAttribute('aria-label') ?? '').toLowerCase();
		if (ariaLabel.includes('unlink') || ariaLabel.includes('entkopp')) {
			return true;
		}
		if (ariaLabel.includes('koppeln') || ariaLabel.includes('link sides') || ariaLabel.includes('link values')) {
			return false;
		}
		const pathD = linkButton.querySelector('svg path')?.getAttribute('d') ?? '';
		return pathD.includes(LINKED_ICON_PATH);
	}

	function spacingControlKind(control) {
		const headerText = normalizeLabel(
			control.querySelector('.spacing-sizes-control__header')?.textContent ?? control.textContent ?? ''
		);
		if (PADDING_LABELS.some((alias) => headerText.includes(alias))) {
			return 'padding';
		}
		if (MARGIN_LABELS.some((alias) => headerText.includes(alias))) {
			return 'margin';
		}
		return '';
	}

	function spacingControlVisible(kind) {
		return Array.from(document.querySelectorAll('.spacing-sizes-control')).some(
			(control) => spacingControlKind(control) === kind
		);
	}

	// Each control is unlinked once per mount. The inspector remounts its controls
	// on every block or tab change, so tracking the DOM node keeps this independent
	// of timing and still respects a manual re-link by the user.
	const unlinkedControls = new WeakSet();

	function unlinkSpacingValues() {
		let touched = false;
		document.querySelectorAll('.spacing-sizes-control').forEach((control) => {
			if (unlinkedControls.has(control)) {
				return;
			}
			const kind = spacingControlKind(control);
			if (kind === 'padding' && !features.unlink_padding) {
				return;
			}
			if (kind === 'margin' && !features.unlink_margin) {
				return;
			}
			if (kind === '' && !(features.unlink_padding || features.unlink_margin)) {
				return;
			}

			const linkButton = control.querySelector(
				'.spacing-sizes-control__header button.components-button.has-icon'
			);
			if (!linkButton) {
				return;
			}
			unlinkedControls.add(control);
			if (isSpacingLinkButtonLinked(linkButton)) {
				nativeClick(linkButton);
				touched = true;
			}
		});
		return touched;
	}

	function isDesignTabActive() {
		// Blocks without settings controls (e.g. heading, paragraph) render the
		// inspector without Settings/Styles tabs — the design panels are then always visible.
		if (!document.querySelector('.block-editor-block-inspector [role="tab"]')) {
			return true;
		}

		const openStylesPanel = document.querySelector(
			'[role="tabpanel"][data-open="true"][id$="-styles-view"], [role="tabpanel"][data-open="true"][aria-labelledby*="styles"]'
		);
		if (openStylesPanel) {
			return true;
		}
		return Array.from(document.querySelectorAll('[role="tab"]')).some((tab) => {
			if (tab.getAttribute('aria-selected') !== 'true') {
				return false;
			}
			const label = normalizeLabel(
				`${tab.textContent ?? ''} ${tab.id ?? ''} ${tab.getAttribute('aria-controls') ?? ''}`
			);
			return label.includes('stile') || label.includes('design') || label.includes('styles');
		});
	}

	function needsDesignTabPanels() {
		return (
			features.expand_layout ||
			features.expand_padding ||
			features.expand_margin ||
			features.unlink_padding ||
			features.unlink_margin
		);
	}

	function designPanelsPresent() {
		return !!(
			document.querySelector('.dimensions-block-support-panel') ||
			document.querySelector('.layout-block-support-panel')
		);
	}

	function getPanelOptionsButton(panel) {
		if (!panel) {
			return null;
		}
		const labeled = Array.from(panel.querySelectorAll('button[aria-label]')).find((button) => {
			const label = normalizeLabel(button.getAttribute('aria-label'));
			return (
				label.includes('optionen') ||
				label.includes('options') ||
				label.includes('maße') ||
				label.includes('dimensions') ||
				label.includes('layout')
			);
		});
		if (labeled) {
			return labeled;
		}
		return panel.querySelector(
			'.components-tools-panel-header button[aria-expanded], .components-dropdown-menu button'
		);
	}

	function getOpenOptionsMenu() {
		return document.querySelector(
			'[role="menu"][aria-label*="Optionen"], [role="menu"][aria-label*="options"], [role="menu"][aria-label*="Maße"], [role="menu"][aria-label*="Dimensions"], [role="menu"][aria-label*="Layout"]'
		);
	}

	function clickUncheckedMenuItems(menu, aliases) {
		let clicked = 0;
		menu.querySelectorAll('[role="menuitemcheckbox"]').forEach((button) => {
			if (button.getAttribute('aria-checked') === 'true') {
				return;
			}
			const itemText =
				button.querySelector('.components-menu-item__item')?.textContent ??
				button.textContent ??
				'';
			if (!labelMatches(itemText, aliases)) {
				return;
			}
			nativeClick(button);
			clicked += 1;
		});
		return clicked;
	}

	async function openPanelMenuAndEnable(panel, aliases) {
		const menuButton = getPanelOptionsButton(panel);
		if (!menuButton) {
			return false;
		}

		if (menuButton.getAttribute('aria-expanded') !== 'true') {
			nativeClick(menuButton);
		}

		const menu = await waitFor(getOpenOptionsMenu, 1000);
		if (!menu) {
			return false;
		}

		const popover = menu.closest('.components-popover');
		hideOverlay(menu);
		hideOverlay(popover);
		clickUncheckedMenuItems(menu, aliases);
		await sleep(50);

		if (menuButton.getAttribute('aria-expanded') === 'true') {
			nativeClick(menuButton);
		}
		restoreOverlay(menu);
		restoreOverlay(popover);
		await sleep(50);
		return true;
	}

	function selectedBlockSupportsSpacing(key) {
		const block = select?.('core/block-editor')?.getSelectedBlock?.();
		if (!block?.name || !wp.blocks?.getBlockSupport) {
			return false;
		}
		const spacing = wp.blocks.getBlockSupport(block.name, 'spacing');
		if (spacing === true) {
			return true;
		}
		return hasSpacingSupport(spacing, key);
	}

	function selectedBlockIsGridLayout() {
		const block = select?.('core/block-editor')?.getSelectedBlock?.();
		return block?.attributes?.layout?.type === 'grid';
	}

	function neededDimensionAliases() {
		const aliases = [];
		if (features.expand_padding && selectedBlockSupportsSpacing('padding')) {
			aliases.push(...PADDING_LABELS);
		}
		if (features.expand_margin && selectedBlockSupportsSpacing('margin')) {
			aliases.push(...MARGIN_LABELS);
		}
		return aliases;
	}

	function dimensionsFullyVisible() {
		if (
			features.expand_padding &&
			selectedBlockSupportsSpacing('padding') &&
			!spacingControlVisible('padding')
		) {
			return false;
		}
		if (
			features.expand_margin &&
			selectedBlockSupportsSpacing('margin') &&
			!spacingControlVisible('margin')
		) {
			return false;
		}
		return true;
	}

	async function expandDimensionControls(panel) {
		if (!features.expand_padding && !features.expand_margin) {
			return true;
		}
		if (!panel) {
			return false;
		}
		if (dimensionsFullyVisible()) {
			return true;
		}

		const aliases = neededDimensionAliases();
		if (!aliases.length) {
			return true;
		}

		await openPanelMenuAndEnable(panel, aliases);
		return dimensionsFullyVisible();
	}

	function isGridLayoutPanel(panel) {
		if (!panel) {
			return false;
		}
		if (
			panel.querySelector('.block-editor-hooks__grid-layout-columns-and-rows-controls') ||
			panel.querySelector('.block-editor-hooks__grid-layout-minimum-width-control')
		) {
			return true;
		}
		return selectedBlockIsGridLayout();
	}

	function layoutWidthControlsVisible(panel) {
		if (!panel) {
			return false;
		}
		const labels = Array.from(
			panel.querySelectorAll(
				'.components-input-control__label, .components-base-control__label, .components-toggle-group-control label, legend'
			)
		).map((el) => normalizeLabel(el.textContent));
		return labels.some((label) => LAYOUT_MENU_ALIASES.some((alias) => label.includes(alias)));
	}

	function findInnerContentWidthToggle(panel) {
		return Array.from(panel.querySelectorAll('.components-toggle-control')).find((control) => {
			const label = normalizeLabel(control.textContent);
			return INNER_CONTENT_WIDTH_ALIASES.some((alias) => label.includes(alias));
		})?.querySelector('input[type="checkbox"]') ?? null;
	}

	async function ensureInnerContentWidth(panel) {
		const toggle = findInnerContentWidthToggle(panel);
		if (!toggle) {
			return true;
		}
		if (toggle.checked) {
			return true;
		}
		nativeClick(toggle);
		await sleep(150);
		return !!toggle.checked;
	}

	async function expandLayoutControls(panel) {
		if (!panel) {
			return true;
		}

		// Grid layout already exposes its own controls — do not open width menus.
		if (isGridLayoutPanel(panel)) {
			return true;
		}

		await ensureInnerContentWidth(panel);

		if (layoutWidthControlsVisible(panel)) {
			return true;
		}

		await openPanelMenuAndEnable(panel, LAYOUT_MENU_ALIASES);
		// One pass only — never loop on missing menu items for this layout type.
		return true;
	}

	function spacingFeaturesNeeded() {
		return (
			features.expand_padding ||
			features.expand_margin ||
			features.unlink_padding ||
			features.unlink_margin
		);
	}

	async function enhanceInspector() {
		if (!needsDesignTabPanels()) {
			return { spacing: true, layout: true, ready: true, waitingForDesignTab: false };
		}

		// Never steal focus by switching tabs. Wait until Design/Styles is already open.
		if (!isDesignTabActive() || !designPanelsPresent()) {
			return { spacing: false, layout: false, ready: false, waitingForDesignTab: true };
		}

		const snapshot = captureFocus();
		const dimensionsPanel = document.querySelector('.dimensions-block-support-panel');
		const layoutPanel = document.querySelector('.layout-block-support-panel');

		try {
			let spacingDone = !spacingFeaturesNeeded();
			if (!spacingDone) {
				if (!dimensionsPanel) {
					spacingDone = true;
				} else {
					const expandNeeded =
						(features.expand_padding && selectedBlockSupportsSpacing('padding')) ||
						(features.expand_margin && selectedBlockSupportsSpacing('margin'));
					const expanded = expandNeeded
						? await expandDimensionControls(dimensionsPanel)
						: true;
					if (features.unlink_padding || features.unlink_margin) {
						unlinkSpacingValues();
					}
					spacingDone = expandNeeded ? expanded && dimensionsFullyVisible() : true;
				}
			}

			let layoutDone = !features.expand_layout;
			if (!layoutDone) {
				layoutDone = true;
				if (layoutPanel) {
					await expandLayoutControls(layoutPanel);
				}
			}

			return {
				spacing: spacingDone,
				layout: layoutDone,
				ready: true,
				waitingForDesignTab: false,
			};
		} finally {
			restoreCanvasFocus(snapshot);
			requestAnimationFrame(() => restoreCanvasFocus(snapshot));
		}
	}

	let lastBlockId = null;
	let inflight = false;
	let spacingDoneForBlock = false;
	let layoutDoneForBlock = false;
	let retriesForCurrent = 0;

	function blockFullyEnhanced() {
		const spacingNeeded = spacingFeaturesNeeded();
		const layoutNeeded = features.expand_layout;
		return (!spacingNeeded || spacingDoneForBlock) && (!layoutNeeded || layoutDoneForBlock);
	}

	function queueEnhance() {
		if (!lastBlockId || blockFullyEnhanced() || inflight) {
			return;
		}
		inflight = true;
		window.setTimeout(() => {
			let waitingForDesignTab = false;
			const blockId = lastBlockId;
			enhanceInspector()
				.then((result) => {
					// Selection changed mid-run: the result belongs to the previous block.
					if (blockId !== lastBlockId) {
						return;
					}
					waitingForDesignTab = !!result.waitingForDesignTab;
					if (waitingForDesignTab) {
						return;
					}
					if (result.spacing) {
						spacingDoneForBlock = true;
					}
					if (result.layout) {
						layoutDoneForBlock = true;
					}
					if (!result.ready) {
						retriesForCurrent += 1;
					} else if (!result.spacing && spacingFeaturesNeeded()) {
						retriesForCurrent += 1;
					}
					if (retriesForCurrent >= 6) {
						layoutDoneForBlock = true;
						spacingDoneForBlock = true;
					}
				})
				.finally(() => {
					inflight = false;
					// While Design tab is closed, do not poll — MutationObserver waits for the user.
					if (!waitingForDesignTab && !blockFullyEnhanced()) {
						queueEnhance();
					}
				});
		}, 200);
	}

	if (subscribe && select) {
		subscribe(() => {
			const selectedBlock = select('core/block-editor')?.getSelectedBlock?.();
			const clientId = selectedBlock?.clientId ?? null;
			if (clientId === lastBlockId) {
				return;
			}
			lastBlockId = clientId;
			spacingDoneForBlock = !spacingFeaturesNeeded();
			layoutDoneForBlock = !features.expand_layout;
			retriesForCurrent = 0;
			if (clientId) {
				queueEnhance();
			}
		});
	}

	const needsDomWork =
		features.expand_layout ||
		features.expand_padding ||
		features.expand_margin ||
		features.unlink_padding ||
		features.unlink_margin;

	function observeInspector() {
		const observerRoot =
			document.querySelector('.interface-interface-skeleton__sidebar') ?? document.body;
		const observer = new MutationObserver(() => {
			if (features.unlink_padding || features.unlink_margin) {
				unlinkSpacingValues();
			}
			if (!lastBlockId || blockFullyEnhanced() || inflight) {
				return;
			}
			queueEnhance();
		});
		observer.observe(observerRoot, { childList: true, subtree: true });
	}

	if (needsDomWork) {
		// The script loads in the head, where document.body does not exist yet.
		if (document.body) {
			observeInspector();
		} else {
			document.addEventListener('DOMContentLoaded', observeInspector);
		}
	}
})(window.wp, window.nxtBlockEditorEnhancements);
