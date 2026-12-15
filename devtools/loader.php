<?php
/**
 * Development tools â€” Self-contained loader.
 *
 * This entire folder (devtools/) is excluded from Git and SVN so
 * it never reaches production.  Drop OpenAPI .json / .yaml files
 * next to this loader and they will appear under Tools â€º MAILPN DevTools
 * when WP_DEBUG is enabled.
 *
 * @link       https://padresenlanube.com/
 * @since      1.0.111
 * @package    MAILPN
 * @subpackage MAILPN/devtools
 * @author     Padres en la Nube
 */

if (!defined('ABSPATH')) {
	exit;
}

class MAILPN_OpenSpecs {

	private $specs_dir;

	public function __construct() {
		$this->specs_dir = MAILPN_DIR . 'devtools/';
	}

	/* ------------------------------------------------------------------ */
	/*  Admin menu                                                        */
	/* ------------------------------------------------------------------ */

	public function mailpn_openspecs_admin_menu() {
		add_submenu_page(
			'tools.php',
			__('MAILPN OpenSpecs', 'mailpn'),
			__('MAILPN OpenSpecs', 'mailpn'),
			'manage_options',
			'mailpn-openspecs',
			[$this, 'mailpn_openspecs_render_page']
		);
	}

	/* ------------------------------------------------------------------ */
	/*  Inline CSS (no external file needed)                              */
	/* ------------------------------------------------------------------ */

