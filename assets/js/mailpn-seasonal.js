/**
 * PN Seasonal Decorations - snow-cap placement.
 *
 * Shared suite script (defined once in BasePN and copied into
 * every suite plugin unchanged, like the page-wide layer
 * markup): the Christmas snow strips on the suite's buttons,
 * floating tabs, section headers and popups (and the buttons
 * popups host) are pure CSS, but CSS
 * alone would lay the same silhouette on every element, which
 * reads as a sticker. This script deals each decorated
 * element its own snow at load: about a third of them stay
 * bare (pn-seasonal-cap-none), and the rest get one of the
 * six silhouettes the stylesheet draws (pn-seasonal-cap-v2
 * to pn-seasonal-cap-v6; the first silhouette is the
 * default) plus a random mirror (pn-seasonal-cap-flip), so
 * two neighbouring buttons never wear the same snow.
 * Elements added later (popups, lazily loaded settings
 * sections) are dealt as they appear. Without the script
 * every element wears the first silhouette. Purely
 * decorative: it only adds classes to elements the seasonal
 * stylesheet already decorates.
 *
 * Buttons get two extra touches of the same deal. About a
 * third of the snowed buttons also grow a tongue: a little
 * rounded drip of snow hanging a few pixels below the strip
 * at a random spot, drawn by the stylesheet as a second
 * background layer of the same snow and sized and placed
 * through the --pn-seasonal-tongue-* custom properties set
 * here (without them the layer is zero-sized and nothing
 * shows). And only elements that present as real buttons -
 * button chrome: a filled background, a border or a shadow -
 * are snowed at all. A button or link that carries only an
 * icon and no text - a mark-as-read action, say - stays
 * bare: a strip of snow wider than the icon itself reads as
 * a smudge on it. A text-only link wears no strip either -
 * a "See more" toggle styled as plain text, say - because
 * snow laid over bare text reads as a stain on the words.
 * Both are dealt pn-seasonal-cap-none like the bare third.
 */
