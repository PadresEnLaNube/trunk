<?php
/**
 * MAILPN_Visual_Flow — Visual flow editor for campaign sending.
 *
 * Renders a drag-and-drop canvas for configuring email campaign
 * sending flows as an alternative to the selector-based metabox.
 *
 * @since 1.0.122
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MAILPN_Visual_Flow {

	/**
	 * Singleton instance.
	 *
	 * @var MAILPN_Visual_Flow|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return MAILPN_Visual_Flow
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {}

	/**
	 * Get all available node type definitions.
	 *
	 * @return array Grouped node types: [ category => [ nodes ] ]
	 */
	public static function get_node_types() {
		$nodes = [
			'triggers' => [
				[
					'type'    => 'trigger',
					'subtype' => 'manual_send',
					'label'   => __( 'Manual Send', 'mailpn' ),
					'icon'    => 'send',
					'ports'   => [ 'out' ],
				],
				[
					'type'    => 'trigger',
					'subtype' => 'user_registers',
					'label'   => __( 'User Registers', 'mailpn' ),
					'icon'    => 'person_add',
					'ports'   => [ 'out' ],
				],
				[
					'type'    => 'trigger',
					'subtype' => 'newsletter_subscribes',
					'label'   => __( 'Newsletter Subscribe', 'mailpn' ),
					'icon'    => 'mail',
					'ports'   => [ 'out' ],
				],
				[
					'type'    => 'trigger',
					'subtype' => 'content_published',
					'label'   => __( 'Content Published', 'mailpn' ),
					'icon'    => 'article',
					'ports'   => [ 'out' ],
				],
				[
					'type'    => 'trigger',
					'subtype' => 'periodic_timer',
					'label'   => __( 'Periodic Timer', 'mailpn' ),
					'icon'    => 'schedule',
					'ports'   => [ 'out' ],
				],
			],
			'conditions' => [
				[
					'type'    => 'condition',
					'subtype' => 'has_role',
					'label'   => __( 'Has Role', 'mailpn' ),
					'icon'    => 'admin_panel_settings',
					'ports'   => [ 'in', 'out_yes', 'out_no' ],
				],
				[
					'type'    => 'condition',
					'subtype' => 'has_meta',
					'label'   => __( 'Has Meta', 'mailpn' ),
					'icon'    => 'data_object',
					'ports'   => [ 'in', 'out_yes', 'out_no' ],
				],
				[
					'type'    => 'condition',
					'subtype' => 'is_subscribed',
					'label'   => __( 'Is Subscribed', 'mailpn' ),
					'icon'    => 'notifications_active',
					'ports'   => [ 'in', 'out_yes', 'out_no' ],
				],
				[
					'type'    => 'condition',
					'subtype' => 'time_window',
					'label'   => __( 'Time Window', 'mailpn' ),
					'icon'    => 'access_time',
					'ports'   => [ 'in', 'out_yes', 'out_no' ],
				],
			],
			'delays' => [
				[
					'type'    => 'delay',
					'subtype' => 'wait',
					'label'   => __( 'Wait', 'mailpn' ),
					'icon'    => 'hourglass_empty',
					'ports'   => [ 'in', 'out' ],
				],
				[
					'type'    => 'delay',
					'subtype' => 'wait_until',
					'label'   => __( 'Wait Until', 'mailpn' ),
					'icon'    => 'event',
					'ports'   => [ 'in', 'out' ],
				],
			],
			'actions' => [
				[
					'type'    => 'action',
					'subtype' => 'send_email',
					'label'   => __( 'Send Email', 'mailpn' ),
					'icon'    => 'forward_to_inbox',
					'ports'   => [ 'in', 'out' ],
				],
				[
					'type'    => 'action',
					'subtype' => 'add_to_list',
					'label'   => __( 'Add to List', 'mailpn' ),
					'icon'    => 'playlist_add',
					'ports'   => [ 'in', 'out' ],
				],
				[
					'type'    => 'action',
					'subtype' => 'remove_from_list',
					'label'   => __( 'Remove from List', 'mailpn' ),
					'icon'    => 'playlist_remove',
					'ports'   => [ 'in', 'out' ],
				],
				[
					'type'    => 'action',
					'subtype' => 'assign_role',
					'label'   => __( 'Assign Role', 'mailpn' ),
					'icon'    => 'badge',
					'ports'   => [ 'in', 'out' ],
				],
			],
		];

		// WooCommerce triggers.
		if ( class_exists( 'WooCommerce' ) ) {
			$nodes['triggers'][] = [
				'type'    => 'trigger',
				'subtype' => 'woo_purchase',
				'label'   => __( 'WooCommerce Purchase', 'mailpn' ),
				'icon'    => 'shopping_cart',
				'ports'   => [ 'out' ],
			];
			$nodes['triggers'][] = [
				'type'    => 'trigger',
				'subtype' => 'woo_abandoned_cart',
				'label'   => __( 'Abandoned Cart', 'mailpn' ),
				'icon'    => 'remove_shopping_cart',
				'ports'   => [ 'out' ],
			];
		}

		// Plugin nodes (conditional on plugin availability).
		$plugin_nodes = [];

		if ( class_exists( 'USERSPN' ) ) {
			$plugin_nodes[] = [
				'type'    => 'action',
				'subtype' => 'userspn_notify',
				'label'   => __( 'UserSPN Notify', 'mailpn' ),
				'icon'    => 'notifications',
				'ports'   => [ 'in', 'out' ],
			];
		}

		if ( class_exists( 'PN_Tasks_Manager' ) ) {
			$plugin_nodes[] = [
				'type'    => 'action',
				'subtype' => 'tasks_reminder',
				'label'   => __( 'Tasks Reminder', 'mailpn' ),
				'icon'    => 'task_alt',
				'ports'   => [ 'in', 'out' ],
			];
		}

		if ( class_exists( 'PN_Customers_Manager' ) ) {
			$plugin_nodes[] = [
				'type'    => 'action',
				'subtype' => 'customers_campaign',
				'label'   => __( 'Customers Campaign', 'mailpn' ),
				'icon'    => 'campaign',
				'ports'   => [ 'in', 'out' ],
			];
		}

		if ( ! empty( $plugin_nodes ) ) {
			$nodes['plugins'] = $plugin_nodes;
		}

		return $nodes;
	}

	/**
	 * Get category labels for the node palette.
	 *
	 * @return array
	 */
	public static function get_category_labels() {
		return [
			'triggers'   => __( 'Triggers', 'mailpn' ),
			'conditions' => __( 'Conditions', 'mailpn' ),
			'delays'     => __( 'Delays', 'mailpn' ),
			'actions'    => __( 'Actions', 'mailpn' ),
			'plugins'    => __( 'Plugins', 'mailpn' ),
		];
	}

	/**
	 * Render the visual flow editor canvas.
	 *
	 * @param int $post_id Current post ID.
	 */
	public static function render_canvas( $post_id ) {
		$flow_data = get_post_meta( $post_id, 'mailpn_visual_flow', true );
		$node_types      = self::get_node_types();
		$category_labels = self::get_category_labels();
		?>
		<div id="mailpn-vf-editor" class="mailpn-vf-editor" data-post-id="<?php echo esc_attr( $post_id ); ?>">

			<!-- Left Sidebar: Node Palette -->
			<div class="mailpn-vf-sidebar-left">
				<div class="mailpn-vf-palette-header">
					<span class="material-icons-outlined">widgets</span>
					<?php esc_html_e( 'Nodes', 'mailpn' ); ?>
				</div>
				<div class="mailpn-vf-palette-search">
					<input type="text" id="mailpn-vf-palette-search" placeholder="<?php esc_attr_e( 'Search nodes…', 'mailpn' ); ?>" />
				</div>
				<div class="mailpn-vf-palette-groups">
					<?php foreach ( $node_types as $category => $items ) : ?>
						<?php $cat_label = isset( $category_labels[ $category ] ) ? $category_labels[ $category ] : ucfirst( $category ); ?>
						<div class="mailpn-vf-palette-group" data-category="<?php echo esc_attr( $category ); ?>">
							<div class="mailpn-vf-palette-group__title"><?php echo esc_html( $cat_label ); ?></div>
							<?php foreach ( $items as $node_def ) : ?>
								<div class="mailpn-vf-palette-node"
									draggable="true"
									data-node-type="<?php echo esc_attr( $node_def['type'] ); ?>"
									data-node-subtype="<?php echo esc_attr( $node_def['subtype'] ); ?>"
									data-node-label="<?php echo esc_attr( $node_def['label'] ); ?>"
									data-node-icon="<?php echo esc_attr( $node_def['icon'] ); ?>"
									data-node-ports="<?php echo esc_attr( wp_json_encode( $node_def['ports'] ) ); ?>">
									<span class="material-icons-outlined mailpn-vf-palette-node__icon"><?php echo esc_html( $node_def['icon'] ); ?></span>
									<span class="mailpn-vf-palette-node__label"><?php echo esc_html( $node_def['label'] ); ?></span>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<!-- Center: Canvas -->
			<div class="mailpn-vf-canvas-wrap">
				<!-- Top Controls -->
				<div class="mailpn-vf-topbar">
					<div class="mailpn-vf-topbar__left">
						<button type="button" class="mailpn-vf-topbar__btn" id="mailpn-vf-undo" title="<?php esc_attr_e( 'Undo', 'mailpn' ); ?>" disabled>
							<span class="material-icons-outlined">undo</span>
						</button>
						<button type="button" class="mailpn-vf-topbar__btn" id="mailpn-vf-redo" title="<?php esc_attr_e( 'Redo', 'mailpn' ); ?>" disabled>
							<span class="material-icons-outlined">redo</span>
						</button>
						<span class="mailpn-vf-topbar__sep"></span>
						<button type="button" class="mailpn-vf-topbar__btn" id="mailpn-vf-delete-selected" title="<?php esc_attr_e( 'Delete Selected', 'mailpn' ); ?>" disabled>
							<span class="material-icons-outlined">delete</span>
						</button>
					</div>
					<div class="mailpn-vf-topbar__right">
						<span id="mailpn-vf-dirty-indicator" class="mailpn-vf-dirty-indicator" style="display:none;">
							<span class="material-icons-outlined">circle</span>
							<?php esc_html_e( 'Unsaved', 'mailpn' ); ?>
						</span>
					</div>
				</div>

				<!-- Canvas Area -->
				<div class="mailpn-vf-canvas-area" id="mailpn-vf-canvas-area">
					<div class="mailpn-vf-zoom-layer" id="mailpn-vf-zoom-layer">
						<!-- SVG connection layer -->
						<svg class="mailpn-vf-canvas-svg" id="mailpn-vf-canvas-svg">
							<defs>
								<marker id="mailpn-vf-arrowhead" markerWidth="10" markerHeight="7" refX="10" refY="3.5" orient="auto">
									<polygon points="0 0, 10 3.5, 0 7" fill="#8c8f94" />
								</marker>
								<marker id="mailpn-vf-arrowhead-active" markerWidth="10" markerHeight="7" refX="10" refY="3.5" orient="auto">
									<polygon points="0 0, 10 3.5, 0 7" fill="#2271b1" />
								</marker>
							</defs>
						</svg>
						<!-- Node layer -->
						<div class="mailpn-vf-canvas" id="mailpn-vf-canvas"></div>
					</div>
					<!-- Marquee selection -->
					<div class="mailpn-vf-marquee" id="mailpn-vf-marquee" style="display:none;"></div>
				</div>

				<!-- Zoom Controls -->
				<div class="mailpn-vf-zoom-controls">
					<button type="button" class="mailpn-vf-zoom-btn" id="mailpn-vf-zoom-in" title="<?php esc_attr_e( 'Zoom In', 'mailpn' ); ?>">
						<span class="material-icons-outlined">add</span>
					</button>
					<span class="mailpn-vf-zoom-level" id="mailpn-vf-zoom-level">100%</span>
					<button type="button" class="mailpn-vf-zoom-btn" id="mailpn-vf-zoom-out" title="<?php esc_attr_e( 'Zoom Out', 'mailpn' ); ?>">
						<span class="material-icons-outlined">remove</span>
					</button>
					<button type="button" class="mailpn-vf-zoom-btn" id="mailpn-vf-zoom-reset" title="<?php esc_attr_e( 'Reset View', 'mailpn' ); ?>">
						<span class="material-icons-outlined">center_focus_strong</span>
					</button>
				</div>
			</div>

			<!-- Right Sidebar: Properties Panel -->
			<div class="mailpn-vf-sidebar-right" id="mailpn-vf-sidebar-right">
				<div class="mailpn-vf-props-empty">
					<span class="material-icons-outlined">touch_app</span>
					<p><?php esc_html_e( 'Select a node to view its properties.', 'mailpn' ); ?></p>
				</div>
				<div class="mailpn-vf-props-panel" id="mailpn-vf-props-panel" style="display:none;"></div>
			</div>

			<!-- Hidden field for flow data -->
			<input type="hidden" id="mailpn-vf-data" name="mailpn_visual_flow" value="<?php echo esc_attr( $flow_data ?: '' ); ?>" />
		</div>
		<?php
	}

	/**
	 * Render the properties panel HTML for a given node (AJAX response).
	 *
	 * @param array $node Node data from JS state.
	 * @return string HTML for the properties panel.
	 */
	public static function render_node_properties( $node ) {
		$type    = isset( $node['type'] ) ? $node['type'] : '';
		$subtype = isset( $node['subtype'] ) ? $node['subtype'] : '';
		$config  = isset( $node['config'] ) ? $node['config'] : [];
		$label   = isset( $node['label'] ) ? $node['label'] : '';

		ob_start();
		?>
		<div class="mailpn-vf-props-header">
			<h4><?php echo esc_html( $label ); ?></h4>
			<span class="mailpn-vf-props-type"><?php echo esc_html( ucfirst( $type ) ); ?></span>
		</div>

		<div class="mailpn-vf-props-body">
			<!-- Node Label -->
			<div class="mailpn-vf-props-field">
				<label><?php esc_html_e( 'Label', 'mailpn' ); ?></label>
				<input type="text" class="mailpn-vf-props-input" data-config-key="label" value="<?php echo esc_attr( $label ); ?>" />
			</div>

			<?php
			// Type-specific fields.
			switch ( $type ) {
				case 'trigger':
					self::render_trigger_props( $subtype, $config );
					break;
				case 'condition':
					self::render_condition_props( $subtype, $config );
					break;
				case 'delay':
					self::render_delay_props( $subtype, $config );
					break;
				case 'action':
					self::render_action_props( $subtype, $config );
					break;
			}
			?>
		</div>

		<div class="mailpn-vf-props-footer">
			<button type="button" class="mailpn-vf-props-delete-btn">
				<span class="material-icons-outlined">delete</span>
				<?php esc_html_e( 'Delete Node', 'mailpn' ); ?>
			</button>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render trigger-specific properties.
	 */
	private static function render_trigger_props( $subtype, $config ) {
		switch ( $subtype ) {
			case 'periodic_timer':
				$interval = isset( $config['interval'] ) ? $config['interval'] : '';
				$unit     = isset( $config['unit'] ) ? $config['unit'] : 'days';
				?>
				<div class="mailpn-vf-props-field">
					<label><?php esc_html_e( 'Every', 'mailpn' ); ?></label>
					<div class="mailpn-vf-props-row">
						<input type="number" class="mailpn-vf-props-input mailpn-vf-props-input--sm" data-config-key="interval" value="<?php echo esc_attr( $interval ); ?>" min="1" />
						<select class="mailpn-vf-props-select" data-config-key="unit">
							<option value="minutes" <?php selected( $unit, 'minutes' ); ?>><?php esc_html_e( 'Minutes', 'mailpn' ); ?></option>
							<option value="hours" <?php selected( $unit, 'hours' ); ?>><?php esc_html_e( 'Hours', 'mailpn' ); ?></option>
							<option value="days" <?php selected( $unit, 'days' ); ?>><?php esc_html_e( 'Days', 'mailpn' ); ?></option>
							<option value="weeks" <?php selected( $unit, 'weeks' ); ?>><?php esc_html_e( 'Weeks', 'mailpn' ); ?></option>
						</select>
					</div>
				</div>
				<?php
				break;

			case 'content_published':
				$post_type = isset( $config['post_type'] ) ? $config['post_type'] : 'post';
				?>
				<div class="mailpn-vf-props-field">
					<label><?php esc_html_e( 'Post Type', 'mailpn' ); ?></label>
					<select class="mailpn-vf-props-select" data-config-key="post_type">
						<?php foreach ( get_post_types( [ 'public' => true ], 'objects' ) as $pt ) : ?>
							<option value="<?php echo esc_attr( $pt->name ); ?>" <?php selected( $post_type, $pt->name ); ?>>
								<?php echo esc_html( $pt->labels->singular_name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<?php
				break;

			case 'woo_abandoned_cart':
				$delay = isset( $config['delay'] ) ? $config['delay'] : '1';
				$delay_unit = isset( $config['delay_unit'] ) ? $config['delay_unit'] : 'hours';
				?>
				<div class="mailpn-vf-props-field">
					<label><?php esc_html_e( 'Delay after abandonment', 'mailpn' ); ?></label>
					<div class="mailpn-vf-props-row">
						<input type="number" class="mailpn-vf-props-input mailpn-vf-props-input--sm" data-config-key="delay" value="<?php echo esc_attr( $delay ); ?>" min="1" />
						<select class="mailpn-vf-props-select" data-config-key="delay_unit">
							<option value="minutes" <?php selected( $delay_unit, 'minutes' ); ?>><?php esc_html_e( 'Minutes', 'mailpn' ); ?></option>
							<option value="hours" <?php selected( $delay_unit, 'hours' ); ?>><?php esc_html_e( 'Hours', 'mailpn' ); ?></option>
							<option value="days" <?php selected( $delay_unit, 'days' ); ?>><?php esc_html_e( 'Days', 'mailpn' ); ?></option>
						</select>
					</div>
				</div>
				<?php
				break;
		}
	}

	/**
	 * Render condition-specific properties.
	 */
	private static function render_condition_props( $subtype, $config ) {
		switch ( $subtype ) {
			case 'has_role':
				$role = isset( $config['role'] ) ? $config['role'] : '';
				?>
				<div class="mailpn-vf-props-field">
					<label><?php esc_html_e( 'Role', 'mailpn' ); ?></label>
					<select class="mailpn-vf-props-select" data-config-key="role">
						<option value=""><?php esc_html_e( '— Select —', 'mailpn' ); ?></option>
						<?php foreach ( wp_roles()->get_names() as $role_key => $role_name ) : ?>
							<option value="<?php echo esc_attr( $role_key ); ?>" <?php selected( $role, $role_key ); ?>>
								<?php echo esc_html( translate_user_role( $role_name ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<?php
				break;

			case 'has_meta':
				$meta_key   = isset( $config['meta_key'] ) ? $config['meta_key'] : '';
				$meta_value = isset( $config['meta_value'] ) ? $config['meta_value'] : '';
				?>
				<div class="mailpn-vf-props-field">
					<label><?php esc_html_e( 'Meta Key', 'mailpn' ); ?></label>
					<input type="text" class="mailpn-vf-props-input" data-config-key="meta_key" value="<?php echo esc_attr( $meta_key ); ?>" />
				</div>
				<div class="mailpn-vf-props-field">
					<label><?php esc_html_e( 'Meta Value', 'mailpn' ); ?></label>
					<input type="text" class="mailpn-vf-props-input" data-config-key="meta_value" value="<?php echo esc_attr( $meta_value ); ?>" />
				</div>
				<?php
				break;

			case 'time_window':
				$start_time = isset( $config['start_time'] ) ? $config['start_time'] : '';
				$end_time   = isset( $config['end_time'] ) ? $config['end_time'] : '';
				?>
				<div class="mailpn-vf-props-field">
					<label><?php esc_html_e( 'Start Time', 'mailpn' ); ?></label>
					<input type="time" class="mailpn-vf-props-input" data-config-key="start_time" value="<?php echo esc_attr( $start_time ); ?>" />
				</div>
				<div class="mailpn-vf-props-field">
					<label><?php esc_html_e( 'End Time', 'mailpn' ); ?></label>
					<input type="time" class="mailpn-vf-props-input" data-config-key="end_time" value="<?php echo esc_attr( $end_time ); ?>" />
				</div>
				<?php
				break;
		}
	}

	/**
	 * Render delay-specific properties.
	 */
	private static function render_delay_props( $subtype, $config ) {
		switch ( $subtype ) {
			case 'wait':
				$duration = isset( $config['duration'] ) ? $config['duration'] : '1';
				$unit     = isset( $config['unit'] ) ? $config['unit'] : 'hours';
				?>
				<div class="mailpn-vf-props-field">
					<label><?php esc_html_e( 'Wait for', 'mailpn' ); ?></label>
					<div class="mailpn-vf-props-row">
						<input type="number" class="mailpn-vf-props-input mailpn-vf-props-input--sm" data-config-key="duration" value="<?php echo esc_attr( $duration ); ?>" min="1" />
						<select class="mailpn-vf-props-select" data-config-key="unit">
							<option value="minutes" <?php selected( $unit, 'minutes' ); ?>><?php esc_html_e( 'Minutes', 'mailpn' ); ?></option>
							<option value="hours" <?php selected( $unit, 'hours' ); ?>><?php esc_html_e( 'Hours', 'mailpn' ); ?></option>
							<option value="days" <?php selected( $unit, 'days' ); ?>><?php esc_html_e( 'Days', 'mailpn' ); ?></option>
							<option value="weeks" <?php selected( $unit, 'weeks' ); ?>><?php esc_html_e( 'Weeks', 'mailpn' ); ?></option>
						</select>
					</div>
				</div>
				<?php
				break;

			case 'wait_until':
				$date = isset( $config['date'] ) ? $config['date'] : '';
				$time = isset( $config['time'] ) ? $config['time'] : '';
				?>
				<div class="mailpn-vf-props-field">
					<label><?php esc_html_e( 'Date', 'mailpn' ); ?></label>
					<input type="date" class="mailpn-vf-props-input" data-config-key="date" value="<?php echo esc_attr( $date ); ?>" />
				</div>
				<div class="mailpn-vf-props-field">
					<label><?php esc_html_e( 'Time', 'mailpn' ); ?></label>
					<input type="time" class="mailpn-vf-props-input" data-config-key="time" value="<?php echo esc_attr( $time ); ?>" />
				</div>
				<?php
				break;
		}
	}

	/**
	 * Render action-specific properties.
	 */
	private static function render_action_props( $subtype, $config ) {
		switch ( $subtype ) {
			case 'send_email':
				$template_id = isset( $config['template_id'] ) ? $config['template_id'] : '';
				?>
				<div class="mailpn-vf-props-field">
					<label><?php esc_html_e( 'Email Template', 'mailpn' ); ?></label>
					<select class="mailpn-vf-props-select" data-config-key="template_id">
						<option value=""><?php esc_html_e( '— Current —', 'mailpn' ); ?></option>
						<?php
						$templates = get_posts([
							'post_type'   => 'mailpn_mail',
							'post_status' => 'publish',
							'numberposts' => 50,
							'orderby'     => 'title',
							'order'       => 'ASC',
						]);
						foreach ( $templates as $tpl ) :
						?>
							<option value="<?php echo esc_attr( $tpl->ID ); ?>" <?php selected( $template_id, $tpl->ID ); ?>>
								<?php echo esc_html( $tpl->post_title ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<?php
				break;

			case 'add_to_list':
			case 'remove_from_list':
				$list_id = isset( $config['list_id'] ) ? $config['list_id'] : '';
				?>
				<div class="mailpn-vf-props-field">
					<label><?php esc_html_e( 'Distribution List', 'mailpn' ); ?></label>
					<select class="mailpn-vf-props-select" data-config-key="list_id">
						<option value=""><?php esc_html_e( '— Select —', 'mailpn' ); ?></option>
						<?php
						$lists = get_posts([
							'post_type'   => 'mailpn_list',
							'post_status' => 'publish',
							'numberposts' => -1,
							'orderby'     => 'title',
							'order'       => 'ASC',
						]);
						foreach ( $lists as $list ) :
						?>
							<option value="<?php echo esc_attr( $list->ID ); ?>" <?php selected( $list_id, $list->ID ); ?>>
								<?php echo esc_html( $list->post_title ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<?php
				break;

			case 'assign_role':
				$role = isset( $config['role'] ) ? $config['role'] : '';
				?>
				<div class="mailpn-vf-props-field">
					<label><?php esc_html_e( 'Role', 'mailpn' ); ?></label>
					<select class="mailpn-vf-props-select" data-config-key="role">
						<option value=""><?php esc_html_e( '— Select —', 'mailpn' ); ?></option>
						<?php foreach ( wp_roles()->get_names() as $role_key => $role_name ) : ?>
							<option value="<?php echo esc_attr( $role_key ); ?>" <?php selected( $role, $role_key ); ?>>
								<?php echo esc_html( translate_user_role( $role_name ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<?php
				break;
		}
	}

	/**
	 * Sync flow data to standard mailpn post meta.
	 *
	 * Translates the visual flow into the existing mailpn_type, mailpn_distribution,
	 * delay, and time window post meta so the existing sending system works unchanged.
	 *
	 * @param int   $post_id  Post ID.
	 * @param array $flow     Parsed flow data { nodes, connections }.
	 */
	public static function sync_flow_to_meta( $post_id, $flow ) {
		$nodes       = isset( $flow['nodes'] ) ? $flow['nodes'] : [];
		$connections = isset( $flow['connections'] ) ? $flow['connections'] : [];

		if ( empty( $nodes ) ) {
			return;
		}

		// Find the trigger node.
		$trigger = null;
		foreach ( $nodes as $node ) {
			if ( isset( $node['type'] ) && $node['type'] === 'trigger' ) {
				$trigger = $node;
				break;
			}
		}

		if ( ! $trigger ) {
			return;
		}

		// Map trigger subtypes to mailpn_type values.
		$type_map = [
			'manual_send'            => 'email_manual',
			'user_registers'         => 'email_welcome',
			'newsletter_subscribes'  => 'email_subscription',
			'content_published'      => 'email_new_post',
			'periodic_timer'         => 'email_periodic',
			'woo_purchase'           => 'email_woocommerce_new_order',
			'woo_abandoned_cart'     => 'email_woocommerce_abandoned_cart',
		];

		$subtype = isset( $trigger['subtype'] ) ? $trigger['subtype'] : '';
		if ( isset( $type_map[ $subtype ] ) ) {
			update_post_meta( $post_id, 'mailpn_type', $type_map[ $subtype ] );
		}

		// Look for condition nodes to determine distribution.
		foreach ( $nodes as $node ) {
			if ( ! isset( $node['type'] ) || $node['type'] !== 'condition' ) {
				continue;
			}

			$config = isset( $node['config'] ) ? $node['config'] : [];

			switch ( $node['subtype'] ) {
				case 'has_role':
					if ( ! empty( $config['role'] ) ) {
						update_post_meta( $post_id, 'mailpn_distribution', 'private_role' );
						update_post_meta( $post_id, 'mailpn_distribution_role', [ $config['role'] ] );
					}
					break;

				case 'time_window':
					if ( ! empty( $config['start_time'] ) || ! empty( $config['end_time'] ) ) {
						update_post_meta( $post_id, 'mailpn_time', 'on' );
						if ( ! empty( $config['start_time'] ) ) {
							update_post_meta( $post_id, 'mailpn_time_start', $config['start_time'] );
						}
						if ( ! empty( $config['end_time'] ) ) {
							update_post_meta( $post_id, 'mailpn_time_end', $config['end_time'] );
						}
					}
					break;
			}
		}

		// Look for delay nodes.
		foreach ( $nodes as $node ) {
			if ( ! isset( $node['type'] ) || $node['type'] !== 'delay' ) {
				continue;
			}

			$config = isset( $node['config'] ) ? $node['config'] : [];

			if ( $node['subtype'] === 'wait_until' ) {
				if ( ! empty( $config['date'] ) ) {
					update_post_meta( $post_id, 'mailpn_time', 'on' );
					update_post_meta( $post_id, 'mailpn_date_start', $config['date'] );
					if ( ! empty( $config['time'] ) ) {
						update_post_meta( $post_id, 'mailpn_time_start', $config['time'] );
					}
				}
			}
		}
	}
}
