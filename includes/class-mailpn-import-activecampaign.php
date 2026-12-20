<?php
/**
 * ActiveCampaign Import functionality.
 *
 * Handles communication with the ActiveCampaign API v3
 * and importing contacts and campaigns into MailPN.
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

class MAILPN_Import_ActiveCampaign {

	/**
	 * Make an authenticated request to the ActiveCampaign API v3.
	 *
	 * @param string $endpoint API endpoint (e.g. '/api/3/contacts').
	 * @param string $api_url  Account API URL.
	 * @param string $api_key  Account API key.
	 * @return array|WP_Error Decoded response body or WP_Error on failure.
	 */
	public static function api_request( $endpoint, $api_url, $api_key ) {
		// Never send the API key to a non-ActiveCampaign host: the account
		// URL is a free-text setting, so validate scheme and host first.
		$host = wp_parse_url( $api_url, PHP_URL_HOST );
		$scheme = wp_parse_url( $api_url, PHP_URL_SCHEME );
		$host_valid = is_string( $host ) && (
			preg_match( '/\.activecampaign\.com$/', $host )
			|| preg_match( '/\.api-[a-z0-9-]+\.com$/', $host )
		);
		if ( 'https' !== $scheme || ! $host_valid ) {
			return new WP_Error( 'ac_api_error', __( 'Invalid ActiveCampaign API URL.', 'mailpn' ) );
		}

		$url = trailingslashit( $api_url ) . ltrim( $endpoint, '/' );

		$response = wp_remote_get( $url, [
			'timeout' => 30,
			'headers' => [
				'Api-Token' => $api_key,
				'Accept'    => 'application/json',
			],
		] );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( $code < 200 || $code >= 300 ) {
			$message = isset( $data['message'] ) ? $data['message'] : '';
			return new WP_Error(
				'ac_api_error',
				/* translators: %1$d: HTTP status code, %2$s: error message */
				sprintf( __( 'ActiveCampaign API error %1$d: %2$s', 'mailpn' ), $code, $message )
			);
		}

		if ( null === $data ) {
			return new WP_Error( 'ac_api_parse_error', __( 'Could not parse ActiveCampaign API response.', 'mailpn' ) );
		}

		return $data;
	}

	/**
	 * Test the connection to an ActiveCampaign account.
	 *
	 * @param string $api_url Account API URL.
	 * @param string $api_key Account API key.
	 * @return array { success: bool, message: string }
	 */
	public static function test_connection( $api_url, $api_key ) {
		$result = self::api_request( 'api/3/contacts?limit=1', $api_url, $api_key );

		if ( is_wp_error( $result ) ) {
			return [
				'success' => false,
				'message' => $result->get_error_message(),
			];
		}

		return [
			'success' => true,
			'message' => __( 'Connection successful.', 'mailpn' ),
		];
	}

	/**
	 * Fetch contacts from ActiveCampaign.
	 *
	 * @param string $api_url Account API URL.
	 * @param string $api_key Account API key.
	 * @param int    $offset  Pagination offset.
	 * @param int    $limit   Number of contacts to fetch (max 100).
	 * @return array|WP_Error { contacts: array, total: int }
	 */
	public static function fetch_contacts( $api_url, $api_key, $offset = 0, $limit = 25 ) {
		$endpoint = sprintf( 'api/3/contacts?limit=%d&offset=%d', absint( $limit ), absint( $offset ) );
		$result   = self::api_request( $endpoint, $api_url, $api_key );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return [
			'contacts' => isset( $result['contacts'] ) ? $result['contacts'] : [],
			'total'    => isset( $result['meta']['total'] ) ? intval( $result['meta']['total'] ) : 0,
		];
	}

	/**
	 * Fetch tags for a specific contact.
	 *
	 * Uses a transient cache to avoid redundant API calls for tag name lookups.
	 *
	 * @param string $api_url    Account API URL.
	 * @param string $api_key    Account API key.
	 * @param int    $contact_id ActiveCampaign contact ID.
	 * @return array List of tag names.
	 */
	public static function fetch_contact_tags( $api_url, $api_key, $contact_id ) {
		$endpoint = sprintf( 'api/3/contacts/%d/contactTags', absint( $contact_id ) );
		$result   = self::api_request( $endpoint, $api_url, $api_key );

		if ( is_wp_error( $result ) || empty( $result['contactTags'] ) ) {
			return [];
		}

		$all_tags  = self::get_cached_tags( $api_url, $api_key );
		$tag_names = [];

		foreach ( $result['contactTags'] as $contact_tag ) {
			$tag_id = isset( $contact_tag['tag'] ) ? $contact_tag['tag'] : '';
			if ( isset( $all_tags[ $tag_id ] ) ) {
				$tag_names[] = $all_tags[ $tag_id ];
			}
		}

		return $tag_names;
	}

	/**
	 * Get cached tag ID-to-name mapping.
	 *
	 * @param string $api_url Account API URL.
	 * @param string $api_key Account API key.
	 * @return array Associative array of tag_id => tag_name.
	 */
	private static function get_cached_tags( $api_url, $api_key ) {
		$cache_key = 'mailpn_ac_tags_cache';
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return $cached;
		}

		$tags   = self::fetch_tags( $api_url, $api_key );
		$mapped = [];

		if ( ! is_wp_error( $tags ) && ! empty( $tags ) ) {
			foreach ( $tags as $tag ) {
				if ( isset( $tag['id'], $tag['tag'] ) ) {
					$mapped[ $tag['id'] ] = $tag['tag'];
				}
			}
		}

		set_transient( $cache_key, $mapped, HOUR_IN_SECONDS );

		return $mapped;
	}

	/**
	 * Fetch campaigns from ActiveCampaign.
	 *
	 * @param string $api_url Account API URL.
	 * @param string $api_key Account API key.
	 * @param int    $offset  Pagination offset.
	 * @param int    $limit   Number of campaigns to fetch.
	 * @return array|WP_Error { campaigns: array, total: int }
	 */
	public static function fetch_campaigns( $api_url, $api_key, $offset = 0, $limit = 10 ) {
		$endpoint = sprintf( 'api/3/campaigns?limit=%d&offset=%d', absint( $limit ), absint( $offset ) );
		$result   = self::api_request( $endpoint, $api_url, $api_key );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return [
			'campaigns' => isset( $result['campaigns'] ) ? $result['campaigns'] : [],
			'total'     => isset( $result['meta']['total'] ) ? intval( $result['meta']['total'] ) : 0,
		];
	}

	/**
	 * Fetch the HTML message body for a campaign.
	 *
	 * @param string $api_url     Account API URL.
	 * @param string $api_key     Account API key.
	 * @param int    $campaign_id ActiveCampaign campaign ID.
	 * @return string|WP_Error HTML content or WP_Error.
	 */
	public static function fetch_campaign_message( $api_url, $api_key, $campaign_id ) {
		$endpoint = sprintf( 'api/3/campaigns/%d/messages', absint( $campaign_id ) );
		$result   = self::api_request( $endpoint, $api_url, $api_key );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( ! empty( $result['messages'][0]['html'] ) ) {
			return $result['messages'][0]['html'];
		}

		return '';
	}

	/**
	 * Fetch all lists from ActiveCampaign.
	 *
	 * @param string $api_url Account API URL.
	 * @param string $api_key Account API key.
	 * @return array|WP_Error List of lists.
	 */
	public static function fetch_lists( $api_url, $api_key ) {
		$result = self::api_request( 'api/3/lists?limit=100', $api_url, $api_key );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return isset( $result['lists'] ) ? $result['lists'] : [];
	}

	/**
	 * Fetch all tags from ActiveCampaign.
	 *
	 * @param string $api_url Account API URL.
	 * @param string $api_key Account API key.
	 * @return array|WP_Error List of tags.
	 */
	public static function fetch_tags( $api_url, $api_key ) {
		$result = self::api_request( 'api/3/tags?limit=100', $api_url, $api_key );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return isset( $result['tags'] ) ? $result['tags'] : [];
	}

	/**
	 * Import a single ActiveCampaign contact into WordPress.
	 *
	 * Creates or updates the user and sets newsletter meta.
	 * Does NOT send wp_new_user_notification to avoid flooding.
	 *
	 * @param array $contact     ActiveCampaign contact data.
	 * @param array $list_mapping  Mapping of AC list IDs to WP roles.
	 * @param array $tag_mapping   Mapping of AC tag names to actions (unused reserved).
	 * @return array { status: 'created'|'updated'|'skipped'|'error', message: string }
	 */
	public static function import_contact( $contact, $list_mapping = [], $tag_mapping = [], $enable_notifications = false, $ac_lists = [], $ac_tags = [] ) {
		$email = isset( $contact['email'] ) ? sanitize_email( $contact['email'] ) : '';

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

		$first_name = isset( $contact['firstName'] ) ? sanitize_text_field( $contact['firstName'] ) : '';
		$last_name  = isset( $contact['lastName'] ) ? sanitize_text_field( $contact['lastName'] ) : '';

		// Extract external updated timestamp for fast skip comparison
		$external_updated = isset( $contact['updated_timestamp'] ) ? sanitize_text_field( $contact['updated_timestamp'] ) : '';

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
			if ( $current_source !== 'activecampaign' ) {
				$needs_update = true;
			}
			if ( $enable_notifications && $current_notif !== 'on' ) {
				$needs_update = true;
			}

			// Check if lists need assigning
			if ( ! $needs_update ) {
				$existing_lists = get_user_meta( $existing_user_id, 'mailpn_user_list' );
				foreach ( $ac_lists as $ac_list_id ) {
					$list_post_id = self::get_or_create_list_for_ac_id( absint( $ac_list_id ) );
					if ( $list_post_id && ! in_array( $list_post_id, $existing_lists, false ) ) {
						$needs_update = true;
						break;
					}
				}
			}

			// Check if tags need assigning
			if ( ! $needs_update ) {
				$existing_tags = get_user_meta( $existing_user_id, 'mailpn_user_tag' );
				foreach ( $ac_tags as $tag ) {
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

			// Update existing user newsletter meta
			update_user_meta( $existing_user_id, 'userspn_newsletter_active', true );
			if ( $enable_notifications ) {
				update_user_meta( $existing_user_id, 'userspn_notifications', 'on' );
			}
			update_user_meta( $existing_user_id, 'mailpn_import_source', 'activecampaign' );
			update_user_meta( $existing_user_id, 'mailpn_import_date', time() );
			if ( ! empty( $external_updated ) ) {
				update_user_meta( $existing_user_id, 'mailpn_import_external_updated', $external_updated );
			}

			// Assign to distribution lists and tags
			self::assign_lists_and_tags( $existing_user_id, $ac_lists, $ac_tags );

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
			foreach ( $list_mapping as $list_id => $mapped_role ) {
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

		// Update user profile
		wp_update_user( [
			'ID'         => $user_id,
			'first_name' => $first_name,
			'last_name'  => $last_name,
			'role'       => $role,
		] );

		// Set newsletter meta
		update_user_meta( $user_id, 'userspn_newsletter_active', true );
		if ( $enable_notifications ) {
			update_user_meta( $user_id, 'userspn_notifications', 'on' );
		}
		update_user_meta( $user_id, 'mailpn_import_source', 'activecampaign' );
		update_user_meta( $user_id, 'mailpn_import_date', time() );
		if ( ! empty( $external_updated ) ) {
			update_user_meta( $user_id, 'mailpn_import_external_updated', $external_updated );
		}

		// Assign to distribution lists and tags
		self::assign_lists_and_tags( $user_id, $ac_lists, $ac_tags );

		// Integrate with PN Customers Manager if active
		if ( class_exists( 'PN_Customers_Manager' ) ) {
			/**
			 * Action fired after a contact is imported from ActiveCampaign.
			 *
			 * Allows PN Customers Manager to create a CRM entry.
			 *
			 * @param int    $user_id    The new WordPress user ID.
			 * @param array  $contact    The original ActiveCampaign contact data.
			 */
			do_action( 'mailpn_contact_imported', $user_id, $contact );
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
	 * @param array $ac_lists ActiveCampaign list IDs.
	 * @param array $ac_tags  Tag name strings.
	 */
	private static function assign_lists_and_tags( $user_id, $ac_lists = [], $ac_tags = [] ) {
		foreach ( $ac_lists as $ac_list_id ) {
			$list_post_id = self::get_or_create_list_for_ac_id( absint( $ac_list_id ) );
			if ( $list_post_id ) {
				// Avoid duplicate entries
				$existing = get_user_meta( $user_id, 'mailpn_user_list' );
				if ( ! in_array( $list_post_id, $existing, false ) ) {
					add_user_meta( $user_id, 'mailpn_user_list', $list_post_id );
				}
			}
		}
		foreach ( $ac_tags as $tag ) {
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
	 * Get or create a mailpn_list post for an ActiveCampaign list ID.
	 *
	 * @param int    $ac_list_id ActiveCampaign list ID.
	 * @param string $name       Optional list name for creation.
	 * @return int|false Post ID or false on failure.
	 */
	public static function get_or_create_list_for_ac_id( $ac_list_id, $name = '' ) {
		$existing = get_posts( [
			'post_type'   => 'mailpn_list',
			'meta_key'    => 'mailpn_list_ac_id',
			'meta_value'  => $ac_list_id,
			'numberposts' => 1,
			'post_status' => 'publish',
			'fields'      => 'ids',
		] );

		if ( ! empty( $existing ) ) {
			return $existing[0];
		}

		if ( empty( $name ) ) {
			/* translators: %d: ActiveCampaign list ID */
			$name = sprintf( __( 'AC List #%d', 'mailpn' ), $ac_list_id );
		}

		$post_id = wp_insert_post( [
			'post_type'   => 'mailpn_list',
			'post_status' => 'publish',
			'post_title'  => sanitize_text_field( $name ),
		], true );

		if ( is_wp_error( $post_id ) ) {
			return false;
		}

		update_post_meta( $post_id, 'mailpn_list_source', 'activecampaign' );
		update_post_meta( $post_id, 'mailpn_list_ac_id', $ac_list_id );
		update_post_meta( $post_id, 'mailpn_list_created', time() );

		return $post_id;
	}

	/**
	 * Import an ActiveCampaign campaign as a mailpn_mail draft template.
	 *
	 * Detects duplicates by mailpn_import_ac_id meta.
	 *
	 * @param array  $campaign ActiveCampaign campaign data.
	 * @param string $html     Campaign HTML content.
	 * @return array { status: 'created'|'skipped'|'error', message: string, post_id: int }
	 */
	public static function import_campaign_as_template( $campaign, $html ) {
		$ac_id = isset( $campaign['id'] ) ? absint( $campaign['id'] ) : 0;
		$name  = isset( $campaign['name'] ) ? sanitize_text_field( $campaign['name'] ) : __( 'Imported Campaign', 'mailpn' );

		if ( empty( $ac_id ) ) {
			return [
				'status'  => 'error',
				'message' => __( 'Campaign has no ID.', 'mailpn' ),
				'post_id' => 0,
			];
		}

		// Check for existing import
		$existing = get_posts( [
			'post_type'  => 'mailpn_mail',
			'meta_key'   => 'mailpn_import_ac_id',
			'meta_value' => $ac_id,
			'numberposts' => 1,
			'post_status' => 'any',
			'fields'      => 'ids',
		] );

		if ( ! empty( $existing ) ) {
			return [
				'status'  => 'skipped',
				'message' => sprintf(
					/* translators: %s: campaign name */
					__( 'Campaign already imported: %s', 'mailpn' ),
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
		update_post_meta( $post_id, 'mailpn_import_source', 'activecampaign' );
		update_post_meta( $post_id, 'mailpn_import_ac_id', $ac_id );

		return [
			'status'  => 'created',
			'message' => sprintf(
				/* translators: %s: campaign name */
				__( 'Imported campaign: %s', 'mailpn' ),
				$name
			),
			'post_id' => $post_id,
		];
	}
}
