/**
 * MAILPN Visual Flow Editor
 *
 * Canvas-based drag-and-drop flow editor for campaign sending configuration.
 * Pattern adapted from pn-customers-manager funnel builder.
 *
 * @since 1.0.122
 */
(function($) {
	'use strict';

	// ── Constants ──

	var GRID_SIZE    = 24;
	var MIN_ZOOM     = 0.2;
	var MAX_ZOOM     = 3;
	var ZOOM_STEP    = 0.1;
	var MAX_UNDO     = 50;

	// ── State ──

	var state = {
		postId:        0,
		nodes:         [],
		connections:   [],
		nextId:        1,
		selectedNode:  null,
		dirty:         false
	};

	var viewport = {
		zoom: 1,
		panX: 0,
		panY: 0
	};

	var undoStack = [];
	var redoStack = [];

	// Multi-select.
	var multiSelectedNodes = {};
	var multiSelectCount   = 0;

	// Drag state.
	var dragging = {
		active:    false,
		nodeId:    null,
		startX:    0,
		startY:    0,
		offsetX:   0,
		offsetY:   0,
		startPositions: {}
	};

	// Connection drawing state.
	var connecting = {
		active:   false,
		fromNode: null,
		fromPort: null,
		tempLine: null
	};

	// Pan state.
	var panning = {
		active:  false,
		startX:  0,
		startY:  0,
		startPanX: 0,
		startPanY: 0
	};

	// Marquee state.
	var marquee = {
		active: false,
		startX: 0,
		startY: 0
	};

	// DOM references.
	var $editor, $canvasArea, $zoomLayer, $canvas, $svg, $marquee;
	var $propsPanel, $propsEmpty, $dirtyIndicator;

	// ── Initialization ──

	function init() {
		$editor         = $('#mailpn-vf-editor');
		$canvasArea     = $('#mailpn-vf-canvas-area');
		$zoomLayer      = $('#mailpn-vf-zoom-layer');
		$canvas         = $('#mailpn-vf-canvas');
		$svg            = $('#mailpn-vf-canvas-svg');
		$marquee        = $('#mailpn-vf-marquee');
		$propsPanel     = $('#mailpn-vf-props-panel');
		$propsEmpty     = $editor.find('.mailpn-vf-props-empty');
		$dirtyIndicator = $('#mailpn-vf-dirty-indicator');

		state.postId = parseInt($editor.data('post-id'), 10) || 0;

		loadFlowData();
		bindEvents();
		updateZoomDisplay();
	}

	// ── Load/Save ──

	function loadFlowData() {
		var raw = $('#mailpn-vf-data').val();
		if (!raw) return;

		try {
			var data = JSON.parse(raw);
			if (data.nodes) state.nodes = data.nodes;
			if (data.connections) state.connections = data.connections;
			if (data.nextId) state.nextId = data.nextId;
			if (data.viewport) {
				viewport.zoom = data.viewport.zoom || 1;
				viewport.panX = data.viewport.panX || 0;
				viewport.panY = data.viewport.panY || 0;
			}
		} catch (e) {
			return;
		}

		renderAllNodes();
		renderAllConnections();
		applyViewport();
	}

	function serializeState() {
		return JSON.stringify({
			nodes:       state.nodes,
			connections: state.connections,
			nextId:      state.nextId,
			viewport:    viewport
		});
	}

	function saveFlowData() {
		$('#mailpn-vf-data').val(serializeState());
	}

	function markDirty() {
		state.dirty = true;
		$dirtyIndicator.show();
		saveFlowData();
	}

	function markClean() {
		state.dirty = false;
		$dirtyIndicator.hide();
	}

	// ── AJAX Save/Load ──

	function ajaxSave(callback) {
		$.post(mailpnVF.ajaxUrl, {
			action:            'mailpn_ajax',
			mailpn_ajax_type:  'mailpn_vf_save',
			mailpn_ajax_nonce: mailpnVF.nonce,
			post_id:           state.postId,
			flow_data:         serializeState()
		}, function(raw) {
			var resp;
			try { resp = typeof raw === 'string' ? JSON.parse(raw) : raw; } catch (e) { return; }
			if (resp.error_key === '') {
				markClean();
			}
			if (callback) callback(resp);
		});
	}

	function ajaxLoadProperties(node) {
		$.post(mailpnVF.ajaxUrl, {
			action:            'mailpn_ajax',
			mailpn_ajax_type:  'mailpn_vf_load_properties',
			mailpn_ajax_nonce: mailpnVF.nonce,
			node:              JSON.stringify(node)
		}, function(raw) {
			var resp;
			try { resp = typeof raw === 'string' ? JSON.parse(raw) : raw; } catch (e) { return; }
			if (resp.error_key === '' && resp.html) {
				$propsPanel.html(resp.html).show();
				$propsEmpty.hide();
				bindPropsEvents();
			}
		});
	}

	// ── Undo/Redo ──

	function pushUndo() {
		undoStack.push(JSON.stringify({ nodes: state.nodes, connections: state.connections, nextId: state.nextId }));
		if (undoStack.length > MAX_UNDO) undoStack.shift();
		redoStack = [];
		updateUndoRedoButtons();
	}

	function undo() {
		if (undoStack.length === 0) return;
		redoStack.push(JSON.stringify({ nodes: state.nodes, connections: state.connections, nextId: state.nextId }));
		var snapshot = JSON.parse(undoStack.pop());
		state.nodes       = snapshot.nodes;
		state.connections = snapshot.connections;
		state.nextId      = snapshot.nextId;
		renderAllNodes();
		renderAllConnections();
		deselectAll();
		markDirty();
		updateUndoRedoButtons();
	}

	function redo() {
		if (redoStack.length === 0) return;
		undoStack.push(JSON.stringify({ nodes: state.nodes, connections: state.connections, nextId: state.nextId }));
		var snapshot = JSON.parse(redoStack.pop());
		state.nodes       = snapshot.nodes;
		state.connections = snapshot.connections;
		state.nextId      = snapshot.nextId;
		renderAllNodes();
		renderAllConnections();
		deselectAll();
		markDirty();
		updateUndoRedoButtons();
	}

	function updateUndoRedoButtons() {
		$('#mailpn-vf-undo').prop('disabled', undoStack.length === 0);
		$('#mailpn-vf-redo').prop('disabled', redoStack.length === 0);
	}

	// ── Node Rendering ──

	function renderAllNodes() {
		$canvas.empty();
		for (var i = 0; i < state.nodes.length; i++) {
			renderNode(state.nodes[i]);
		}
	}

	function renderNode(node) {
		var ports = node.ports || ['in', 'out'];
		var portHtml = '';
		for (var i = 0; i < ports.length; i++) {
			var portClass = 'mailpn-vf-port mailpn-vf-port--' + ports[i];
			portHtml += '<div class="' + portClass + '" data-port="' + ports[i] + '"></div>';
		}

		var typeClass = 'mailpn-vf-node--' + node.type;
		var selectedClass = (state.selectedNode === node.id) ? ' mailpn-vf-node--selected' : '';
		var multiClass = multiSelectedNodes[node.id] ? ' mailpn-vf-node--multi-selected' : '';

		var html = '<div class="mailpn-vf-node ' + typeClass + selectedClass + multiClass + '" '
			+ 'data-node-id="' + node.id + '" '
			+ 'style="left:' + node.x + 'px;top:' + node.y + 'px;">'
			+ '<span class="material-icons-outlined mailpn-vf-node__icon">' + mailpn_esc_html(node.icon || 'radio_button_unchecked') + '</span>'
			+ '<span class="mailpn-vf-node__label">' + mailpn_esc_html(node.label || '') + '</span>'
			+ '<span class="mailpn-vf-node__type">' + mailpn_esc_html(node.subtype || '') + '</span>'
			+ portHtml
			+ '</div>';

		$canvas.append(html);
	}

	function getNodeById(id) {
		for (var i = 0; i < state.nodes.length; i++) {
			if (state.nodes[i].id === id) return state.nodes[i];
		}
		return null;
	}

	function removeNode(id) {
		pushUndo();
		state.nodes = state.nodes.filter(function(n) { return n.id !== id; });
		state.connections = state.connections.filter(function(c) { return c.from !== id && c.to !== id; });
		$canvas.find('[data-node-id="' + id + '"]').remove();
		renderAllConnections();
		if (state.selectedNode === id) {
			state.selectedNode = null;
			showEmptyProps();
		}
		delete multiSelectedNodes[id];
		multiSelectCount = Object.keys(multiSelectedNodes).length;
		markDirty();
		updateDeleteButton();
	}

	// ── Connection Rendering ──

	function renderAllConnections() {
		$svg.find('.mailpn-vf-connection').remove();
		for (var i = 0; i < state.connections.length; i++) {
			renderConnection(state.connections[i]);
		}
	}

	function renderConnection(conn) {
		var fromEl = $canvas.find('[data-node-id="' + conn.from + '"]');
		var toEl   = $canvas.find('[data-node-id="' + conn.to + '"]');
		if (!fromEl.length || !toEl.length) return;

		var fromPort = conn.fromPort || 'out';
		var toPort   = conn.toPort || 'in';

		var fromPortEl = fromEl.find('.mailpn-vf-port--' + fromPort);
		var toPortEl   = toEl.find('.mailpn-vf-port--' + toPort);

		if (!fromPortEl.length) fromPortEl = fromEl;
		if (!toPortEl.length) toPortEl = toEl;

		var x1 = fromEl.position().left + fromPortEl.position().left + fromPortEl.outerWidth() / 2;
		var y1 = fromEl.position().top + fromPortEl.position().top + fromPortEl.outerHeight() / 2;
		var x2 = toEl.position().left + toPortEl.position().left + toPortEl.outerWidth() / 2;
		var y2 = toEl.position().top + toPortEl.position().top + toPortEl.outerHeight() / 2;

		var isActive = (state.selectedNode === conn.from || state.selectedNode === conn.to);
		var marker   = isActive ? 'url(#mailpn-vf-arrowhead-active)' : 'url(#mailpn-vf-arrowhead)';
		var stroke   = isActive ? '#2271b1' : '#8c8f94';

		var path = buildCurvePath(x1, y1, x2, y2);

		var svgNS = 'http://www.w3.org/2000/svg';
		var pathEl = document.createElementNS(svgNS, 'path');
		pathEl.setAttribute('d', path);
		pathEl.setAttribute('stroke', stroke);
		pathEl.setAttribute('stroke-width', '2');
		pathEl.setAttribute('fill', 'none');
		pathEl.setAttribute('marker-end', marker);
		pathEl.setAttribute('class', 'mailpn-vf-connection');
		pathEl.setAttribute('data-from', conn.from);
		pathEl.setAttribute('data-to', conn.to);

		$svg[0].appendChild(pathEl);
	}

	function buildCurvePath(x1, y1, x2, y2) {
		var dx = Math.abs(x2 - x1) * 0.5;
		var cp1x = x1 + dx;
		var cp1y = y1;
		var cp2x = x2 - dx;
		var cp2y = y2;
		return 'M ' + x1 + ' ' + y1 + ' C ' + cp1x + ' ' + cp1y + ', ' + cp2x + ' ' + cp2y + ', ' + x2 + ' ' + y2;
	}

	// ── Viewport ──

	function applyViewport() {
		$zoomLayer.css('transform', 'translate(' + viewport.panX + 'px, ' + viewport.panY + 'px) scale(' + viewport.zoom + ')');
		updateZoomDisplay();
	}

	function updateZoomDisplay() {
		$('#mailpn-vf-zoom-level').text(Math.round(viewport.zoom * 100) + '%');
	}

	function zoomTo(newZoom, centerX, centerY) {
		newZoom = Math.max(MIN_ZOOM, Math.min(MAX_ZOOM, newZoom));
		if (typeof centerX === 'undefined') {
			centerX = $canvasArea.width() / 2;
			centerY = $canvasArea.height() / 2;
		}

		var factor = newZoom / viewport.zoom;
		viewport.panX = centerX - factor * (centerX - viewport.panX);
		viewport.panY = centerY - factor * (centerY - viewport.panY);
		viewport.zoom = newZoom;
		applyViewport();
	}

	function snapToGrid(val) {
		return Math.round(val / GRID_SIZE) * GRID_SIZE;
	}

	// ── Selection ──

	function selectNode(id) {
		state.selectedNode = id;
		$canvas.find('.mailpn-vf-node--selected').removeClass('mailpn-vf-node--selected');
		$canvas.find('[data-node-id="' + id + '"]').addClass('mailpn-vf-node--selected');
		renderAllConnections();
		updateDeleteButton();

		var node = getNodeById(id);
		if (node) {
			ajaxLoadProperties(node);
		}
	}

	function deselectAll() {
		state.selectedNode = null;
		multiSelectedNodes = {};
		multiSelectCount = 0;
		$canvas.find('.mailpn-vf-node--selected').removeClass('mailpn-vf-node--selected');
		$canvas.find('.mailpn-vf-node--multi-selected').removeClass('mailpn-vf-node--multi-selected');
		renderAllConnections();
		showEmptyProps();
		updateDeleteButton();
	}

	function showEmptyProps() {
		$propsPanel.hide().empty();
		$propsEmpty.show();
	}

	function updateDeleteButton() {
		var hasSelection = state.selectedNode !== null || multiSelectCount > 0;
		$('#mailpn-vf-delete-selected').prop('disabled', !hasSelection);
	}

	// ── Event Binding ──

	function bindEvents() {
		// ── Palette drag ──
		$editor.on('dragstart', '.mailpn-vf-palette-node', function(e) {
			var dt = e.originalEvent.dataTransfer;
			dt.setData('text/plain', JSON.stringify({
				type:    $(this).data('node-type'),
				subtype: $(this).data('node-subtype'),
				label:   $(this).data('node-label'),
				icon:    $(this).data('node-icon'),
				ports:   $(this).data('node-ports')
			}));
			dt.effectAllowed = 'copy';
		});

		$canvasArea.on('dragover', function(e) {
			e.preventDefault();
			e.originalEvent.dataTransfer.dropEffect = 'copy';
		});

		$canvasArea.on('drop', function(e) {
			e.preventDefault();
			var raw = e.originalEvent.dataTransfer.getData('text/plain');
			if (!raw) return;

			var data;
			try { data = JSON.parse(raw); } catch (err) { return; }

			var rect = $canvasArea[0].getBoundingClientRect();
			var x = (e.originalEvent.clientX - rect.left - viewport.panX) / viewport.zoom;
			var y = (e.originalEvent.clientY - rect.top - viewport.panY) / viewport.zoom;

			x = snapToGrid(x);
			y = snapToGrid(y);

			pushUndo();

			var newNode = {
				id:      state.nextId++,
				type:    data.type,
				subtype: data.subtype,
				label:   data.label,
				icon:    data.icon,
				ports:   data.ports,
				x:       x,
				y:       y,
				config:  {}
			};

			state.nodes.push(newNode);
			renderNode(newNode);
			selectNode(newNode.id);
			markDirty();
		});

		// ── Node click/drag ──
		$canvas.on('mousedown', '.mailpn-vf-node', function(e) {
			if ($(e.target).hasClass('mailpn-vf-port') || $(e.target).closest('.mailpn-vf-port').length) return;

			var nodeId = parseInt($(this).data('node-id'), 10);
			var node = getNodeById(nodeId);
			if (!node) return;

			e.stopPropagation();

			if (e.ctrlKey || e.metaKey) {
				// Toggle multi-select.
				if (multiSelectedNodes[nodeId]) {
					delete multiSelectedNodes[nodeId];
					$(this).removeClass('mailpn-vf-node--multi-selected');
				} else {
					multiSelectedNodes[nodeId] = true;
					$(this).addClass('mailpn-vf-node--multi-selected');
				}
				multiSelectCount = Object.keys(multiSelectedNodes).length;
				updateDeleteButton();
				return;
			}

			selectNode(nodeId);

			// Start drag.
			dragging.active  = true;
			dragging.nodeId  = nodeId;
			dragging.startX  = e.clientX;
			dragging.startY  = e.clientY;
			dragging.offsetX = 0;
			dragging.offsetY = 0;

			// Store start positions for multi-select drag.
			dragging.startPositions = {};
			if (multiSelectedNodes[nodeId]) {
				var ids = Object.keys(multiSelectedNodes);
				for (var i = 0; i < ids.length; i++) {
					var n = getNodeById(parseInt(ids[i], 10));
					if (n) dragging.startPositions[n.id] = { x: n.x, y: n.y };
				}
			} else {
				dragging.startPositions[nodeId] = { x: node.x, y: node.y };
			}
		});

		$(document).on('mousemove.vfDrag', function(e) {
			if (!dragging.active) return;

			var dx = (e.clientX - dragging.startX) / viewport.zoom;
			var dy = (e.clientY - dragging.startY) / viewport.zoom;

			// Push undo only on first move.
			if (dragging.offsetX === 0 && dragging.offsetY === 0 && (dx !== 0 || dy !== 0)) {
				pushUndo();
			}

			dragging.offsetX = dx;
			dragging.offsetY = dy;

			var ids = Object.keys(dragging.startPositions);
			for (var i = 0; i < ids.length; i++) {
				var nId = parseInt(ids[i], 10);
				var node = getNodeById(nId);
				if (!node) continue;

				var sp = dragging.startPositions[nId];
				node.x = snapToGrid(sp.x + dx);
				node.y = snapToGrid(sp.y + dy);

				$canvas.find('[data-node-id="' + nId + '"]').css({ left: node.x + 'px', top: node.y + 'px' });
			}

			renderAllConnections();
		});

		$(document).on('mouseup.vfDrag', function() {
			if (dragging.active) {
				dragging.active = false;
				if (dragging.offsetX !== 0 || dragging.offsetY !== 0) {
					markDirty();
				}
			}
		});

		// ── Port connections ──
		$canvas.on('mousedown', '.mailpn-vf-port', function(e) {
			e.stopPropagation();
			e.preventDefault();

			var $port  = $(this);
			var $node  = $port.closest('.mailpn-vf-node');
			var nodeId = parseInt($node.data('node-id'), 10);
			var portName = $port.data('port');

			// Only connect from output ports.
			if (portName === 'in') return;

			connecting.active   = true;
			connecting.fromNode = nodeId;
			connecting.fromPort = portName;

			// Create temporary line.
			var svgNS = 'http://www.w3.org/2000/svg';
			connecting.tempLine = document.createElementNS(svgNS, 'line');
			connecting.tempLine.setAttribute('stroke', '#2271b1');
			connecting.tempLine.setAttribute('stroke-width', '2');
			connecting.tempLine.setAttribute('stroke-dasharray', '6 3');

			var rect = $canvasArea[0].getBoundingClientRect();
			var portOffset = $port.offset();
			var sx = (portOffset.left - rect.left - viewport.panX + $port.outerWidth() / 2) / viewport.zoom;
			var sy = (portOffset.top - rect.top - viewport.panY + $port.outerHeight() / 2) / viewport.zoom;

			connecting.tempLine.setAttribute('x1', sx);
			connecting.tempLine.setAttribute('y1', sy);
			connecting.tempLine.setAttribute('x2', sx);
			connecting.tempLine.setAttribute('y2', sy);

			$svg[0].appendChild(connecting.tempLine);
		});

		$(document).on('mousemove.vfConnect', function(e) {
			if (!connecting.active || !connecting.tempLine) return;

			var rect = $canvasArea[0].getBoundingClientRect();
			var mx = (e.clientX - rect.left - viewport.panX) / viewport.zoom;
			var my = (e.clientY - rect.top - viewport.panY) / viewport.zoom;

			connecting.tempLine.setAttribute('x2', mx);
			connecting.tempLine.setAttribute('y2', my);
		});

		$(document).on('mouseup.vfConnect', function(e) {
			if (!connecting.active) return;

			// Check if we dropped on an input port.
			var $target = $(e.target).closest('.mailpn-vf-port');
			if ($target.length && $target.data('port') === 'in') {
				var toNodeId = parseInt($target.closest('.mailpn-vf-node').data('node-id'), 10);

				if (toNodeId !== connecting.fromNode) {
					// Check no duplicate.
					var exists = false;
					for (var i = 0; i < state.connections.length; i++) {
						var c = state.connections[i];
						if (c.from === connecting.fromNode && c.to === toNodeId && c.fromPort === connecting.fromPort) {
							exists = true;
							break;
						}
					}

					if (!exists) {
						pushUndo();
						state.connections.push({
							from:     connecting.fromNode,
							to:       toNodeId,
							fromPort: connecting.fromPort,
							toPort:   'in'
						});
						renderAllConnections();
						markDirty();
					}
				}
			}

			// Clean up temp line.
			if (connecting.tempLine && connecting.tempLine.parentNode) {
				connecting.tempLine.parentNode.removeChild(connecting.tempLine);
			}
			connecting.active   = false;
			connecting.tempLine = null;
		});

		// ── Canvas pan ──
		$canvasArea.on('mousedown', function(e) {
			// Only pan on direct canvas area click (not on nodes/ports).
			if (e.target !== $canvasArea[0] && e.target !== $zoomLayer[0] && !$(e.target).hasClass('mailpn-vf-canvas') && !$(e.target).hasClass('mailpn-vf-canvas-svg')) return;

			if (e.button === 0 && !e.ctrlKey && !e.metaKey) {
				deselectAll();
			}

			// Middle mouse or space+left click for pan.
			if (e.button === 1 || (e.button === 0 && e.altKey)) {
				e.preventDefault();
				panning.active  = true;
				panning.startX  = e.clientX;
				panning.startY  = e.clientY;
				panning.startPanX = viewport.panX;
				panning.startPanY = viewport.panY;
				$canvasArea.addClass('mailpn-vf-panning');
			}
		});

		$(document).on('mousemove.vfPan', function(e) {
			if (!panning.active) return;
			viewport.panX = panning.startPanX + (e.clientX - panning.startX);
			viewport.panY = panning.startPanY + (e.clientY - panning.startY);
			applyViewport();
		});

		$(document).on('mouseup.vfPan', function() {
			if (panning.active) {
				panning.active = false;
				$canvasArea.removeClass('mailpn-vf-panning');
			}
		});

		// ── Mouse wheel zoom ──
		$canvasArea.on('wheel', function(e) {
			e.preventDefault();
			var delta = e.originalEvent.deltaY > 0 ? -ZOOM_STEP : ZOOM_STEP;
			var rect  = $canvasArea[0].getBoundingClientRect();
			zoomTo(viewport.zoom + delta, e.clientX - rect.left, e.clientY - rect.top);
		});

		// ── Zoom controls ──
		$('#mailpn-vf-zoom-in').on('click', function() { zoomTo(viewport.zoom + ZOOM_STEP); });
		$('#mailpn-vf-zoom-out').on('click', function() { zoomTo(viewport.zoom - ZOOM_STEP); });
		$('#mailpn-vf-zoom-reset').on('click', function() {
			viewport.zoom = 1;
			viewport.panX = 0;
			viewport.panY = 0;
			applyViewport();
		});

		// ── Toolbar buttons ──
		$('#mailpn-vf-undo').on('click', undo);
		$('#mailpn-vf-redo').on('click', redo);
		$('#mailpn-vf-delete-selected').on('click', function() {
			deleteSelectedNodes();
		});

		// ── Keyboard shortcuts ──
		$(document).on('keydown.vf', function(e) {
			// Only handle when editor is visible.
			if (!$editor.is(':visible')) return;

			// Ctrl+Z / Cmd+Z.
			if ((e.ctrlKey || e.metaKey) && e.key === 'z' && !e.shiftKey) {
				e.preventDefault();
				undo();
			}
			// Ctrl+Shift+Z / Cmd+Shift+Z.
			if ((e.ctrlKey || e.metaKey) && e.key === 'z' && e.shiftKey) {
				e.preventDefault();
				redo();
			}
			// Delete / Backspace.
			if (e.key === 'Delete' || e.key === 'Backspace') {
				// Don't delete if we're focused on an input.
				if ($(e.target).is('input, textarea, select')) return;
				e.preventDefault();
				deleteSelectedNodes();
			}
		});

		// ── Palette search ──
		$('#mailpn-vf-palette-search').on('input', function() {
			var term = $(this).val().toLowerCase();
			$editor.find('.mailpn-vf-palette-node').each(function() {
				var label = ($(this).data('node-label') || '').toLowerCase();
				$(this).toggle(label.indexOf(term) !== -1);
			});
			$editor.find('.mailpn-vf-palette-group').each(function() {
				var hasVisible = $(this).find('.mailpn-vf-palette-node:visible').length > 0;
				$(this).toggle(hasVisible);
			});
		});

		// ── Connection click to delete ──
		$svg.on('click', '.mailpn-vf-connection', function(e) {
			e.stopPropagation();
			var from = parseInt($(this).attr('data-from'), 10);
			var to   = parseInt($(this).attr('data-to'), 10);

			pushUndo();
			state.connections = state.connections.filter(function(c) {
				return !(c.from === from && c.to === to);
			});
			renderAllConnections();
			markDirty();
		});
	}

	function deleteSelectedNodes() {
		if (multiSelectCount > 0) {
			var ids = Object.keys(multiSelectedNodes);
			pushUndo();
			for (var i = 0; i < ids.length; i++) {
				var nId = parseInt(ids[i], 10);
				state.nodes = state.nodes.filter(function(n) { return n.id !== nId; });
				state.connections = state.connections.filter(function(c) { return c.from !== nId && c.to !== nId; });
			}
			multiSelectedNodes = {};
			multiSelectCount = 0;
			state.selectedNode = null;
			renderAllNodes();
			renderAllConnections();
			showEmptyProps();
			markDirty();
			updateDeleteButton();
		} else if (state.selectedNode !== null) {
			removeNode(state.selectedNode);
		}
	}

	// ── Properties Panel Events ──

	function bindPropsEvents() {
		$propsPanel.find('.mailpn-vf-props-input, .mailpn-vf-props-select').on('change', function() {
			var key = $(this).data('config-key');
			var val = $(this).val();
			var node = getNodeById(state.selectedNode);
			if (!node || !key) return;

			if (key === 'label') {
				node.label = val;
				$canvas.find('[data-node-id="' + node.id + '"] .mailpn-vf-node__label').text(val);
			} else {
				if (!node.config) node.config = {};
				node.config[key] = val;
			}
			markDirty();
		});

		$propsPanel.find('.mailpn-vf-props-delete-btn').on('click', function() {
			if (state.selectedNode !== null) {
				removeNode(state.selectedNode);
			}
		});
	}

	// ── Tab Mode Toggle ──

	window.MAILPN_VisualFlow = {
		init: init,
		save: ajaxSave,
		getState: function() { return state; },
		isDirty: function() { return state.dirty; }
	};

	$(document).ready(function() {
		// Only initialize if the editor element exists.
		if ($('#mailpn-vf-editor').length) {
			init();
		}
	});

})(jQuery);