	public function mailpn_openspecs_enqueue_assets($hook) {
		if ($hook !== 'tools_page_mailpn-openspecs') { return; }

		$css = <<<'CSS'
.mailpn-openspecs-wrap{max-width:1400px}
.mailpn-openspecs-layout{display:flex;gap:20px;margin-top:20px}
.mailpn-openspecs-sidebar{width:280px;flex-shrink:0}
.mailpn-openspecs-main{flex:1;min-width:0}
.mailpn-openspecs-file-list{margin:0;background:#fff;border:1px solid #c3c4c7}
.mailpn-openspecs-file-list li{margin:0;border-bottom:1px solid #f0f0f1}
.mailpn-openspecs-file-list li:last-child{border-bottom:none}
.mailpn-openspecs-file-list li a{display:block;padding:10px 12px;text-decoration:none;color:#1d2327}
.mailpn-openspecs-file-list li a:hover{background:#f6f7f7}
.mailpn-openspecs-file-list li.active a{background:#2271b1;color:#fff}
.mailpn-openspecs-file-list li.active a .mailpn-openspecs-meta,
.mailpn-openspecs-file-list li.active a .mailpn-openspecs-title{color:rgba(255,255,255,.8)}
.mailpn-openspecs-meta{display:block;font-size:11px;color:#787c82;margin-top:2px}
.mailpn-openspecs-title{display:block;font-size:12px;color:#50575e;font-style:italic}
.mailpn-openspecs-actions{background:#fff;border:1px solid #c3c4c7;border-top:none;padding:12px}
.mailpn-openspecs-actions h4{margin:0 0 8px 0}
.mailpn-openspecs-actions p{margin:4px 0;font-size:12px}
.mailpn-openspecs-view-toggle{margin:15px 0;display:flex;gap:4px}
.mailpn-openspecs-version{font-size:12px;font-weight:normal;background:#dcdcde;padding:2px 8px;border-radius:3px;vertical-align:middle}
.mailpn-openspecs-endpoint{background:#fff;border:1px solid #c3c4c7;border-radius:4px;margin-bottom:15px;overflow:hidden}
.mailpn-openspecs-endpoint-header{display:flex;align-items:center;gap:10px;padding:12px 15px;background:#f6f7f7;border-bottom:1px solid #c3c4c7;flex-wrap:wrap}
.mailpn-openspecs-method{display:inline-block;padding:3px 10px;border-radius:3px;font-size:12px;font-weight:700;text-transform:uppercase;color:#fff;min-width:50px;text-align:center}
.mailpn-openspecs-method--get{background:#61affe}
.mailpn-openspecs-method--post{background:#49cc90}
.mailpn-openspecs-method--put{background:#fca130}
.mailpn-openspecs-method--delete{background:#f93e3e}
.mailpn-openspecs-method--patch{background:#50e3c2}
.mailpn-openspecs-path{font-size:14px;font-weight:600}
.mailpn-openspecs-summary{color:#50575e;font-size:13px}
.mailpn-openspecs-endpoint-body{padding:15px}
.mailpn-openspecs-tags{margin:8px 0}
.mailpn-openspecs-tag{display:inline-block;background:#e7f0f7;color:#2271b1;padding:2px 8px;border-radius:3px;font-size:12px;margin-right:4px}
.mailpn-openspecs-security{margin:8px 0}
.mailpn-openspecs-auth-badge{display:inline-block;background:#fcf0e3;color:#996800;padding:2px 8px;border-radius:3px;font-size:12px;margin-left:4px}
.mailpn-openspecs-required{display:inline-block;background:#fcf0f1;color:#d63638;padding:1px 6px;border-radius:3px;font-size:11px;font-weight:600}
.mailpn-openspecs-params-table{margin:10px 0}
.mailpn-openspecs-params-table code{background:#f0f0f1;padding:2px 5px;font-size:12px}
.mailpn-openspecs-responses{margin-top:15px}
.mailpn-openspecs-response{display:flex;align-items:center;gap:10px;padding:6px 0}
.mailpn-openspecs-status-code{display:inline-block;padding:2px 8px;border-radius:3px;font-size:12px;font-weight:700;font-family:monospace}
.mailpn-openspecs-status-code--2xx{background:#e6f9ed;color:#00824a}
.mailpn-openspecs-status-code--3xx{background:#e7f0f7;color:#2271b1}
.mailpn-openspecs-status-code--4xx{background:#fcf0e3;color:#996800}
.mailpn-openspecs-status-code--5xx{background:#fcf0f1;color:#d63638}
.mailpn-openspecs-raw{background:#fff;border:1px solid #c3c4c7;border-radius:4px}
.mailpn-openspecs-raw-actions{padding:10px 15px;border-bottom:1px solid #c3c4c7;background:#f6f7f7}
.mailpn-openspecs-raw pre{margin:0;padding:15px;overflow-x:auto;font-size:12px;line-height:1.6;max-height:700px;overflow-y:auto}
.mailpn-openspecs-schema{background:#fff;border:1px solid #c3c4c7;border-radius:4px;margin-bottom:15px;padding:15px}
.mailpn-openspecs-schema h3{margin-top:0;display:flex;align-items:center;gap:8px}
.mailpn-openspecs-schema-type{font-size:12px;font-weight:normal;background:#e7f0f7;color:#2271b1;padding:2px 8px;border-radius:3px}
.mailpn-openspecs-extension{background:#fff;border:1px solid #c3c4c7;border-radius:4px;margin-bottom:15px;padding:15px}
.mailpn-openspecs-extension h3{margin-top:0}
.mailpn-openspecs-extension pre{background:#f6f7f7;padding:12px;overflow-x:auto;font-size:12px;line-height:1.5}
.mailpn-openspecs-overview{background:#fff;border:1px solid #c3c4c7;border-radius:4px;padding:20px}
.mailpn-openspecs-howto{background:#fff;border:1px solid #c3c4c7;border-radius:4px;padding:20px;margin-top:20px}
.mailpn-openspecs-howto ol,.mailpn-openspecs-howto ul{margin-left:20px}
.mailpn-openspecs-howto code{background:#f0f0f1;padding:2px 6px}
.mailpn-openspecs-request{margin-top:15px;padding-top:15px;border-top:1px solid #f0f0f1}
.mailpn-openspecs-request h4{display:flex;align-items:center;gap:8px}
@media screen and (max-width:960px){.mailpn-openspecs-layout{flex-direction:column}.mailpn-openspecs-sidebar{width:100%}}
CSS;

		wp_register_style('mailpn-openspecs', false, [], MAILPN_VERSION);
		wp_enqueue_style('mailpn-openspecs');
		wp_add_inline_style('mailpn-openspecs', $css);
	}

	/* ------------------------------------------------------------------ */
	/*  Spec file scanner                                                 */
	/* ------------------------------------------------------------------ */

	private function get_spec_files() {
		$files = [];
		if (!is_dir($this->specs_dir)) { return $files; }
		$scan = scandir($this->specs_dir);
		if ($scan === false) { return $files; }
		foreach ($scan as $file) {
			if ($file === '.' || $file === '..' || $file === 'index.php' || $file === 'loader.php') { continue; }
			$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
			if (!in_array($ext, ['json', 'yaml', 'yml'], true)) { continue; }
			$filepath = $this->specs_dir . $file;
			$content = file_get_contents($filepath);
			if ($content === false) { continue; }
			$parsed = null;
			if ($ext === 'json') { $parsed = json_decode($content, true); }
			$files[] = [
				'filename' => $file,
				'filepath' => $filepath,
				'extension' => $ext,
				'size'      => filesize($filepath),
				'modified'  => filemtime($filepath),
				'content'   => $content,
				'parsed'    => $parsed,
			];
		}
		return $files;
	}

	/* ------------------------------------------------------------------ */
	/*  Main page                                                         */
	/* ------------------------------------------------------------------ */

	public function mailpn_openspecs_render_page() {
		if (!current_user_can('manage_options')) { return; }
		$specs = $this->get_spec_files();
		$current_spec = isset($_GET['spec']) ? sanitize_file_name($_GET['spec']) : '';
		$current_view = isset($_GET['view']) ? sanitize_key($_GET['view']) : 'visual';
		?>
		<div class="wrap mailpn-openspecs-wrap">
			<h1><?php esc_html_e('MAILPN - OpenSpecs', 'mailpn'); ?></h1>
			<p class="description"><?php esc_html_e('Development API documentation viewer. Only visible when WP_DEBUG is enabled.', 'mailpn'); ?></p>
			<?php if (empty($specs)) : ?>
				<div class="notice notice-warning"><p><?php esc_html_e('No spec files found. Add .json or .yaml files to the devtools/ directory.', 'mailpn'); ?></p></div>
				<?php $this->render_howto(); ?>
			<?php else : ?>
				<div class="mailpn-openspecs-layout">
					<div class="mailpn-openspecs-sidebar">
						<h3><?php esc_html_e('Spec Files', 'mailpn'); ?></h3>
						<ul class="mailpn-openspecs-file-list">
							<?php foreach ($specs as $spec) : ?>
								<li class="<?php echo ($current_spec === $spec['filename']) ? 'active' : ''; ?>">
									<a href="<?php echo esc_url(add_query_arg(['page' => 'mailpn-openspecs', 'spec' => $spec['filename'], 'view' => $current_view], admin_url('tools.php'))); ?>">
										<strong><?php echo esc_html($spec['filename']); ?></strong>
										<span class="mailpn-openspecs-meta"><?php echo esc_html(size_format($spec['size'])); ?> &bull; <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $spec['modified'])); ?></span>
										<?php if ($spec['parsed'] && isset($spec['parsed']['info']['title'])) : ?>
											<span class="mailpn-openspecs-title"><?php echo esc_html($spec['parsed']['info']['title']); ?></span>
										<?php endif; ?>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
						<div class="mailpn-openspecs-actions">
							<h4><?php esc_html_e('Quick Info', 'mailpn'); ?></h4>
							<p><strong><?php esc_html_e('Specs dir:', 'mailpn'); ?></strong><br><code>openspecs/</code></p>
							<p><strong><?php esc_html_e('Formats:', 'mailpn'); ?></strong><br><?php esc_html_e('JSON, YAML', 'mailpn'); ?></p>
						</div>
					</div>
					<div class="mailpn-openspecs-main">
						<?php
						if ($current_spec) {
							$selected = null;
							foreach ($specs as $spec) { if ($spec['filename'] === $current_spec) { $selected = $spec; break; } }
							if ($selected) { $this->render_spec($selected, $current_view); }
							else { echo '<div class="notice notice-error"><p>' . esc_html__('Spec file not found.', 'mailpn') . '</p></div>'; }
						} else {
							$this->render_overview($specs);
						}
						?>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  Overview                                                          */
	/* ------------------------------------------------------------------ */

	private function render_overview($specs) {
		?>
		<div class="mailpn-openspecs-overview">
			<h2><?php esc_html_e('API Specifications Overview', 'mailpn'); ?></h2>
			<p><?php esc_html_e('Select a spec file from the sidebar to view its contents, or see the summary below.', 'mailpn'); ?></p>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e('File', 'mailpn'); ?></th><th><?php esc_html_e('Title', 'mailpn'); ?></th><th><?php esc_html_e('Version', 'mailpn'); ?></th><th><?php esc_html_e('Endpoints', 'mailpn'); ?></th><th><?php esc_html_e('Schemas', 'mailpn'); ?></th><th><?php esc_html_e('Modified', 'mailpn'); ?></th></tr></thead>
				<tbody>
					<?php foreach ($specs as $spec) : ?>
						<tr>
							<td><a href="<?php echo esc_url(add_query_arg(['page' => 'mailpn-openspecs', 'spec' => $spec['filename']], admin_url('tools.php'))); ?>"><?php echo esc_html($spec['filename']); ?></a></td>
							<td><?php echo esc_html($spec['parsed']['info']['title'] ?? '-'); ?></td>
							<td><?php echo esc_html($spec['parsed']['info']['version'] ?? '-'); ?></td>
							<td><?php echo isset($spec['parsed']['paths']) ? count($spec['parsed']['paths']) : '-'; ?></td>
							<td><?php echo isset($spec['parsed']['components']['schemas']) ? count($spec['parsed']['components']['schemas']) : '-'; ?></td>
							<td><?php echo esc_html(date_i18n(get_option('date_format'), $spec['modified'])); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  Spec viewer                                                       */
	/* ------------------------------------------------------------------ */

	private function render_spec($spec, $view) {
		$base_url = add_query_arg(['page' => 'mailpn-openspecs', 'spec' => $spec['filename']], admin_url('tools.php'));
		?>
		<div class="mailpn-openspecs-viewer">
			<div class="mailpn-openspecs-viewer-header">
				<h2><?php echo esc_html($spec['parsed']['info']['title'] ?? $spec['filename']); ?>
					<?php if (isset($spec['parsed']['info']['version'])) : ?><span class="mailpn-openspecs-version">v<?php echo esc_html($spec['parsed']['info']['version']); ?></span><?php endif; ?>
				</h2>
				<?php if (isset($spec['parsed']['info']['description'])) : ?><p class="description"><?php echo esc_html($spec['parsed']['info']['description']); ?></p><?php endif; ?>
			</div>
			<div class="mailpn-openspecs-view-toggle">
				<a href="<?php echo esc_url(add_query_arg('view', 'visual', $base_url)); ?>" class="button <?php echo ($view === 'visual' || !$view) ? 'button-primary' : ''; ?>"><?php esc_html_e('Visual', 'mailpn'); ?></a>
				<a href="<?php echo esc_url(add_query_arg('view', 'raw', $base_url)); ?>" class="button <?php echo ($view === 'raw') ? 'button-primary' : ''; ?>"><?php esc_html_e('Raw', 'mailpn'); ?></a>
				<a href="<?php echo esc_url(add_query_arg('view', 'schemas', $base_url)); ?>" class="button <?php echo ($view === 'schemas') ? 'button-primary' : ''; ?>"><?php esc_html_e('Schemas', 'mailpn'); ?></a>
				<a href="<?php echo esc_url(add_query_arg('view', 'extensions', $base_url)); ?>" class="button <?php echo ($view === 'extensions') ? 'button-primary' : ''; ?>"><?php esc_html_e('Extensions', 'mailpn'); ?></a>
			</div>
			<?php
			switch ($view) {
				case 'raw': $this->render_raw_view($spec); break;
				case 'schemas': $this->render_schemas_view($spec); break;
				case 'extensions': $this->render_extensions_view($spec); break;
				default: $this->render_visual_view($spec); break;
			}
			?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  Visual view                                                       */
	/* ------------------------------------------------------------------ */

	private function render_visual_view($spec) {
		if (!$spec['parsed'] || empty($spec['parsed']['paths'])) {
			echo '<div class="notice notice-info"><p>' . esc_html__('No endpoints defined in this spec.', 'mailpn') . '</p></div>';
			return;
		}
		$paths = $spec['parsed']['paths'];
		?>
		<div class="mailpn-openspecs-endpoints">
			<?php foreach ($paths as $path => $methods) : ?>
				<?php foreach ($methods as $method => $details) : ?>
					<div class="mailpn-openspecs-endpoint">
						<div class="mailpn-openspecs-endpoint-header">
							<span class="mailpn-openspecs-method mailpn-openspecs-method--<?php echo esc_attr(strtolower($method)); ?>"><?php echo esc_html(strtoupper($method)); ?></span>
							<code class="mailpn-openspecs-path"><?php echo esc_html($path); ?></code>
							<?php if (isset($details['summary'])) : ?><span class="mailpn-openspecs-summary"><?php echo esc_html($details['summary']); ?></span><?php endif; ?>
						</div>
						<div class="mailpn-openspecs-endpoint-body">
							<?php if (isset($details['description'])) : ?><p><?php echo esc_html($details['description']); ?></p><?php endif; ?>
							<?php if (isset($details['tags'])) : ?><div class="mailpn-openspecs-tags"><?php foreach ($details['tags'] as $tag) : ?><span class="mailpn-openspecs-tag"><?php echo esc_html($tag); ?></span><?php endforeach; ?></div><?php endif; ?>
							<?php if (isset($details['security'])) : ?><div class="mailpn-openspecs-security"><strong><?php esc_html_e('Auth:', 'mailpn'); ?></strong><?php foreach ($details['security'] as $sec) : ?><?php foreach (array_keys($sec) as $scheme) : ?><span class="mailpn-openspecs-auth-badge"><?php echo esc_html($scheme); ?></span><?php endforeach; ?><?php endforeach; ?></div><?php endif; ?>
							<?php $this->render_request_body($details); ?>
							<?php $this->render_responses($details); ?>
						</div>
					</div>
				<?php endforeach; ?>
			<?php endforeach; ?>
		</div>
		<?php
	}

	private function render_request_body($details) {
		if (!isset($details['requestBody']['content'])) { return; }
		?>
		<div class="mailpn-openspecs-request">
			<h4><?php esc_html_e('Request Body', 'mailpn'); ?><?php if (!empty($details['requestBody']['required'])) : ?> <span class="mailpn-openspecs-required"><?php esc_html_e('required', 'mailpn'); ?></span><?php endif; ?></h4>
			<?php foreach ($details['requestBody']['content'] as $content_type => $content) : ?>
				<p><code><?php echo esc_html($content_type); ?></code></p>
				<?php if (isset($content['schema']['properties'])) : ?>
					<table class="widefat striped mailpn-openspecs-params-table">
						<thead><tr><th><?php esc_html_e('Parameter', 'mailpn'); ?></th><th><?php esc_html_e('Type', 'mailpn'); ?></th><th><?php esc_html_e('Required', 'mailpn'); ?></th><th><?php esc_html_e('Description', 'mailpn'); ?></th></tr></thead>
						<tbody>
							<?php $required_fields = $content['schema']['required'] ?? [];
							foreach ($content['schema']['properties'] as $prop_name => $prop) :
								$is_ref = isset($prop['$ref']); $type = $is_ref ? $this->ref_to_name($prop['$ref']) : ($prop['type'] ?? 'mixed');
								if (isset($prop['items']['$ref'])) { $type = 'array&lt;' . $this->ref_to_name($prop['items']['$ref']) . '&gt;'; } ?>
								<tr><td><code><?php echo esc_html($prop_name); ?></code></td><td><?php echo wp_kses($type, ['&lt;' => [], '&gt;' => []]); ?></td><td><?php echo in_array($prop_name, $required_fields, true) ? '<span class="mailpn-openspecs-required">yes</span>' : 'no'; ?></td><td><?php echo esc_html($prop['description'] ?? ''); ?></td></tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<?php
	}

	private function render_responses($details) {
		if (!isset($details['responses'])) { return; }
		?>
		<div class="mailpn-openspecs-responses">
			<h4><?php esc_html_e('Responses', 'mailpn'); ?></h4>
			<?php foreach ($details['responses'] as $code => $response) : ?>
				<div class="mailpn-openspecs-response">
					<span class="mailpn-openspecs-status-code mailpn-openspecs-status-code--<?php echo esc_attr(substr((string)$code, 0, 1)); ?>xx"><?php echo esc_html($code); ?></span>
					<span><?php echo esc_html($response['description'] ?? ''); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  Raw view                                                          */
	/* ------------------------------------------------------------------ */

	private function render_raw_view($spec) {
		$content = $spec['content'];
		if ($spec['extension'] === 'json' && $spec['parsed']) {
			$content = wp_json_encode($spec['parsed'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
		}
		?>
		<div class="mailpn-openspecs-raw">
			<div class="mailpn-openspecs-raw-actions">
				<button type="button" class="button" onclick="navigator.clipboard.writeText(document.getElementById('mailpn-openspecs-raw-content').textContent).then(function(){alert('Copied!')})"><?php esc_html_e('Copy to clipboard', 'mailpn'); ?></button>
			</div>
			<pre id="mailpn-openspecs-raw-content"><code><?php echo esc_html($content); ?></code></pre>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  Schemas view                                                      */
	/* ------------------------------------------------------------------ */

	private function render_schemas_view($spec) {
		$schemas = $spec['parsed']['components']['schemas'] ?? [];
		if (empty($schemas)) {
			echo '<div class="notice notice-info"><p>' . esc_html__('No schemas defined in this spec.', 'mailpn') . '</p></div>';
			return;
		}
		?>
		<div class="mailpn-openspecs-schemas">
			<?php foreach ($schemas as $name => $schema) : ?>
				<div class="mailpn-openspecs-schema" id="schema-<?php echo esc_attr(sanitize_title($name)); ?>">
					<h3><?php echo esc_html($name); ?> <span class="mailpn-openspecs-schema-type"><?php echo esc_html($schema['type'] ?? 'object'); ?></span></h3>
					<?php if (isset($schema['description'])) : ?><p class="description"><?php echo esc_html($schema['description']); ?></p><?php endif; ?>
					<?php if (isset($schema['properties'])) : ?>
						<table class="widefat striped mailpn-openspecs-params-table">
							<thead><tr><th><?php esc_html_e('Property', 'mailpn'); ?></th><th><?php esc_html_e('Type', 'mailpn'); ?></th><th><?php esc_html_e('Description', 'mailpn'); ?></th></tr></thead>
							<tbody>
								<?php foreach ($schema['properties'] as $prop_name => $prop) : ?>
									<tr>
										<td><code><?php echo esc_html($prop_name); ?></code></td>
										<td><?php
											if (isset($prop['$ref'])) {
												echo '<a href="#schema-' . esc_attr(sanitize_title($this->ref_to_name($prop['$ref']))) . '">' . esc_html($this->ref_to_name($prop['$ref'])) . '</a>';
											} elseif (isset($prop['type'])) {
												echo esc_html($prop['type']);
												if (isset($prop['format'])) { echo ' <em>(' . esc_html($prop['format']) . ')</em>'; }
												if (isset($prop['enum'])) { echo '<br><small>' . esc_html(implode(' | ', $prop['enum'])) . '</small>'; }
											}
										?></td>
										<td><?php echo esc_html($prop['description'] ?? ''); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  Extensions view                                                   */
	/* ------------------------------------------------------------------ */

	private function render_extensions_view($spec) {
		if (!$spec['parsed']) { return; }
		$extensions = [];
		foreach ($spec['parsed'] as $key => $value) {
			if (strpos($key, 'x-') === 0) { $extensions[$key] = $value; }
		}
		if (empty($extensions)) {
			echo '<div class="notice notice-info"><p>' . esc_html__('No custom extensions (x-*) found in this spec.', 'mailpn') . '</p></div>';
			return;
		}
		?>
		<div class="mailpn-openspecs-extensions">
			<?php foreach ($extensions as $ext_key => $ext_value) : ?>
				<div class="mailpn-openspecs-extension">
					<h3><?php echo esc_html($this->format_extension_name($ext_key)); ?></h3>
					<?php if ($ext_key === 'x-mailpn-shortcodes' && is_array($ext_value)) : ?>
						<table class="widefat striped">
							<thead><tr><th><?php esc_html_e('Shortcode', 'mailpn'); ?></th><th><?php esc_html_e('Description', 'mailpn'); ?></th><th><?php esc_html_e('Class', 'mailpn'); ?></th><th><?php esc_html_e('Method', 'mailpn'); ?></th></tr></thead>
							<tbody><?php foreach ($ext_value as $sc_name => $sc_data) : ?><tr><td><code>[<?php echo esc_html($sc_name); ?>]</code></td><td><?php echo esc_html($sc_data['description'] ?? ''); ?></td><td><code><?php echo esc_html($sc_data['class'] ?? ''); ?></code></td><td><code><?php echo esc_html($sc_data['method'] ?? ''); ?></code></td></tr><?php endforeach; ?></tbody>
						</table>
					<?php elseif ($ext_key === 'x-mailpn-custom-post-types' && is_array($ext_value)) : ?>
						<table class="widefat striped">
							<thead><tr><th><?php esc_html_e('Post Type', 'mailpn'); ?></th><th><?php esc_html_e('Label', 'mailpn'); ?></th><th><?php esc_html_e('Supports', 'mailpn'); ?></th><th><?php esc_html_e('Archive', 'mailpn'); ?></th><th><?php esc_html_e('Taxonomies', 'mailpn'); ?></th></tr></thead>
							<tbody><?php foreach ($ext_value as $cpt_name => $cpt_data) : ?><tr><td><code><?php echo esc_html($cpt_name); ?></code></td><td><?php echo esc_html($cpt_data['label'] ?? ''); ?></td><td><?php echo esc_html(implode(', ', $cpt_data['supports'] ?? [])); ?></td><td><?php echo !empty($cpt_data['has_archive']) ? 'Yes' : 'No'; ?></td><td><?php echo esc_html(implode(', ', $cpt_data['taxonomies'] ?? [])); ?></td></tr><?php endforeach; ?></tbody>
						</table>
					<?php else : ?>
						<pre><code><?php echo esc_html(wp_json_encode($ext_value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); ?></code></pre>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  How-to                                                            */
	/* ------------------------------------------------------------------ */

	private function render_howto() {
		?>
		<div class="mailpn-openspecs-howto">
			<h2><?php esc_html_e('How to use OpenSpecs', 'mailpn'); ?></h2>
			<ol>
				<li><?php esc_html_e('Create the devtools/ directory in the plugin root.', 'mailpn'); ?></li>
				<li><?php esc_html_e('Add OpenAPI 3.0 specification files in .json or .yaml format.', 'mailpn'); ?></li>
				<li><?php esc_html_e('Make sure WP_DEBUG is set to true in wp-config.php.', 'mailpn'); ?></li>
				<li><?php esc_html_e('Visit this page to browse your API specifications.', 'mailpn'); ?></li>
			</ol>
			<h3><?php esc_html_e('Supported custom extensions', 'mailpn'); ?></h3>
			<ul>
				<li><code>x-mailpn-shortcodes</code> - <?php esc_html_e('Document plugin shortcodes', 'mailpn'); ?></li>
				<li><code>x-mailpn-custom-post-types</code> - <?php esc_html_e('Document custom post types', 'mailpn'); ?></li>
				<li><code>x-mailpn-hooks</code> - <?php esc_html_e('Document action/filter hooks', 'mailpn'); ?></li>
			</ul>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  Helpers                                                           */
	/* ------------------------------------------------------------------ */

	private function ref_to_name($ref) {
		$parts = explode('/', $ref);
		return end($parts);
	}

	private function format_extension_name($key) {
		$name = str_replace(['x-mailpn-', 'x-'], '', $key);
		$name = str_replace('-', ' ', $name);
		return ucwords($name);
	}
}

/* ====================================================================== */
/*  Auto-register hooks â€” no external wiring needed                       */
/* ====================================================================== */
$_mailpn_devtools = new MAILPN_OpenSpecs();
add_action('admin_menu', [$_mailpn_devtools, 'mailpn_openspecs_admin_menu']);
add_action('admin_enqueue_scripts', [$_mailpn_devtools, 'mailpn_openspecs_enqueue_assets']);
unset($_mailpn_devtools);

