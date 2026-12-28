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
	 */
	function doReload(state) {
		var $wrap    = state.$wrap;
		var $loading = $wrap.find('.basepn-table-loading');
		var params   = {
			action:         'mailpn_ajax',
			mailpn_ajax_type: state.ajaxAction,
			mailpn_ajax_nonce: state.nonce,
			sort_column:    state.sortColumn,
			sort_direction: state.sortDirection,
			search:         state.searchTerm,
			page:           state.currentPage,
			per_page:       state.perPage
		};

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
	 * Internal: bind toolbar events.
	 */
	function bindToolbar(state) {
		var $wrap = state.$wrap;

		// Sort toggle.
		$wrap.on('click', '.basepn-table-toolbar__icon--sort', function () {
			var $btn    = $(this);
			var $drawer = $wrap.find('.basepn-table-drawer--sort');
			var isOpen  = $drawer.hasClass('basepn-table-drawer--open');

			$wrap.find('.basepn-table-drawer--open').removeClass('basepn-table-drawer--open');
			$wrap.find('.basepn-table-toolbar__icon--active').removeClass('basepn-table-toolbar__icon--active');

			if (!isOpen) {
				$drawer.addClass('basepn-table-drawer--open');
				$btn.addClass('basepn-table-toolbar__icon--active');
			}
		});

		// Sort field change.
		$wrap.on('change', '.basepn-table-drawer__sort-field', function () {
			state.sortColumn = $(this).val();
			state.currentPage = 1;
			updateSortIndicators(state);
			doReload(state);
		});

		// Sort direction change.
		$wrap.on('change', '.basepn-table-drawer__sort-dir', function () {
			state.sortDirection = $(this).val();
			state.currentPage = 1;
			updateSortIndicators(state);
			doReload(state);
		});

		// Filter toggle.
		$wrap.on('click', '.basepn-table-toolbar__icon--filter', function () {
			var $btn    = $(this);
			var $drawer = $wrap.find('.basepn-table-drawer--filter');
			var isOpen  = $drawer.hasClass('basepn-table-drawer--open');

			$wrap.find('.basepn-table-drawer--open').removeClass('basepn-table-drawer--open');
			$wrap.find('.basepn-table-toolbar__icon--active').removeClass('basepn-table-toolbar__icon--active');

			if (!isOpen) {
				$drawer.addClass('basepn-table-drawer--open');
				$btn.addClass('basepn-table-toolbar__icon--active');
			}
		});

		// Filter select change.
		$wrap.on('change', '.basepn-table-drawer__filter-select', function () {
			var key = $(this).data('filter-key');
			state.filters[key] = $(this).val();
			state.currentPage = 1;

			// Highlight filter icon if any filter active.
			var hasActive = false;
			var fk = Object.keys(state.filters);
			for (var i = 0; i < fk.length; i++) {
				if (state.filters[fk[i]] && state.filters[fk[i]] !== '') {
					hasActive = true;
					break;
				}
			}
			$wrap.find('.basepn-table-toolbar__icon--filter').toggleClass('basepn-table-toolbar__icon--has-value', hasActive);

			doReload(state);
		});

		// Search toggle.
		$wrap.on('click', '.basepn-table-toolbar__icon--search', function () {
			var $btn   = $(this);
			var $input = $wrap.find('.basepn-table-toolbar__search');
			var isOpen = $input.is(':visible');

			$wrap.find('.basepn-table-drawer--open').removeClass('basepn-table-drawer--open');
			$wrap.find('.basepn-table-toolbar__icon--active').not($btn).removeClass('basepn-table-toolbar__icon--active');

			if (isOpen) {
				$input.hide();
				$btn.removeClass('basepn-table-toolbar__icon--active');
			} else {
				$input.show().focus();
				$btn.addClass('basepn-table-toolbar__icon--active');
			}
		});

		// Search input (debounced 300ms).
		var searchTimer = null;
		$wrap.on('input', '.basepn-table-toolbar__search', function () {
			var val = $(this).val();
			clearTimeout(searchTimer);
			searchTimer = setTimeout(function () {
				state.searchTerm = val;
				state.currentPage = 1;
				doReload(state);
			}, 300);
		});

		// Sortable <th> click.
		$wrap.on('click', '.basepn-table__th--sortable', function () {
			var col = $(this).data('column');
			if (state.sortColumn === col) {
				state.sortDirection = state.sortDirection === 'asc' ? 'desc' : 'asc';
			} else {
				state.sortColumn = col;
				state.sortDirection = 'asc';
			}
			state.currentPage = 1;

			// Sync drawer selects.
			$wrap.find('.basepn-table-drawer__sort-field').val(state.sortColumn);
			$wrap.find('.basepn-table-drawer__sort-dir').val(state.sortDirection);

			updateSortIndicators(state);
			doReload(state);
		});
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
		 *   ajaxAction: string,     // e.g. 'mailpn_dl_fetch_table'
		 *   ajaxUrl: string,        // admin-ajax.php URL
		 *   nonce: string,          // Security nonce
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
			state.$wrap.find('.basepn-table-drawer__sort-dir').val(state.sortDirection);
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
			state.$wrap.find('.basepn-table-toolbar__search').val(term);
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
