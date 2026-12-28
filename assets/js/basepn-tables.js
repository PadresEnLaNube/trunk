/**
 * BASEPN_Tables — Reusable AJAX table component.
 *
 * Provides client-side orchestration for server-side sorting, filtering,
 * searching, and pagination. Each table instance is initialized via
 * BASEPN_Tables.init() and stores its state on the wrapper element.
 *
 * @since 1.0.0
 */
(function ($) {
	'use strict';

	var instances = {};

	// Focusable elements inside a drawer, for the modal focus
	// management (initial focus and Tab trap).
	var drawerFocusable = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

	/**
	 * Internal: get or create instance state for a table.
	 */
	function getState(tableId) {
		return instances[tableId] || null;
	}

	/**
	 * Internal: save state back to data attributes for external inspection.
	 */
	function syncDataAttrs(state) {
		var $wrap = state.$wrap;
		$wrap.attr('data-sort-column', state.sortColumn);
		$wrap.attr('data-sort-direction', state.sortDirection);
		$wrap.attr('data-current-page', state.currentPage);
		$wrap.attr('data-total-pages', state.totalPages);
		$wrap.attr('data-total-items', state.totalItems);
	}

	/**
	 * Internal: perform AJAX reload.
	 *
	 * The request shape is config-driven (see init()): the consumer names
	 * the action and, when its endpoint needs them, the type and nonce
	 * parameter names. Nothing plugin-specific is hardcoded here.
	 */
	function doReload(state) {
		var $wrap    = state.$wrap;
		var $loading = $wrap.find('.basepn-table-loading');
		var params   = {
			action:         state.ajaxAction,
			sort_column:    state.sortColumn,
			sort_direction: state.sortDirection,
			search:         state.searchTerm,
			page:           state.currentPage,
			per_page:       state.perPage
		};

		if (state.typeParam && state.ajaxType) {
			params[state.typeParam] = state.ajaxType;
		}
		if (state.nonceParam && state.nonce) {
			params[state.nonceParam] = state.nonce;
		}
		if (state.extraParams) {
			$.extend(params, state.extraParams);
		}

		// Merge active filters.
		var filterKeys = Object.keys(state.filters);
		for (var i = 0; i < filterKeys.length; i++) {
			var fk = filterKeys[i];
			if (state.filters[fk]) {
				params['filter_' + fk] = state.filters[fk];
			}
		}

		// Allow consuming plugins to inject extra params.
		if (typeof state.onBeforeRequest === 'function') {
			params = state.onBeforeRequest(params) || params;
		}

		// Abort any pending request.
		if (state._xhr) {
			state._xhr.abort();
		}

		$loading.show();

		state._xhr = $.post(state.ajaxUrl, params, function (raw) {
			var resp;
			try {
				resp = typeof raw === 'string' ? JSON.parse(raw) : raw;
			} catch (e) {
				resp = { error_key: 'parse_error' };
			}

			if (resp.error_key) {
				$loading.hide();
				return;
			}

			// Replace tbody.
			if (resp.html !== undefined) {
				$wrap.find('.basepn-table tbody').html(resp.html);
			}

			// Replace pagination.
			if (resp.pagination_html !== undefined) {
				$wrap.find('.basepn-table-pagination-wrap').html(resp.pagination_html);
				bindPagination(state);
			}

			// Update state.
			if (resp.total_items !== undefined) {
				state.totalItems = parseInt(resp.total_items, 10);
			}
			if (resp.total_pages !== undefined) {
				state.totalPages = parseInt(resp.total_pages, 10);
			}
			if (resp.current_page !== undefined) {
				state.currentPage = parseInt(resp.current_page, 10);
			}

			syncDataAttrs(state);

			// Callback.
			if (typeof state.onAfterLoad === 'function') {
				state.onAfterLoad(resp);
			}

			$loading.hide();
		}).fail(function () {
			$loading.hide();
		});
	}

	/**
	 * Internal: open one of the side drawers (CRM pattern: one overlay,
	 * one drawer per function, body scroll locked while open).
	 */
	function openDrawer(state, which, trigger) {
		var $wrap   = state.$wrap;
		var $drawer = $wrap.find('.basepn-table-drawer--' + which);
		if (!$drawer.length) {
			return;
		}
		var wasOpen = $drawer.hasClass('basepn-table-drawer--open');
		var anyOpen = $wrap.find('.basepn-table-drawer--open').length > 0;

		// Accessibility (modal drawers, WCAG 2.4.3 / 4.1.2): remember
		// the element that opened the drawer so focus can return to
		// it on close. Switching between drawers keeps the original
		// trigger, because focus sits inside the previous drawer then.
		if (!anyOpen) {
			state.drawerTrigger = trigger || document.activeElement;
		}

		closeDrawers(state, false);

		if (wasOpen) {
			restoreDrawerFocus(state);
			return; // Toggle: clicking the same icon again closes its drawer.
		}

		$drawer.addClass('basepn-table-drawer--open');
		$wrap.find('.basepn-table-drawer-overlay').addClass('basepn-table-drawer-overlay--open');
		$wrap.find('.basepn-table-toolbar__icon--' + which).addClass('basepn-table-toolbar__icon--active');
		$('body').addClass('basepn-table-drawer-active');

		// Move focus inside the freshly opened drawer: its first
		// focusable control (the search field in the search drawer),
		// falling back to the drawer's close button.
		setTimeout(function () {
			var $target = $drawer.find('.basepn-table-drawer__body').find(drawerFocusable).filter(':visible').first();
			if (!$target.length) {
				$target = $drawer.find('.basepn-table-drawer__close');
			}
			if ($target.length) {
				$target.focus();
			}
		}, 80);
	}

	/**
	 * Internal: return focus to the element that opened the drawer.
	 */
	function restoreDrawerFocus(state) {
		var trigger = state.drawerTrigger;
		state.drawerTrigger = null;
		if (trigger && document.contains(trigger)) {
			$(trigger).focus();
		}
	}

	/**
	 * Internal: close any open drawer of this table.
	 */
	function closeDrawers(state, restoreFocus) {
		var $wrap   = state.$wrap;
		var hadOpen = $wrap.find('.basepn-table-drawer--open').length > 0;
		$wrap.find('.basepn-table-drawer--open').removeClass('basepn-table-drawer--open');
		$wrap.find('.basepn-table-drawer-overlay--open').removeClass('basepn-table-drawer-overlay--open');
		$wrap.find('.basepn-table-toolbar__icon--active').removeClass('basepn-table-toolbar__icon--active');
		$('body').removeClass('basepn-table-drawer-active');
		if (hadOpen && restoreFocus !== false) {
			restoreDrawerFocus(state);
		}
	}

	/**
	 * Internal: reflect the current sort direction on the drawer toggle.
	 */
	function syncSortDirToggle(state) {
		var $btn = state.$wrap.find('.basepn-table-drawer__sort-dir-toggle');
		if (!$btn.length) {
			return;
		}
		var desc = state.sortDirection === 'desc';
		$btn.attr('data-dir', state.sortDirection);
		$btn.attr('title', desc ? $btn.attr('data-label-desc') : $btn.attr('data-label-asc'));
		$btn.find('.material-icons-outlined').text(desc ? 'arrow_downward' : 'arrow_upward');
		$btn.find('.basepn-table-drawer__sort-dir-label').text(desc ? $btn.attr('data-label-desc') : $btn.attr('data-label-asc'));
	}

	/**
	 * Internal: bind toolbar and drawer events.
	 */
	function bindToolbar(state) {
		var $wrap = state.$wrap;

		// Icon toggles: each opens its own side drawer.
		$wrap.on('click', '.basepn-table-toolbar__icon--sort', function () {
			openDrawer(state, 'sort', this);
		});
		$wrap.on('click', '.basepn-table-toolbar__icon--filter', function () {
			openDrawer(state, 'filter', this);
		});
		$wrap.on('click', '.basepn-table-toolbar__icon--search', function () {
			openDrawer(state, 'search', this);
		});

		// Close: drawer X, overlay click, or Escape.
		$wrap.on('click', '.basepn-table-drawer__close, .basepn-table-drawer-overlay', function () {
			closeDrawers(state);
		});
		$(document).on('keyup.basepnTableDrawer', function (e) {
			if (e.key === 'Escape' && $wrap.find('.basepn-table-drawer--open').length) {
				closeDrawers(state);
			}
		});

		// Focus trap: while a drawer is open it is modal
		// (aria-modal="true"), so Tab and Shift+Tab cycle inside it.
		$(document).on('keydown.basepnTableDrawerTrap', function (e) {
			if (e.key !== 'Tab') {
				return;
			}
			var $open = $wrap.find('.basepn-table-drawer--open');
			if (!$open.length) {
				return;
			}
			var $focusable = $open.find(drawerFocusable).filter(':visible');
			if (!$focusable.length) {
				e.preventDefault();
				return;
			}
			var first = $focusable.get(0);
			var last  = $focusable.get($focusable.length - 1);
			if (e.shiftKey && document.activeElement === first) {
				e.preventDefault();
				last.focus();
			} else if (!e.shiftKey && document.activeElement === last) {
				e.preventDefault();
				first.focus();
			} else if (!$open.get(0).contains(document.activeElement)) {
				e.preventDefault();
				first.focus();
			}
		});

		// Sort field change.
		$wrap.on('change', '.basepn-table-drawer__sort-field', function () {
			state.sortColumn = $(this).val();
			state.currentPage = 1;
			updateSortIndicators(state);
			doReload(state);
		});

		// Sort direction toggle (CRM pattern: one button flips direction).
		$wrap.on('click', '.basepn-table-drawer__sort-dir-toggle', function () {
			state.sortDirection = state.sortDirection === 'asc' ? 'desc' : 'asc';
			state.currentPage = 1;
			syncSortDirToggle(state);
			updateSortIndicators(state);
			doReload(state);
		});

		// Filter select change.
		$wrap.on('change', '.basepn-table-drawer__filter-select', function () {
			var key = $(this).data('filter-key');
			state.filters[key] = $(this).val();
			state.currentPage = 1;
			refreshFilterIcon(state);
			doReload(state);
		});

		// Clear all (filter drawer header): reset filters and search.
		$wrap.on('click', '.basepn-table-drawer__clear', function () {
			state.filters = {};
			$wrap.find('.basepn-table-drawer__filter-select').prop('selectedIndex', 0);
			state.searchTerm = '';
			$wrap.find('.basepn-table-drawer__search').val('');
			$wrap.find('.basepn-table-toolbar__icon--search').removeClass('basepn-table-toolbar__icon--has-value');
			refreshFilterIcon(state);
			state.currentPage = 1;
			doReload(state);
		});

		// Search input in its drawer (debounced 300ms).
		var searchTimer = null;
		$wrap.on('input', '.basepn-table-drawer__search', function () {
			var val = $(this).val();
			clearTimeout(searchTimer);
			searchTimer = setTimeout(function () {
				state.searchTerm = val;
				state.currentPage = 1;
				$wrap.find('.basepn-table-toolbar__icon--search').toggleClass('basepn-table-toolbar__icon--has-value', !!val);
				doReload(state);
			}, 300);
		});

		// Sortable <th> click: sorting also lives on the column titles.
		$wrap.on('click', '.basepn-table__th--sortable', function () {
			var col = $(this).data('column');
			if (state.sortColumn === col) {
				state.sortDirection = state.sortDirection === 'asc' ? 'desc' : 'asc';
			} else {
				state.sortColumn = col;
				state.sortDirection = 'asc';
			}
			state.currentPage = 1;

			// Sync drawer controls.
			$wrap.find('.basepn-table-drawer__sort-field').val(state.sortColumn);
			syncSortDirToggle(state);

			updateSortIndicators(state);
			doReload(state);
		});
	}

	/**
	 * Internal: highlight the filter icon while any filter is active.
	 */
	function refreshFilterIcon(state) {
		var hasActive = false;
		var fk = Object.keys(state.filters);
		for (var i = 0; i < fk.length; i++) {
			if (state.filters[fk[i]] && state.filters[fk[i]] !== '') {
				hasActive = true;
				break;
			}
		}
		state.$wrap.find('.basepn-table-toolbar__icon--filter').toggleClass('basepn-table-toolbar__icon--has-value', hasActive);
	}

	/**
	 * Internal: update sort indicators in thead.
	 */
	function updateSortIndicators(state) {
		var $wrap = state.$wrap;

		$wrap.find('.basepn-table__th--sortable').each(function () {
			var $th  = $(this);
			var col  = $th.data('column');
			var $ind = $th.find('.basepn-table__sort-indicator');

			if (col === state.sortColumn) {
				$th.addClass('basepn-table__th--sorted');
				$ind.text(state.sortDirection === 'asc' ? 'arrow_upward' : 'arrow_downward');
			} else {
				$th.removeClass('basepn-table__th--sorted');
				$ind.text('unfold_more');
			}
		});
	}

	/**
	 * Internal: bind pagination clicks.
	 */
	function bindPagination(state) {
		var $wrap = state.$wrap;
		$wrap.find('.basepn-table-pagination__btn').off('click.basepnTable').on('click.basepnTable', function () {
			var page = parseInt($(this).data('page'), 10);
			if (!page || page < 1 || page > state.totalPages || page === state.currentPage) {
				return;
			}
			state.currentPage = page;
			doReload(state);
		});
	}

	/**
	 * Public API.
	 */
	window.BASEPN_Tables = {

		/**
		 * Initialize a table instance.
		 *
		 * @param {string} tableId  DOM id of the .basepn-table-wrap element.
		 * @param {object} config   {
		 *   ajaxAction: string,     // WordPress AJAX action name
		 *   ajaxType: string,       // Optional subtype value for the endpoint
		 *   typeParam: string,      // Param name ajaxType is sent under
		 *                           // (e.g. 'mailpn_ajax_type')
		 *   nonce: string,          // Security nonce value
		 *   nonceParam: string,     // Param name the nonce is sent under
		 *                           // (e.g. 'mailpn_ajax_nonce')
		 *   extraParams: object,    // Extra params merged into every request
		 *   ajaxUrl: string,        // admin-ajax.php URL
		 *   perPage: int,           // Items per page (default 20)
		 *   onBeforeRequest: fn,    // Optional: modify params before request
		 *   onAfterLoad: fn         // Optional: callback after successful load
		 * }
		 */
		init: function (tableId, config) {
			var $wrap = $('#' + tableId);
			if (!$wrap.length) {
				return;
			}

			config = config || {};

			var state = {
				tableId:       tableId,
				$wrap:         $wrap,
				ajaxAction:    config.ajaxAction || '',
				ajaxType:      config.ajaxType || '',
				typeParam:     config.typeParam || '',
				nonceParam:    config.nonceParam || '',
				extraParams:   config.extraParams || null,
				ajaxUrl:       config.ajaxUrl || (typeof ajaxurl !== 'undefined' ? ajaxurl : ''),
				nonce:         config.nonce || '',
				sortColumn:    $wrap.data('sort-column') || '',
				sortDirection: $wrap.data('sort-direction') || 'asc',
				searchTerm:    '',
				filters:       {},
				currentPage:   parseInt($wrap.data('current-page'), 10) || 1,
				totalPages:    parseInt($wrap.data('total-pages'), 10) || 1,
				totalItems:    parseInt($wrap.data('total-items'), 10) || 0,
				perPage:       config.perPage || parseInt($wrap.data('per-page'), 10) || 20,
				onBeforeRequest: config.onBeforeRequest || null,
				onAfterLoad:   config.onAfterLoad || null,
				_xhr:          null
			};

			instances[tableId] = state;

			bindToolbar(state);
			bindPagination(state);

			return state;
		},

		/**
		 * Trigger AJAX reload with current state.
		 */
		reload: function (tableId, resetPage) {
			var state = getState(tableId);
			if (!state) return;
			if (resetPage) {
				state.currentPage = 1;
			}
			doReload(state);
		},

		/**
		 * Set sort and reload.
		 */
		sort: function (tableId, column, direction) {
			var state = getState(tableId);
			if (!state) return;
			state.sortColumn = column;
			state.sortDirection = direction || 'asc';
			state.currentPage = 1;
			state.$wrap.find('.basepn-table-drawer__sort-field').val(column);
			syncSortDirToggle(state);
			updateSortIndicators(state);
			doReload(state);
		},

		/**
		 * Set search term and reload.
		 */
		search: function (tableId, term) {
			var state = getState(tableId);
			if (!state) return;
			state.searchTerm = term;
			state.currentPage = 1;
			state.$wrap.find('.basepn-table-drawer__search').val(term);
			state.$wrap.find('.basepn-table-toolbar__icon--search').toggleClass('basepn-table-toolbar__icon--has-value', !!term);
			doReload(state);
		},

		/**
		 * Set filter values and reload.
		 */
		filter: function (tableId, filters) {
			var state = getState(tableId);
			if (!state) return;
			var keys = Object.keys(filters);
			for (var i = 0; i < keys.length; i++) {
				state.filters[keys[i]] = filters[keys[i]];
				state.$wrap.find('.basepn-table-drawer__filter-select[data-filter-key="' + keys[i] + '"]').val(filters[keys[i]]);
			}
			state.currentPage = 1;
			refreshFilterIcon(state);
			doReload(state);
		},

		/**
		 * Go to a specific page and reload.
		 */
		paginate: function (tableId, page) {
			var state = getState(tableId);
			if (!state) return;
			state.currentPage = page;
			doReload(state);
		},

		/**
		 * Get current state for a table (read-only copy).
		 */
		getState: function (tableId) {
			var state = getState(tableId);
			if (!state) return null;
			return {
				sortColumn:    state.sortColumn,
				sortDirection: state.sortDirection,
				searchTerm:    state.searchTerm,
				filters:       $.extend({}, state.filters),
				currentPage:   state.currentPage,
				totalPages:    state.totalPages,
				totalItems:    state.totalItems,
				perPage:       state.perPage
			};
		}
	};

})(jQuery);