(function () {
	'use strict';

	var body = document.body;
	if (!body || body.className.indexOf('seasonal-christmas') === -1) {
		return;
	}

	var PREFIXES = [
		'basepn',
		'mailpn',
		'userspn',
		'pn-customers-manager',
		'pn-tasks-manager',
		'pn-cookies-manager',
		'pn-learning-manager',
		'pn-analytics',
		'pn-plugins-manager',
		'pn-suite-pro'
	];

	var selectors = [];
	var buttonSelectors = [];
	PREFIXES.forEach(function (prefix) {
		selectors.push('.' + prefix + '-btn');
		selectors.push('.' + prefix + '-panel-section-header', '.' + prefix + '-section-header');
		selectors.push('.' + prefix + '-popup');
		selectors.push(
			'.' + prefix + '-popup button:not([class*="-popup-close"]):not([class*="-panel-close"])',
			'.' + prefix + '-popup .button:not(input):not([class*="-popup-close"]):not([class*="-panel-close"])',
			'.' + prefix + '-popup .btn:not(input):not([class*="-popup-close"]):not([class*="-panel-close"])'
		);
		buttonSelectors.push('.' + prefix + '-btn');
		buttonSelectors.push(
			'.' + prefix + '-popup button:not([class*="-popup-close"]):not([class*="-panel-close"])',
			'.' + prefix + '-popup .button:not(input):not([class*="-popup-close"]):not([class*="-panel-close"])',
			'.' + prefix + '-popup .btn:not(input):not([class*="-popup-close"]):not([class*="-panel-close"])'
		);
	});

	var tabSelectors = [
		'.pn-learning-manager-lesson-popup-list-icon-wrapper',
		'.pn-learning-manager-achievements-tab',
		'.pn-learning-manager-discussion-tab',
		'.pn-learning-manager-sidebar-toggle'
	];
	selectors = selectors.concat(tabSelectors);

	// The cookie settings panel is a popup in all but name:
	// it shares the popup top-edge rule in its plugin's sheet,
	// so it and the buttons it hosts are dealt here too (the
	// selectors simply match nothing where the panel is not
	// printed).
	var panelSelectors = [
		'.pn-cookies-manager-settings-panel',
		'.pn-cookies-manager-settings-panel button:not([class*="-panel-close"])',
		'.pn-cookies-manager-settings-panel .pn-cookies-manager-banner-btn'
	];
	selectors = selectors.concat(panelSelectors);
	buttonSelectors.push(
		'.pn-cookies-manager-settings-panel button:not([class*="-panel-close"])',
		'.pn-cookies-manager-settings-panel .button:not(input):not([class*="-panel-close"])',
		'.pn-cookies-manager-settings-panel .btn:not(input):not([class*="-panel-close"])'
	);

	// Whole-platform scope: the theme's own buttons wear the
	// strip too (see the pn-seasonal-global block of the
	// seasonal stylesheet).
	if (body.className.indexOf('pn-seasonal-global-christmas') !== -1) {
		selectors.push('button', '.button', '.btn', '.wp-block-button__link', '.elementor-button', '.ast-button');
		buttonSelectors.push('button', '.button', '.btn', '.wp-block-button__link', '.elementor-button', '.ast-button');
	}

	var SELECTOR = selectors.join(',');
	var BUTTON_SELECTOR = buttonSelectors.join(',');
	var TAB_SELECTOR = tabSelectors.join(',');

	var CAP_SILHOUETTES = 6;
	// Roughly one element in three stays bare.
	var CAP_BARE_CHANCE = 0.3;
	// Of the buttons that do get snow, roughly one in three
	// also grows a tongue of snow below the strip.
	var TONGUE_CHANCE = 1 / 3;
	var TONGUE_WIDTHS = [11, 14, 17, 20];

	// What an icon is made of, for the icon-only test below:
	// icon-font carriers (their ligature text is the icon's
	// name, not a label), inline SVG and images, anything
	// hidden from the accessibility tree, and visually hidden
	// label spans do not count as the button's text.
	var ICON_PARTS = 'i, svg, img, [aria-hidden="true"], .material-icons, .material-icons-outlined, .material-symbols-outlined, .dashicons, [class*="dashicons-"], [class*="fa-"], .screen-reader-text, .sr-only, .visually-hidden';

	function hasRealText(node) {
		for (var i = 0; i < node.childNodes.length; i++) {
			var child = node.childNodes[i];
			if (child.nodeType === 3) {
				if (child.nodeValue.replace(/\s+/g, '') !== '') {
					return true;
				}
			} else if (child.nodeType === 1) {
				if (child.matches && child.matches(ICON_PARTS)) {
					continue;
				}
				if (hasRealText(child)) {
					return true;
				}
			}
		}
		return false;
	}

	// Whether the element presents as a real button: a filled
	// background, a visible border or a shadow. Text-only
	// links (a <button> or <a> styled as plain text, with
	// background: none and border: none) have none of these
	// and stay bare. If the computed style cannot be read,
	// the element is treated as a button, as before.
	function hasButtonChrome(el) {
		var cs;
		try {
			cs = window.getComputedStyle(el);
		} catch (e) {
			return true;
		}
		if (!cs) {
			return true;
		}
		var bg = cs.backgroundColor;
		if (bg && bg !== 'transparent' && bg !== 'rgba(0, 0, 0, 0)') {
			return true;
		}
		var sides = ['Top', 'Right', 'Bottom', 'Left'];
		for (var i = 0; i < 4; i++) {
			var w = parseFloat(cs['border' + sides[i] + 'Width']) || 0;
			var st = cs['border' + sides[i] + 'Style'];
			if (w > 0 && st && st !== 'none' && st !== 'hidden') {
				return true;
			}
		}
		if (cs.boxShadow && cs.boxShadow !== 'none') {
			return true;
		}
		return false;
	}

	function decorate(el) {
		if (el.hasAttribute('data-pn-seasonal-cap')) {
			return;
		}
		el.setAttribute('data-pn-seasonal-cap', '1');
		// The floating tabs wear their snow as before; every
		// other decorated button goes through the button deal.
		var isButton = el.matches(BUTTON_SELECTOR) && !el.matches(TAB_SELECTOR);
		// An icon-only button or link stays bare (see the
		// header note): it is dealt the bare class, which also
		// strips the silhouette the stylesheet would otherwise
		// paint on it without this script.
		if (isButton && !hasRealText(el)) {
			el.classList.add('pn-seasonal-cap-none');
			return;
		}
		// A text-only link stays bare too: it has text but no
		// button chrome, and snow over bare text reads as a
		// stain on the words.
		if (isButton && !hasButtonChrome(el)) {
			el.classList.add('pn-seasonal-cap-none');
			return;
		}
		if (Math.random() < CAP_BARE_CHANCE) {
			el.classList.add('pn-seasonal-cap-none');
			return;
		}
		var silhouette = 1 + Math.floor(Math.random() * CAP_SILHOUETTES);
		if (silhouette > 1) {
			el.classList.add('pn-seasonal-cap-v' + silhouette);
		}
		if (Math.random() < 0.5) {
			el.classList.add('pn-seasonal-cap-flip');
		}
		if (isButton && Math.random() < TONGUE_CHANCE) {
			// The tongue hangs between 14% and 79% of the
			// button's width (never at the very ends), is
			// 11 to 20 px wide and reaches 3 to 6 px below
			// the strip: its layer is 8 to 11 px tall and
			// tucks its top 5 px behind the strip.
			el.style.setProperty('--pn-seasonal-tongue-x', (14 + Math.floor(Math.random() * 66)) + '%');
			el.style.setProperty('--pn-seasonal-tongue-w', TONGUE_WIDTHS[Math.floor(Math.random() * TONGUE_WIDTHS.length)] + 'px');
			el.style.setProperty('--pn-seasonal-tongue-h', (8 + Math.floor(Math.random() * 4)) + 'px');
		}
	}

	function decorateAll(root) {
		if (!root || root.nodeType !== 1) {
			return;
		}
		if (root.matches && root.matches(SELECTOR)) {
			decorate(root);
		}
		if (root.querySelectorAll) {
			var found = root.querySelectorAll(SELECTOR);
			for (var i = 0; i < found.length; i++) {
				decorate(found[i]);
			}
		}
	}

	decorateAll(body);

	if (typeof MutationObserver !== 'undefined') {
		var pending = [];
		var scheduled = false;
		var observer = new MutationObserver(function (mutations) {
			for (var i = 0; i < mutations.length; i++) {
				var added = mutations[i].addedNodes;
				for (var j = 0; j < added.length; j++) {
					if (added[j].nodeType === 1) {
						pending.push(added[j]);
					}
				}
			}
			if (pending.length && !scheduled) {
				scheduled = true;
				window.setTimeout(function () {
					var batch = pending;
					pending = [];
					scheduled = false;
					for (var k = 0; k < batch.length; k++) {
						decorateAll(batch[k]);
					}
				}, 60);
			}
		});
		observer.observe(body, { childList: true, subtree: true });
	}
})();
