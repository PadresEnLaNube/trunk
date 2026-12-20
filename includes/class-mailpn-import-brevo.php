<?php
/**
 * Brevo (formerly Sendinblue) Import functionality.
 *
 * Handles communication with the Brevo API v3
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

class MAILPN_Import_Brevo {

	/**
	 * Make an authenticated request to the Brevo API v3.
	 *
	 * @param string $endpoint API endpoint (e.g. 'account', 'contacts').
	 * @param string $api_key  Brevo API key.
	 * @return array|WP_Error Decoded response body or WP_Error on failure.
	 */
	public static function api_request( $endpoint, $api_key ) {
		$url = 'https://api.brevo.com/v3/' . ltrim( $endpoint, '/' );

		$response = wp_remote_get( $url, [
			'timeout' => 30,
			'headers' => [
				'api-key' => $api_key,
				'Accept'  => 'application/json',
			],
		] );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( $code < 200 || $code >= 300 ) {
			$message = isset( $data['message'] ) ? $data['message'] : ( isset( $data['error'] ) ? $data['error'] : '' );
			return new WP_Error(
				'br_api_error',
				/* translators: %1$d: HTTP status code, %2$s: error message */
				sprintf( __( 'Brevo API error %1$d: %2$s', 'mailpn' ), $code, $message )
			);
		}

		if ( null === $data ) {
			return new WP_Error( 'br_api_parse_error', __( 'Could not parse Brevo API response.', 'mailpn' ) );
		}

		return $data;
	}

	/**
	 * Test the connection to a Brevo account.
	 *
	 * @param string $api_key Brevo API key.
	 * @return array { success: bool, message: string }
	 */
	public static function test_connection( $api_key ) {
		$result = self::api_request( 'account', $api_key );

		if ( is_wp_error( $result ) ) {
			return [
				'success' => false,
				'message' => $result->get_error_message(),
			];
		}

		if ( isset( $result['email'] ) ) {
			return [
				'success' => true,
				'message' => __( 'Connection successful.', 'mailpn' ),
			];
		}

		return [
			'success' => false,
			'message' => __( 'Unexpected response from Brevo.', 'mailpn' ),
		];
	}

	/**
	 * Fetch all lists from Brevo.
	 *
	 * @param string $api_key Brevo API key.
	 * @return array|WP_Error Array of list objects with id and name.
	 */
	public static function fetch_lists( $api_key ) {
		$all_lists = [];
		$offset = 0;
		$limit = 50;

		do {
			$endpoint = sprintf( 'contacts/lists?limit=%d&offset=%d', $limit, $offset );
			$result   = self::api_request( $endpoint, $api_key );

			if ( is_wp_error( $result ) ) {
				return $result;
			}

			$lists = isset( $result['lists'] ) ? $result['lists'] : [];
			$total = isset( $result['count'] ) ? intval( $result['count'] ) : 0;

			foreach ( $lists as $list ) {
				$all_lists[] = [
					'id'           => isset( $list['id'] ) ? $list['id'] : 0,
					'name'         => isset( $list['name'] ) ? $list['name'] : '',
					'totalSubscribers' => isset( $list['totalSubscribers'] ) ? intval( $list['totalSubscribers'] ) : 0,
				];
			}

			$offset += $limit;
		} while ( $offset < $total );

		return $all_lists;
	}

	/**
	 * Fetch contacts from Brevo with offset-based pagination.
	 *
	 * @param string $api_key Brevo API key.
	 * @param int    $offset  Pagination offset.
	 * @param int    $limit   Number of contacts to fetch.
	 * @return array|WP_Error { contacts: array, total: int }
	 */
	public static function fetch_contacts( $api_key, $offset = 0, $limit = 25 ) {
		$endpoint = sprintf( 'contacts?limit=%d&offset=%d', absint( $limit ), absint( $offset ) );
		$result   = self::api_request( $endpoint, $api_key );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$contacts = [];
		$raw_contacts = isset( $result['contacts'] ) ? $result['contacts'] : [];

		foreach ( $raw_contacts as $contact ) {
			$attrs = isset( $contact['attributes'] ) ? $contact['attributes'] : [];
			$contacts[] = [
				'email'       => isset( $contact['email'] ) ? $contact['email'] : '',
				'first_name'  => isset( $attrs['FIRSTNAME'] ) ? $attrs['FIRSTNAME'] : ( isset( $attrs['PRENOM'] ) ? $attrs['PRENOM'] : '' ),
				'last_name'   => isset( $attrs['LASTNAME'] ) ? $attrs['LASTNAME'] : ( isset( $attrs['NOM'] ) ? $attrs['NOM'] : '' ),
				'list_ids'    => isset( $contact['listIds'] ) ? $contact['listIds'] : [],
				'modified_at' => isset( $contact['modifiedAt'] ) ? $contact['modifiedAt'] : '',
			];
		}

		return [
			'contacts' => $contacts,
			'total'    => isset( $result['count'] ) ? intval( $result['count'] ) : 0,
		];
	}

	/**
	 * Fetch email campaigns from Brevo.
	 *
	 * @param string $api_key Brevo API key.
	 * @param int    $offset  Pagination offset.
	 * @param int    $limit   Number of campaigns to fetch.
	 * @return array|WP_Error { campaigns: array, total: int }
	 */
	public static function fetch_campaigns( $api_key, $offset = 0, $limit = 10 ) {
		$endpoint = sprintf( 'emailCampaigns?limit=%d&offset=%d', absint( $limit ), absint( $offset ) );
		$result   = self::api_request( $endpoint, $api_key );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$campaigns = [];
		$raw_campaigns = isset( $result['campaigns'] ) ? $result['campaigns'] : [];

		foreach ( $raw_campaigns as $campaign ) {
			$campaigns[] = [
				'id'          => isset( $campaign['id'] ) ? $campaign['id'] : 0,
				'name'        => isset( $campaign['name'] ) ? $campaign['name'] : '',
				'subject'     => isset( $campaign['subject'] ) ? $campaign['subject'] : '',
				'htmlContent' => isset( $campaign['htmlContent'] ) ? $campaign['htmlContent'] : '',
			];
		}

		return [
			'campaigns' => $campaigns,
			'total'     => isset( $result['count'] ) ? intval( $result['count'] ) : 0,
		];
	}

	/**
	 * Fetch the HTML content of a single Brevo campaign.
	 *
	 * @param string $api_key     Brevo API key.
	 * @param int    $campaign_id Brevo campaign ID.
	 * @return string|WP_Error HTML content or WP_Error.
	 */
	public static function fetch_campaign_content( $api_key, $campaign_id ) {
		$endpoint = sprintf( 'emailCampaigns/%d', absint( $campaign_id ) );
		$result   = self::api_request( $endpoint, $api_key );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( ! empty( $result['htmlContent'] ) ) {
			return $result['htmlContent'];
		}

		return '';
	}

	/**
	 * Fetch contact attributes from Brevo.
	 *
	 * @param string $api_key Brevo API key.
	 * @return array List of attribute objects.
	 */
	public static function fetch_attributes( $api_key ) {
		$result = self::api_request( 'contacts/attributes', $api_key );

		if ( is_wp_error( $result ) ) {
			return [];
		}

		$tags = [];
		if ( isset( $result['attributes'] ) && is_array( $result['attributes'] ) ) {
			foreach ( $result['attributes'] as $attr ) {
				if ( isset( $attr['category'] ) && $attr['category'] === 'category' ) {
					$name = isset( $attr['name'] ) ? $attr['name'] : '';
					if ( ! empty( $name ) ) {
						$tags[] = [
							'id'  => $name,
							'tag' => $name,
						];
					}
				}
			}
		}

		return $tags;
	}

	/**
	 * Import a single Brevo contact into WordPress.
	 *
	 * @param array $contact              Brevo contact data.
	 * @param array $list_mapping         Mapping of Brevo list IDs to WP roles.
	 * @param array $tag_mapping          Reserved for future use.
	 * @param bool  $enable_notifications Whether to enable notifications.
	 * @param array $br_lists             Brevo list IDs the contact belongs to.
	 * @param array $br_tags              Tag name strings.
	 * @return array { status: 'created'|'updated'|'skipped'|'error', message: string }
	 */
	public static function import_contact( $contact, $list_mapping = [], $tag_mapping = [], $enable_notifications = false, $br_lists = [], $br_tags = [] ) {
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

		$first_name = isset( $contact['first_name'] ) ? sanitize_text_field( $contact['first_name'] ) : '';
		$last_name  = isset( $contact['last_name'] ) ? sanitize_text_field( $contact['last_name'] ) : '';

		// Extract external updated timestamp for fast skip comparison
		$external_updated = isset( $contact['modified_at'] ) ? sanitize_text_field( $contact['modified_at'] ) : '';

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
			if ( $current_source !== 'brevo' ) {
				$needs_update = true;
			}
			if ( $enable_notifications && $current_notif !== 'on' ) {
				$needs_update = true;
			}

			if ( ! $needs_update ) {
				$existing_lists = get_user_meta( $existing_user_id, 'mailpn_user_list' );
				foreach ( $br_lists as $br_list_id ) {
					$list_post_id = self::get_or_create_list_for_br_id( sanitize_text_field( $br_list_id ) );
					if ( $list_post_id && ! in_array( $list_post_id, $existing_lists, false ) ) {
						$needs_update = true;
						break;
					}
				}
			}

			if ( ! $needs_update ) {
				$existing_tags = get_user_meta( $existing_user_id, 'mailpn_user_tag' );
				foreach ( $br_tags as $tag ) {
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
			update_user_meta( $existing_user_id, 'mailpn_import_source', 'brevo' );
			update_user_meta( $existing_user_id, 'mailpn_import_date', time() );
			if ( ! empty( $external_updated ) ) {
				update_user_meta( $existing_user_id, 'mailpn_import_external_updated', $external_updated );
			}

			self::assign_lists_and_tags( $existing_user_id, $br_lists, $br_tags );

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
		update_user_meta( $user_id, 'mailpn_import_source', 'brevo' );
		update_user_meta( $user_id, 'mailpn_import_date', time() );
		if ( ! empty( $external_updated ) ) {
			update_user_meta( $user_id, 'mailpn_import_external_updated', $external_updated );
		}

		self::assign_lists_and_tags( $user_id, $br_lists, $br_tags );

		if ( class_exists( 'PN_Customers_Manager' ) ) {
			/**
			 * Action fired after a contact is imported from Brevo.
			 *
			 * @param int   $user_id The new WordPress user ID.
			 * @param array $contact The original Brevo contact data.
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
	 * @param array $br_lists Brevo list IDs.
	 * @param array $br_tags  Tag name strings.
	 */
	private static function assign_lists_and_tags( $user_id, $br_lists = [], $br_tags = [] ) {
		foreach ( $br_lists as $br_list_id ) {
			$list_post_id = self::get_or_create_list_for_br_id( sanitize_text_field( $br_list_id ) );
			if ( $list_post_id ) {
				$existing = get_user_meta( $user_id, 'mailpn_user_list' );
				if ( ! in_array( $list_post_id, $existing, false ) ) {
					add_user_meta( $user_id, 'mailpn_user_list', $list_post_id );
				}
			}
		}
		foreach ( $br_tags as $tag ) {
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
	 * Get or create a mailpn_list post for a Brevo list ID.
	 *
	 * @param string|int $br_list_id Brevo list ID.
	 * @param string     $name       Optional list name for creation.
	 * @return int|false Post ID or false on failure.
	 */
	public static function get_or_create_list_for_br_id( $br_list_id, $name = '' ) {
		$existing = get_posts( [
			'post_type'   => 'mailpn_list',
			'meta_key'    => 'mailpn_list_br_id',
			'meta_value'  => (string) $br_list_id,
			'numberposts' => 1,
			'post_status' => 'publish',
			'fields'      => 'ids',
		] );

		if ( ! empty( $existing ) ) {
			return $existing[0];
		}

		if ( empty( $name ) ) {
			/* translators: %s: Brevo list ID */
			$name = sprintf( __( 'Brevo List %s', 'mailpn' ), $br_list_id );
		}

		$post_id = wp_insert_post( [
			'post_type'   => 'mailpn_list',
			'post_status' => 'publish',
			'post_title'  => sanitize_text_field( $name ),
		], true );

		if ( is_wp_error( $post_id ) ) {
			return false;
		}

		update_post_meta( $post_id, 'mailpn_list_source', 'brevo' );
		update_post_meta( $post_id, 'mailpn_list_br_id', (string) $br_list_id );
		update_post_meta( $post_id, 'mailpn_list_created', time() );

		return $post_id;
	}

	/**
	 * Import a Brevo campaign as a mailpn_mail draft template.
	 *
	 * @param array  $campaign Brevo campaign data.
	 * @param string $html     Campaign HTML content.
	 * @return array { status: 'created'|'skipped'|'error', message: string, post_id: int }
	 */
	public static function import_campaign_as_template( $campaign, $html ) {
		$br_id = isset( $campaign['id'] ) ? sanitize_text_field( (string) $campaign['id'] ) : '';
		$name  = isset( $campaign['name'] ) ? sanitize_text_field( $campaign['name'] ) : '';

		if ( empty( $name ) && isset( $campaign['subject'] ) ) {
			$name = sanitize_text_field( $campaign['subject'] );
		}

		if ( empty( $name ) ) {
			$name = __( 'Imported Campaign', 'mailpn' );
		}

		if ( empty( $br_id ) ) {
			return [
				'status'  => 'error',
				'message' => __( 'Campaign has no ID.', 'mailpn' ),
				'post_id' => 0,
			];
		}

		// Check for existing import
		$existing = get_posts( [
			'post_type'   => 'mailpn_mail',
			'meta_key'    => 'mailpn_import_br_id',
			'meta_value'  => $br_id,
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
		if ( isset( $campaign['subject'] ) && '' !== trim( (string) $campaign['subject'] ) ) {
			update_post_meta( $post_id, 'mailpn_subject', sanitize_text_field( $campaign['subject'] ) );
		}
		update_post_meta( $post_id, 'mailpn_import_source', 'brevo' );
		update_post_meta( $post_id, 'mailpn_import_br_id', $br_id );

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
