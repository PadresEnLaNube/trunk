<?php
/**
 * Define the internationalization functionality.
 *
 * Loads and defines the internationalization files for this plugin so that it is ready for translation.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Data {
	/**
	 * The main data array.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      MAILPN_Data    $data    Empty array.
	 */
	protected $data = [];

	/**
	 * Load the plugin most usefull data.
	 *
	 * @since    1.0.0
	 */
	public function mailpn_load_plugin_data() {
		$this->data['user_id'] = get_current_user_id();

		if (is_admin()) {
			$this->data['post_id'] = !empty($GLOBALS['_REQUEST']['post']) ? absint($GLOBALS['_REQUEST']['post']) : 0;
		}else{
			$this->data['post_id'] = get_the_ID();
		}

		$GLOBALS['mailpn_data'] = $this->data;
	}

	/**
	 * Flush wp rewrite rules.
	 *
	 * @since    1.0.0
	 */
	public function mailpn_flush_rewrite_rules() {
    if (get_option('mailpn_options_changed')) {
      flush_rewrite_rules();
      update_option('mailpn_options_changed', false);
    }
  }

  /**
	 * Gets the mini loader.
	 *
	 * @since    1.0.0
	 */
	public static function mailpn_loader($display = false) {
		$class = $display ? 'mailpn-display-block' : 'mailpn-display-none';
		
		ob_start();
		?>
		<div class="mailpn-waiting <?php echo esc_attr($class); ?>">
			<div class="mailpn-loader-circle-waiting">
				<div></div><div></div><div></div><div></div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

  public static function mailpn_mail_types() {
		// MAILPN_Data::mail_types();
		$mail_types = [
			'email_one_time' => __('One time email', 'mailpn'), 
			'email_periodic' => __('Periodic time email', 'mailpn'), 
			'email_published_content' => __('Published content email', 'mailpn'), 
			'email_welcome' => __('Welcome email', 'mailpn'), 
			'newsletter_welcome' => __('Newsletter welcome email', 'mailpn'), 
			'email_verify_code' => __('Account verification code', 'mailpn'), 
			'email_coded' => __('Email sent from code', 'mailpn'), 
			'email_password_reset' => __('Password reset email', 'mailpn')
		];
		
		// Add WooCommerce email types if WooCommerce is active
		if (class_exists('WooCommerce')) {
			$mail_types['email_woocommerce_purchase'] = __('Email after purchase', 'mailpn');
			$mail_types['email_woocommerce_abandoned_cart'] = __('Abandoned cart email', 'mailpn');
			// Since 1.0.164, WooCommerce buyers are a distribution
			// (recipient) choice, not a mail type: the former
			// 'woo_product_buyers' type was removed from this list.
			// Campaigns that still store that type keep sending through
			// the legacy branch in MAILPN_Mailing::mailpn_get_users_to().
		}
		
		return apply_filters('mailpn_mail_types', $mail_types);
	}

	/**
	 * Suite plugins that can originate a send recorded by MailPN.
	 *
	 * Keys are the plugin identifiers the suite itself uses (the
	 * $plugin argument of the pn_notification_event action and the
	 * prefix of the notification mail types, e.g.
	 * "pn_learning_manager_enrollment_created"). The Sendings list
	 * filters its records by this origin, stored per record in the
	 * mailpn_rec_source meta.
	 *
	 * @since 1.0.189
	 * @return array<string,string> Source key => display label.
	 */
	public static function mailpn_source_plugins() {
		return [
			'mailpn'               => __('MailPN', 'mailpn'),
			'userspn'              => __('UsersPN', 'mailpn'),
			'pn_customers_manager' => __('PN Customers Manager', 'mailpn'),
			'pn_learning_manager'  => __('PN Learning Manager', 'mailpn'),
			'pn_tasks_manager'     => __('PN Tasks Manager', 'mailpn'),
			'pn_cookies_manager'   => __('PN Cookies Manager', 'mailpn'),
			'pn_analytics'         => __('PN Analytics', 'mailpn'),
			'pn_plugins_manager'   => __('PN Plugins Manager', 'mailpn'),
			'pn_suite_pro'         => __('PN Suite Pro', 'mailpn'),
			'pn_code_bridge'       => __('PN Code Bridge', 'mailpn'),
			'pn_wph'               => __('Padres en la Nube', 'mailpn'),
		];
	}

	/**
	 * Map of plugin folder names to source keys, used to attribute a
	 * send to the suite plugin whose code triggered it.
	 *
	 * @since 1.0.189
	 * @return array<string,string> Folder name => source key.
	 */
	public static function mailpn_source_folder_map() {
		return [
			'mailpn'               => 'mailpn',
			'userspn'              => 'userspn',
			'pn-customers-manager' => 'pn_customers_manager',
			'pn-learning-manager'  => 'pn_learning_manager',
			'pn-tasks-manager'     => 'pn_tasks_manager',
			'pn-cookies-manager'   => 'pn_cookies_manager',
			'pn-analytics'         => 'pn_analytics',
			'pn-plugins-manager'   => 'pn_plugins_manager',
			'pn-suite-pro'         => 'pn_suite_pro',
			'pn-code-bridge'       => 'pn_code_bridge',
			'pn-wph'               => 'pn_wph',
		];
	}

	/**
	 * Display label for a stored source key.
	 *
	 * @since 1.0.189
	 */
	public static function mailpn_source_label($source) {
		$plugins = self::mailpn_source_plugins();
		if (isset($plugins[$source])) {
			return $plugins[$source];
		}
		return ucwords(str_replace(['_', '-'], ' ', (string) $source));
	}

	/**
	 * Derive the origin from the mail type. Suite notification sends
	 * record their type as "{plugin}_{event}", so a type that starts
	 * with a suite plugin key followed by "_" (or equals it) belongs
	 * to that plugin. Longest keys are tested first so a shorter key
	 * can never shadow a longer one.
	 *
	 * @since 1.0.189
	 */
	public static function mailpn_source_from_type($mailpn_type) {
		$mailpn_type = (string) $mailpn_type;
		if ($mailpn_type === '') {
			return '';
		}
		// Type prefixes that name a suite plugin without using its
		// full key: the Customers Manager records its funnel, form
		// and WhatsApp sends with the short "pn_cm_" prefix.
		$prefix_map = [
			'pn_cm' => 'pn_customers_manager',
		];
		foreach (array_keys(self::mailpn_source_plugins()) as $key) {
			$prefix_map[$key] = $key;
		}
		$prefixes = array_keys($prefix_map);
		usort($prefixes, function ($a, $b) {
			return strlen($b) - strlen($a);
		});
		foreach ($prefixes as $prefix) {
			if ($mailpn_type === $prefix || strpos($mailpn_type, $prefix . '_') === 0) {
				return $prefix_map[$prefix];
			}
		}
		return '';
	}

	/**
	 * Derive the origin from the X-PN-Notification header that the
	 * multichannel notification sender adds to its emails
	 * ("X-PN-Notification: {plugin}/{event}").
	 *
	 * @since 1.0.189
	 * @param array|string $headers Email headers, as array or string.
	 */
	public static function mailpn_source_from_headers($headers) {
		$header_str = is_array($headers) ? implode("\n", $headers) : (string) $headers;
		if (preg_match('/^X-PN-Notification:\s*([A-Za-z0-9._-]+)(?:\/|\s|$)/m', $header_str, $matches)) {
			// The notification bus names plugins by folder
			// ("pn-learning-manager"); the source keys use the
			// underscore form ("pn_learning_manager").
			return str_replace('-', '_', sanitize_key($matches[1]));
		}
		return '';
	}

	/**
	 * Derive the origin from the call stack: the first plugin folder
	 * found walking out of MailPN's own code is the suite plugin
	 * whose code triggered the send (direct API call or a
	 * do_shortcode() from that plugin). A non-suite plugin as the
	 * proximate external caller means the send is not attributed to
	 * the suite; when no plugin frame exists at all (core, theme,
	 * CLI), the send is MailPN's own shortcode firing, so it is
	 * attributed to MailPN.
	 *
	 * @since 1.0.189
	 */
	public static function mailpn_source_from_backtrace() {
		$plugins_dir = defined('WP_PLUGIN_DIR')
			? wp_normalize_path(WP_PLUGIN_DIR)
			: wp_normalize_path(WP_CONTENT_DIR . '/plugins');
		$map = self::mailpn_source_folder_map();
		$trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 40);
		foreach ((array) $trace as $frame) {
			if (empty($frame['file'])) {
				continue;
			}
			$file = wp_normalize_path($frame['file']);
			if (strpos($file, $plugins_dir . '/') !== 0) {
				continue;
			}
			$relative = substr($file, strlen($plugins_dir) + 1);
			$folder = strtok($relative, '/');
			if ($folder === 'mailpn') {
				// Keep walking: an outer suite caller may exist.
				continue;
			}
			if (isset($map[$folder])) {
				return $map[$folder];
			}
			// The proximate external caller is a non-suite plugin:
			// do not attribute the send to the suite.
			return '';
		}
		return 'mailpn';
	}

	/**
	 * Resolve the origin plugin of a send, in order: an explicit
	 * mailpn_source attribute passed by the caller, the notification
	 * header, the mail type prefix, and finally the calling code.
	 * Returns '' when no origin can be established; such records
	 * stay unattributed in the Sendings list.
	 *
	 * @since 1.0.189
	 * @param array        $atts    Sender attributes (may carry mailpn_source).
	 * @param string       $mailpn_type Resolved mail type of the send.
	 * @param array|string $headers Email headers of the send.
	 */
	public static function mailpn_detect_source($atts, $mailpn_type, $headers = []) {
		if (!empty($atts['mailpn_source']) && is_string($atts['mailpn_source'])) {
			$explicit = str_replace('-', '_', sanitize_key($atts['mailpn_source']));
			if ($explicit !== '') {
				return $explicit;
			}
		}
		$from_headers = self::mailpn_source_from_headers($headers);
		if ($from_headers !== '') {
			return $from_headers;
		}
		$from_type = self::mailpn_source_from_type($mailpn_type);
		if ($from_type !== '') {
			return $from_type;
		}
		return self::mailpn_source_from_backtrace();
	}
}