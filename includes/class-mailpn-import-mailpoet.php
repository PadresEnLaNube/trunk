<?php
/**
 * MailPoet Import functionality.
 *
 * Handles reading data from the local MailPoet plugin
 * and importing subscribers and newsletters into MailPN.
 *
 * MailPoet is a WordPress plugin (not a SaaS), so all data is
 * accessed through its PHP API (\MailPoet\API\API::MP('v1'))
 * or direct database queries for newsletters.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MAILPN_Import_MailPoet {

	/**
	 * Check if the MailPoet plugin is active and its API is available.
	 *
	 * @return bool
	 */
	public static function is_available() {
		return class_exists( '\MailPoet\API\API' );
	}

	/**
	 * Get the MailPoet API instance.
	 *
	 * @return object|WP_Error MailPoet API v1 instance or WP_Error.
	 */
	public static function get_api() {
		if ( ! self::is_available() ) {
			return new WP_Error( 'mp_not_active', __( 'MailPoet plugin is not active.', 'mailpn' ) );
		}

		try {
			return \MailPoet\API\API::MP( 'v1' );
		} catch ( \Exception $e ) {
			return new WP_Error( 'mp_api_error', $e->getMessage() );
		}
	}

	/**
	 * Test the connection (check if MailPoet is active and responsive).
	 *
	 * @return array { success: bool, message: string }
	 */
	public static function test_connection() {
		$api = self::get_api();

		if ( is_wp_error( $api ) ) {
			return [
				'success' => false,
				'message' => $api->get_error_message(),
			];
		}

		try {
			$lists = $api->getLists();
			return [
				'success' => true,
				'message' => __( 'Connection successful.', 'mailpn' ),
			];
		} catch ( \Exception $e ) {
			return [
				'success' => false,
				'message' => $e->getMessage(),
			];
		}
	}

	/**
	 * Fetch all lists from MailPoet.
	 *
	 * @return array|WP_Error List of lists.
	 */
	public static function fetch_lists() {
		$api = self::get_api();

		if ( is_wp_error( $api ) ) {
			return $api;
		}

		try {
			$lists = $api->getLists();
			return is_array( $lists ) ? $lists : [];
		} catch ( \Exception $e ) {
			return new WP_Error( 'mp_api_error', $e->getMessage() );
		}
	}

	/**
	 * Fetch subscribers from MailPoet with pagination.
	 *
	 * @param int $offset Pagination offset.
	 * @param int $limit  Number of subscribers to fetch.
	 * @return array|WP_Error { contacts: array, total: int }
	 */
	public static function fetch_subscribers( $offset = 0, $limit = 50 ) {
		$api = self::get_api();

		if ( is_wp_error( $api ) ) {
			return $api;
		}

		try {
			$total       = $api->getSubscribersCount( [ 'status' => 'subscribed' ] );
			$subscribers = $api->getSubscribers( [ 'status' => 'subscribed' ], $limit, $offset );

			return [
				'contacts' => is_array( $subscribers ) ? $subscribers : [],
				'total'    => intval( $total ),
			];
		} catch ( \Exception $e ) {
			return new WP_Error( 'mp_api_error', $e->getMessage() );
		}
	}

	/**
	 * Fetch all tags from MailPoet.
	 *
	 * @return array List of tag objects with id and tag (name).
	 */
	public static function fetch_tags() {
		$api = self::get_api();

		if ( is_wp_error( $api ) ) {
			return [];
		}

		try {
			$tags   = $api->getTags();
			$result = [];

			if ( is_array( $tags ) ) {
				foreach ( $tags as $tag ) {
					$result[] = [
						'id'  => isset( $tag['id'] ) ? $tag['id'] : '',
						'tag' => isset( $tag['name'] ) ? $tag['name'] : '',
					];
				}
			}

			return $result;
		} catch ( \Exception $e ) {
			return [];
		}
	}

	/**
	 * Get tags for a specific subscriber.
	 *
	 * @param array $subscriber MailPoet subscriber data (must contain 'tags' key).
	 * @return array List of tag name strings.
	 */
	public static function get_subscriber_tags( $subscriber ) {
		if ( empty( $subscriber['tags'] ) || ! is_array( $subscriber['tags'] ) ) {
			return [];
		}

		$tag_names = [];
		foreach ( $subscriber['tags'] as $tag ) {
			if ( isset( $tag['name'] ) && ! empty( $tag['name'] ) ) {
				$tag_names[] = $tag['name'];
			}
		}

		return $tag_names;
	}

	/**
	 * Get list IDs for a specific subscriber.
	 *
	 * @param array $subscriber MailPoet subscriber data (must contain 'subscriptions' key).
	 * @return array List of MailPoet list ID strings.
	 */
	public static function get_subscriber_lists( $subscriber ) {
		if ( empty( $subscriber['subscriptions'] ) || ! is_array( $subscriber['subscriptions'] ) ) {
			return [];
		}

		$list_ids = [];
		foreach ( $subscriber['subscriptions'] as $sub ) {
			if ( isset( $sub['segment_id'] ) && ( ! isset( $sub['status'] ) || $sub['status'] === 'subscribed' ) ) {
				$list_ids[] = $sub['segment_id'];
			}
		}

		return $list_ids;
	}

	/**
	 * Fetch newsletters (campaigns) from MailPoet via direct DB query.
	 *
	 * The public MailPoet API does not expose newsletters, so we query
	 * the mailpoet_newsletters table directly.
	 *
	 * @param int $offset Pagination offset.
	 * @param int $limit  Number of newsletters to fetch.
	 * @return array|WP_Error { campaigns: array, total: int }
	 */
	public static function fetch_newsletters( $offset = 0, $limit = 10 ) {
		if ( ! self::is_available() ) {
			return new WP_Error( 'mp_not_active', __( 'MailPoet plugin is not active.', 'mailpn' ) );
		}

		global $wpdb;

		$table = $wpdb->prefix . 'mailpoet_newsletters';

		// Check if the table exists
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$table_exists = $wpdb->get_var(
			$wpdb->prepare( 'SHOW TABLES LIKE %s', $table )
		);

		if ( ! $table_exists ) {
			return new WP_Error( 'mp_table_missing', __( 'MailPoet newsletters table not found.', 'mailpn' ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM `{$table}` WHERE `type` = 'standard' AND `deleted_at` IS NULL"
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$newsletters = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT `id`, `subject`, `body`, `status`, `created_at`, `sent_at`
				FROM `{$table}`
				WHERE `type` = 'standard' AND `deleted_at` IS NULL
				ORDER BY `created_at` DESC
				LIMIT %d OFFSET %d",
				absint( $limit ),
				absint( $offset )
			),
			ARRAY_A
		);

		if ( null === $newsletters ) {
			$newsletters = [];
		}

		return [
			'campaigns' => $newsletters,
			'total'     => $total,
		];
	}

	/**
	 * Extract HTML content from a MailPoet newsletter body JSON.
	 *
	 * MailPoet stores the newsletter body as a JSON structure. The rendered
	 * HTML may be available in a serialized/rendered form, or we extract text
	 * content blocks from the JSON.
	 *
	 * @param array $newsletter MailPoet newsletter row from DB.
	 * @return string HTML content.
	 */
	public static function get_newsletter_html( $newsletter ) {
		if ( empty( $newsletter['body'] ) ) {
			return '';
		}

		$body = $newsletter['body'];

		// Body is stored as JSON
		if ( is_string( $body ) ) {
			$decoded = json_decode( $body, true );
			if ( json_last_error() === JSON_ERROR_NONE && is_array( $decoded ) ) {
				$body = $decoded;
			} else {
				// If it's raw HTML string, return it directly
				return $body;
			}
		}

		// Try to find rendered HTML in the globalStyles or content structure
		$html_parts = [];
		self::extract_text_blocks( $body, $html_parts );

		if ( ! empty( $html_parts ) ) {
			return implode( "\n", $html_parts );
		}

		return '';
	}

	/**
	 * Recursively extract text/html content blocks from MailPoet body JSON.
	 *
	 * @param array $data       Body structure to traverse.
	 * @param array &$html_parts Collected HTML strings.
	 */
	private static function extract_text_blocks( $data, &$html_parts ) {
		if ( ! is_array( $data ) ) {
			return;
		}

		if ( isset( $data['type'] ) && $data['type'] === 'text' && isset( $data['text'] ) ) {
			$html_parts[] = $data['text'];
			return;
		}

		if ( isset( $data['type'] ) && $data['type'] === 'image' && isset( $data['src'] ) ) {
			$alt = isset( $data['alt'] ) ? esc_attr( $data['alt'] ) : '';
			$html_parts[] = '<img src="' . esc_url( $data['src'] ) . '" alt="' . $alt . '" />';
			return;
		}

		if ( isset( $data['type'] ) && $data['type'] === 'button' && isset( $data['text'] ) ) {
			$url = isset( $data['url'] ) ? esc_url( $data['url'] ) : '#';
			$html_parts[] = '<a href="' . $url . '">' . wp_kses_post( $data['text'] ) . '</a>';
			return;
		}

		// Recurse into nested structures
		foreach ( $data as $key => $value ) {
			if ( is_array( $value ) ) {
				self::extract_text_blocks( $value, $html_parts );
			}
		}
	}

	/**
	 * Import a single MailPoet subscriber into WordPress.
	 *
	 * Creates or updates the user and sets newsletter meta.
	 *
	 * @param array $subscriber           MailPoet subscriber data.
	 * @param array $list_mapping         Mapping of MP list IDs to WP roles.
	 * @param array $tag_mapping          Reserved for future use.
	 * @param bool  $enable_notifications Whether to enable notifications.
	 * @param array $mp_lists             MailPoet list IDs the subscriber belongs to.
	 * @param array $mp_tags              Tag name strings.
	 * @return array { status: 'created'|'updated'|'skipped'|'error', message: string }
	 */
	public static function import_contact( $subscriber, $list_mapping = [], $tag_mapping = [], $enable_notifications = false, $mp_lists = [], $mp_tags = [] ) {
		$email = isset( $subscriber['email'] ) ? sanitize_email( $subscriber['email'] ) : '';

		if ( empty( $email ) || ! is_email( $email ) ) {
			return [
				'status'  => 'skipped',
				'message' => __( 'Invalid email address.', 'mailpn' ),
			];
		}

		if ( MAILPN_Suppression::is_suppressed( $email ) ) {
			return [
				'status'  => 'skipped',
				'message' => __( 'Email address is on the suppression list.', 'mailpn' ),
			];
		}

		$first_name = isset( $subscriber['first_name'] ) ? sanitize_text_field( $subscriber['first_name'] ) : '';
		$last_name  = isset( $subscriber['last_name'] ) ? sanitize_text_field( $subscriber['last_name'] ) : '';

		// Extract external updated timestamp for fast skip comparison
		$external_updated = isset( $subscriber['updated_at'] ) ? sanitize_text_field( $subscriber['updated_at'] ) : '';

		$existing_user_id = email_exists( $email );

		if ( $existing_user_id ) {
			// Fast skip: compare external updated timestamp with stored value
			if ( ! empty( $external_updated ) ) {
				$stored_updated = get_user_meta( $existing_user_id, 'mailpn_import_external_updated', true );
				if ( $stored_updated === $external_updated ) {
					return [
						'status'  => 'skipped',
						'message' => sprintf(
							/* translators: %s: user email address */
							__( 'Skipped existing user (no changes): %s', 'mailpn' ),
							$email
						),
					];
				}
			}

			// Check if anything actually needs updating
			$needs_update    = false;
			$current_active  = get_user_meta( $existing_user_id, 'userspn_newsletter_active', true );
			$current_source  = get_user_meta( $existing_user_id, 'mailpn_import_source', true );
			$current_notif   = get_user_meta( $existing_user_id, 'userspn_notifications', true );

			if ( ! $current_active ) {
				$needs_update = true;
			}
			if ( $current_source !== 'mailpoet' ) {
				$needs_update = true;
			}
			if ( $enable_notifications && $current_notif !== 'on' ) {
				$needs_update = true;
			}

			if ( ! $needs_update ) {
				$existing_lists = get_user_meta( $existing_user_id, 'mailpn_user_list' );
				foreach ( $mp_lists as $mp_list_id ) {
					$list_post_id = self::get_or_create_list_for_mp_id( absint( $mp_list_id ) );
					if ( $list_post_id && ! in_array( $list_post_id, $existing_lists, false ) ) {
						$needs_update = true;
						break;
					}
				}
			}

			if ( ! $needs_update ) {
				$existing_tags = get_user_meta( $existing_user_id, 'mailpn_user_tag' );
				foreach ( $mp_tags as $tag ) {
					$tag = sanitize_text_field( $tag );
					if ( ! empty( $tag ) && ! in_array( $tag, $existing_tags, true ) ) {
						$needs_update = true;
						break;
					}
				}
			}

			if ( ! $needs_update ) {
				// Store external timestamp so next import skips fast
				if ( ! empty( $external_updated ) ) {
					update_user_meta( $existing_user_id, 'mailpn_import_external_updated', $external_updated );
				}
				return [
					'status'  => 'skipped',
					'message' => sprintf(
						/* translators: %s: user email address */
						__( 'Skipped existing user (no changes): %s', 'mailpn' ),
						$email
					),
				];
			}

			update_user_meta( $existing_user_id, 'userspn_newsletter_active', true );
			if ( $enable_notifications ) {
				update_user_meta( $existing_user_id, 'userspn_notifications', 'on' );
			}
			update_user_meta( $existing_user_id, 'mailpn_import_source', 'mailpoet' );
			update_user_meta( $existing_user_id, 'mailpn_import_date', time() );
			if ( ! empty( $external_updated ) ) {
				update_user_meta( $existing_user_id, 'mailpn_import_external_updated', $external_updated );
			}

			self::assign_lists_and_tags( $existing_user_id, $mp_lists, $mp_tags );

			return [
				'status'  => 'updated',
				'message' => sprintf(
					/* translators: %s: user email address */
					__( 'Updated existing user: %s', 'mailpn' ),
					$email
				),
			];
		}

		// Determine role from list mapping
		$role = 'subscriber';
		if ( ! empty( $list_mapping ) ) {
			foreach ( $list_mapping as $mapped_role ) {
				if ( ! empty( $mapped_role ) && wp_roles()->is_role( $mapped_role ) ) {
					$role = $mapped_role;
					break;
				}
			}
		}

		// Create new user
		$username = sanitize_user( strstr( $email, '@', true ), true );
		if ( empty( $username ) || username_exists( $username ) ) {
			$username = sanitize_user( $email, true );
		}
		if ( username_exists( $username ) ) {
			$username = $username . '_' . wp_rand( 100, 999 );
		}

		$password = wp_generate_password( 24, true, true );
		$user_id  = wp_create_user( $username, $password, $email );

		if ( is_wp_error( $user_id ) ) {
			return [
				'status'  => 'error',
				'message' => $user_id->get_error_message(),
			];
		}

		wp_update_user( [
			'ID'         => $user_id,
			'first_name' => $first_name,
			'last_name'  => $last_name,
			'role'       => $role,
		] );

		update_user_meta( $user_id, 'userspn_newsletter_active', true );
		if ( $enable_notifications ) {
			update_user_meta( $user_id, 'userspn_notifications', 'on' );
		}
		update_user_meta( $user_id, 'mailpn_import_source', 'mailpoet' );
		update_user_meta( $user_id, 'mailpn_import_date', time() );
		if ( ! empty( $external_updated ) ) {
			update_user_meta( $user_id, 'mailpn_import_external_updated', $external_updated );
		}

		self::assign_lists_and_tags( $user_id, $mp_lists, $mp_tags );

		if ( class_exists( 'PN_Customers_Manager' ) ) {
			/**
			 * Action fired after a contact is imported from MailPoet.
			 *
			 * @param int   $user_id    The new WordPress user ID.
			 * @param array $subscriber The original MailPoet subscriber data.
			 */
			do_action( 'mailpn_contact_imported', $user_id, $subscriber );
		}

		return [
			'status'  => 'created',
			'message' => sprintf(
				/* translators: %s: user email address */
				__( 'Created new user: %s', 'mailpn' ),
				$email
			),
		];
	}

	/**
	 * Assign a user to distribution lists and tags.
	 *
	 * @param int   $user_id  WordPress user ID.
	 * @param array $mp_lists MailPoet list IDs.
	 * @param array $mp_tags  Tag name strings.
	 */
	private static function assign_lists_and_tags( $user_id, $mp_lists = [], $mp_tags = [] ) {
		foreach ( $mp_lists as $mp_list_id ) {
			$list_post_id = self::get_or_create_list_for_mp_id( absint( $mp_list_id ) );
			if ( $list_post_id ) {
				$existing = get_user_meta( $user_id, 'mailpn_user_list' );
				if ( ! in_array( $list_post_id, $existing, false ) ) {
					add_user_meta( $user_id, 'mailpn_user_list', $list_post_id );
				}
			}
		}
		foreach ( $mp_tags as $tag ) {
			$tag = sanitize_text_field( $tag );
			if ( empty( $tag ) ) {
				continue;
			}
			$existing_tags = get_user_meta( $user_id, 'mailpn_user_tag' );
			if ( ! in_array( $tag, $existing_tags, true ) ) {
				add_user_meta( $user_id, 'mailpn_user_tag', $tag );
			}
		}
	}

	/**
	 * Get or create a mailpn_list post for a MailPoet list ID.
	 *
	 * @param int    $mp_list_id MailPoet list ID.
	 * @param string $name       Optional list name for creation.
	 * @return int|false Post ID or false on failure.
	 */
	public static function get_or_create_list_for_mp_id( $mp_list_id, $name = '' ) {
		$existing = get_posts( [
			'post_type'   => 'mailpn_list',
			'meta_key'    => 'mailpn_list_mp_id',
			'meta_value'  => $mp_list_id,
			'numberposts' => 1,
			'post_status' => 'publish',
			'fields'      => 'ids',
		] );

		if ( ! empty( $existing ) ) {
			return $existing[0];
		}

		if ( empty( $name ) ) {
			/* translators: %d: MailPoet list ID */
			$name = sprintf( __( 'MP List #%d', 'mailpn' ), $mp_list_id );
		}

		$post_id = wp_insert_post( [
			'post_type'   => 'mailpn_list',
			'post_status' => 'publish',
			'post_title'  => sanitize_text_field( $name ),
		], true );

		if ( is_wp_error( $post_id ) ) {
			return false;
		}

		update_post_meta( $post_id, 'mailpn_list_source', 'mailpoet' );
		update_post_meta( $post_id, 'mailpn_list_mp_id', $mp_list_id );
		update_post_meta( $post_id, 'mailpn_list_created', time() );

		return $post_id;
	}

	/**
	 * Import a MailPoet newsletter as a mailpn_mail draft template.
	 *
	 * @param array  $newsletter MailPoet newsletter DB row.
	 * @param string $html       Newsletter HTML content.
	 * @return array { status: 'created'|'skipped'|'error', message: string, post_id: int }
	 */
	public static function import_campaign_as_template( $newsletter, $html ) {
		$mp_id = isset( $newsletter['id'] ) ? absint( $newsletter['id'] ) : 0;
		$name  = isset( $newsletter['subject'] ) ? sanitize_text_field( $newsletter['subject'] ) : '';

		if ( empty( $name ) ) {
			$name = __( 'Imported Newsletter', 'mailpn' );
		}

		if ( empty( $mp_id ) ) {
			return [
				'status'  => 'error',
				'message' => __( 'Newsletter has no ID.', 'mailpn' ),
				'post_id' => 0,
			];
		}

		// Check for existing import
		$existing = get_posts( [
			'post_type'   => 'mailpn_mail',
			'meta_key'    => 'mailpn_import_mp_id',
			'meta_value'  => $mp_id,
			'numberposts' => 1,
			'post_status' => 'any',
			'fields'      => 'ids',
		] );

		if ( ! empty( $existing ) ) {
			return [
				'status'  => 'skipped',
				'message' => sprintf(
					/* translators: %s: newsletter subject */
					__( 'Newsletter already imported: %s', 'mailpn' ),
					$name
				),
				'post_id' => $existing[0],
			];
		}

		$safe_html = wp_kses_post( $html );

		$post_content = '<!-- wp:html -->' . "\n" . $safe_html . "\n" . '<!-- /wp:html -->';

		$post_id = wp_insert_post( [
			'post_type'    => 'mailpn_mail',
			'post_status'  => 'draft',
			'post_title'   => $name,
			'post_content' => $post_content,
		], true );

		if ( is_wp_error( $post_id ) ) {
			return [
				'status'  => 'error',
				'message' => $post_id->get_error_message(),
				'post_id' => 0,
			];
		}

		update_post_meta( $post_id, 'mailpn_type', 'email_one_time' );
		update_post_meta( $post_id, 'mailpn_distribution', 'public' );
		if ( isset( $newsletter['subject'] ) && '' !== trim( (string) $newsletter['subject'] ) ) {
			update_post_meta( $post_id, 'mailpn_subject', sanitize_text_field( $newsletter['subject'] ) );
		}
		update_post_meta( $post_id, 'mailpn_import_source', 'mailpoet' );
		update_post_meta( $post_id, 'mailpn_import_mp_id', $mp_id );

		return [
			'status'  => 'created',
			'message' => sprintf(
				/* translators: %s: newsletter subject */
				__( 'Imported newsletter: %s', 'mailpn' ),
				$name
			),
			'post_id' => $post_id,
		];
	}
}
