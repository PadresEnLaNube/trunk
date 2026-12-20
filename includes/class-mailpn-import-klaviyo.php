<?php
/**
 * Klaviyo Import functionality.
 *
 * Handles communication with the Klaviyo API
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

class MAILPN_Import_Klaviyo {

	/**
	 * API revision header value.
	 *
	 * @var string
	 */
	const API_REVISION = '2024-10-15';

	/**
	 * Make an authenticated request to the Klaviyo API.
	 *
	 * @param string $endpoint API endpoint (e.g. 'profiles', 'lists').
	 * @param string $api_key  Klaviyo private API key.
	 * @param string $full_url Optional full URL for cursor-based pagination.
	 * @return array|WP_Error Decoded response body or WP_Error on failure.
	 */
	public static function api_request( $endpoint, $api_key, $full_url = '' ) {
		if ( ! empty( $full_url ) ) {
			$url = $full_url;
		} else {
			$url = 'https://a.klaviyo.com/api/' . ltrim( $endpoint, '/' );
		}

		$response = wp_remote_get( $url, [
			'timeout' => 30,
			'headers' => [
				'Authorization' => 'Klaviyo-API-Key ' . $api_key,
				'revision'      => self::API_REVISION,
				'Accept'        => 'application/json',
			],
		] );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( $code < 200 || $code >= 300 ) {
			$message = '';
			if ( isset( $data['errors'][0]['detail'] ) ) {
				$message = $data['errors'][0]['detail'];
			} elseif ( isset( $data['message'] ) ) {
				$message = $data['message'];
			}
			return new WP_Error(
				'kl_api_error',
				/* translators: %1$d: HTTP status code, %2$s: error message */
				sprintf( __( 'Klaviyo API error %1$d: %2$s', 'mailpn' ), $code, $message )
			);
		}

		if ( null === $data ) {
			return new WP_Error( 'kl_api_parse_error', __( 'Could not parse Klaviyo API response.', 'mailpn' ) );
		}

		return $data;
	}

	/**
	 * Test the connection to a Klaviyo account.
	 *
	 * @param string $api_key Klaviyo private API key.
	 * @return array { success: bool, message: string }
	 */
	public static function test_connection( $api_key ) {
		$result = self::api_request( 'accounts/', $api_key );

		if ( is_wp_error( $result ) ) {
			return [
				'success' => false,
				'message' => $result->get_error_message(),
			];
		}

		if ( isset( $result['data'] ) ) {
			return [
				'success' => true,
				'message' => __( 'Connection successful.', 'mailpn' ),
			];
		}

		return [
			'success' => false,
			'message' => __( 'Unexpected response from Klaviyo.', 'mailpn' ),
		];
	}

	/**
	 * Fetch all lists from Klaviyo.
	 *
	 * @param string $api_key Klaviyo private API key.
	 * @return array|WP_Error Array of list objects with id and name.
	 */
	public static function fetch_lists( $api_key ) {
		$all_lists = [];
		$url = '';
		$endpoint = 'lists/';

		do {
			$result = ! empty( $url )
				? self::api_request( '', $api_key, $url )
				: self::api_request( $endpoint, $api_key );

			if ( is_wp_error( $result ) ) {
				return $result;
			}

			if ( isset( $result['data'] ) && is_array( $result['data'] ) ) {
				foreach ( $result['data'] as $item ) {
					$all_lists[] = [
						'id'   => isset( $item['id'] ) ? $item['id'] : '',
						'name' => isset( $item['attributes']['name'] ) ? $item['attributes']['name'] : '',
					];
				}
			}

			$url = isset( $result['links']['next'] ) ? $result['links']['next'] : '';
		} while ( ! empty( $url ) );

		return $all_lists;
	}

	/**
	 * Fetch profiles (contacts) from Klaviyo with cursor-based pagination.
	 *
	 * @param string $api_key    Klaviyo private API key.
	 * @param string $cursor     Cursor for pagination (empty for first page).
	 * @param int    $page_size  Number of profiles per page.
	 * @return array|WP_Error { contacts: array, next_cursor: string, total: int }
	 */
	public static function fetch_profiles( $api_key, $cursor = '', $page_size = 25 ) {
		$endpoint = sprintf( 'profiles/?page[size]=%d', absint( $page_size ) );
		if ( ! empty( $cursor ) ) {
			$endpoint .= '&page[cursor]=' . urlencode( $cursor );
		}

		$result = self::api_request( $endpoint, $api_key );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$contacts = [];
		if ( isset( $result['data'] ) && is_array( $result['data'] ) ) {
			foreach ( $result['data'] as $profile ) {
				$attrs = isset( $profile['attributes'] ) ? $profile['attributes'] : [];
				$contacts[] = [
					'id'         => isset( $profile['id'] ) ? $profile['id'] : '',
					'email'      => isset( $attrs['email'] ) ? $attrs['email'] : '',
					'first_name' => isset( $attrs['first_name'] ) ? $attrs['first_name'] : '',
					'last_name'  => isset( $attrs['last_name'] ) ? $attrs['last_name'] : '',
					'updated'    => isset( $attrs['updated'] ) ? $attrs['updated'] : '',
				];
			}
		}

		$next_cursor = '';
		if ( isset( $result['links']['next'] ) && ! empty( $result['links']['next'] ) ) {
			// Extract cursor from next URL
			$parsed = wp_parse_url( $result['links']['next'] );
			if ( isset( $parsed['query'] ) ) {
				parse_str( $parsed['query'], $params );
				$next_cursor = isset( $params['page[cursor]'] ) ? $params['page[cursor]'] : '';
			}
			// Fallback: if cursor not found, use the full URL
			if ( empty( $next_cursor ) ) {
				$next_cursor = $result['links']['next'];
			}
		}

		return [
			'contacts'    => $contacts,
			'next_cursor' => $next_cursor,
		];
	}

	/**
	 * Get total number of profiles in the Klaviyo account.
	 *
	 * @param string $api_key Klaviyo private API key.
	 * @return int Total profile count.
	 */
	public static function get_profiles_count( $api_key ) {
		$result = self::api_request( 'profiles/?page[size]=1', $api_key );

		if ( is_wp_error( $result ) ) {
			return 0;
		}

		// Klaviyo doesn't return a total count directly; estimate from first page
		// We'll use a rough count by checking if there's a next page
		// For summary, we do a simple count query
		$count = 0;
		$url = '';
		$endpoint = 'profiles/?page[size]=100';

		do {
			$batch = ! empty( $url )
				? self::api_request( '', $api_key, $url )
				: self::api_request( $endpoint, $api_key );

			if ( is_wp_error( $batch ) ) {
				break;
			}

			$count += isset( $batch['data'] ) ? count( $batch['data'] ) : 0;
			$url = isset( $batch['links']['next'] ) ? $batch['links']['next'] : '';
		} while ( ! empty( $url ) && $count < 10000 ); // Safety limit

		return $count;
	}

	/**
	 * Fetch campaigns from Klaviyo (email channel only).
	 *
	 * @param string $api_key Klaviyo private API key.
	 * @param string $cursor  Cursor for pagination.
	 * @param int    $page_size Number of campaigns per page.
	 * @return array|WP_Error { campaigns: array, next_cursor: string }
	 */
	public static function fetch_campaigns( $api_key, $cursor = '', $page_size = 10 ) {
		$endpoint = sprintf(
			'campaigns/?filter=%s&page[size]=%d',
			urlencode( "equals(messages.channel,'email')" ),
			absint( $page_size )
		);
		if ( ! empty( $cursor ) ) {
			$endpoint .= '&page[cursor]=' . urlencode( $cursor );
		}

		$result = self::api_request( $endpoint, $api_key );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$campaigns = [];
		if ( isset( $result['data'] ) && is_array( $result['data'] ) ) {
			foreach ( $result['data'] as $campaign ) {
				$attrs = isset( $campaign['attributes'] ) ? $campaign['attributes'] : [];
				$campaigns[] = [
					'id'   => isset( $campaign['id'] ) ? $campaign['id'] : '',
					'name' => isset( $attrs['name'] ) ? $attrs['name'] : '',
				];
			}
		}

		$next_cursor = '';
		if ( isset( $result['links']['next'] ) && ! empty( $result['links']['next'] ) ) {
			$parsed = wp_parse_url( $result['links']['next'] );
			if ( isset( $parsed['query'] ) ) {
				parse_str( $parsed['query'], $params );
				$next_cursor = isset( $params['page[cursor]'] ) ? $params['page[cursor]'] : '';
			}
			if ( empty( $next_cursor ) ) {
				$next_cursor = $result['links']['next'];
			}
		}

		return [
			'campaigns'   => $campaigns,
			'next_cursor' => $next_cursor,
		];
	}

	/**
	 * Get total number of email campaigns.
	 *
	 * @param string $api_key Klaviyo private API key.
	 * @return int Total campaign count.
	 */
	public static function get_campaigns_count( $api_key ) {
		$count = 0;
		$url = '';
		$endpoint = sprintf(
			'campaigns/?filter=%s&page[size]=100',
			urlencode( "equals(messages.channel,'email')" )
		);

		do {
			$batch = ! empty( $url )
				? self::api_request( '', $api_key, $url )
				: self::api_request( $endpoint, $api_key );

			if ( is_wp_error( $batch ) ) {
				break;
			}

			$count += isset( $batch['data'] ) ? count( $batch['data'] ) : 0;
			$url = isset( $batch['links']['next'] ) ? $batch['links']['next'] : '';
		} while ( ! empty( $url ) && $count < 10000 );

		return $count;
	}

	/**
	 * Fetch the HTML content of a Klaviyo campaign.
	 *
	 * Requires chain: campaign -> campaign-messages -> template.
	 *
	 * @param string $api_key     Klaviyo private API key.
	 * @param string $campaign_id Klaviyo campaign ID.
	 * @return string|WP_Error HTML content or WP_Error.
	 */
	public static function fetch_campaign_content( $api_key, $campaign_id ) {
		// Step 1: Get campaign messages
		$endpoint = sprintf( 'campaigns/%s/campaign-messages/', sanitize_text_field( $campaign_id ) );
		$result   = self::api_request( $endpoint, $api_key );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( empty( $result['data'] ) || ! is_array( $result['data'] ) ) {
			return '';
		}

		$message = $result['data'][0];
		$template_id = '';

		if ( isset( $message['relationships']['template']['data']['id'] ) ) {
			$template_id = $message['relationships']['template']['data']['id'];
		}

		if ( empty( $template_id ) ) {
			return '';
		}

		// Step 2: Get template HTML
		$template_result = self::api_request( sprintf( 'templates/%s/', sanitize_text_field( $template_id ) ), $api_key );

		if ( is_wp_error( $template_result ) ) {
			return $template_result;
		}

		if ( isset( $template_result['data']['attributes']['html'] ) ) {
			return $template_result['data']['attributes']['html'];
		}

		return '';
	}

	/**
	 * Fetch tags from Klaviyo.
	 *
	 * Note: In Klaviyo, tags apply to lists/campaigns, not directly to profiles.
	 *
	 * @param string $api_key Klaviyo private API key.
	 * @return array List of tag objects with id and tag.
	 */
	public static function fetch_tags( $api_key ) {
		$all_tags = [];
		$url = '';
		$endpoint = 'tags/';

		do {
			$result = ! empty( $url )
				? self::api_request( '', $api_key, $url )
				: self::api_request( $endpoint, $api_key );

			if ( is_wp_error( $result ) || empty( $result['data'] ) ) {
				break;
			}

			foreach ( $result['data'] as $tag ) {
				$name = isset( $tag['attributes']['name'] ) ? $tag['attributes']['name'] : '';
				if ( ! empty( $name ) ) {
					$all_tags[] = [
						'id'  => isset( $tag['id'] ) ? $tag['id'] : '',
						'tag' => $name,
					];
				}
			}

			$url = isset( $result['links']['next'] ) ? $result['links']['next'] : '';
		} while ( ! empty( $url ) );

		return $all_tags;
	}

	/**
	 * Fetch lists that a profile belongs to.
	 *
	 * @param string $api_key    Klaviyo private API key.
	 * @param string $profile_id Klaviyo profile ID.
	 * @return array List ID strings.
	 */
	public static function fetch_profile_lists( $api_key, $profile_id ) {
		$endpoint = sprintf( 'profiles/%s/lists/', sanitize_text_field( $profile_id ) );
		$result   = self::api_request( $endpoint, $api_key );

		if ( is_wp_error( $result ) || empty( $result['data'] ) ) {
			return [];
		}

		$list_ids = [];
		foreach ( $result['data'] as $list ) {
			if ( isset( $list['id'] ) ) {
				$list_ids[] = $list['id'];
			}
		}

		return $list_ids;
	}

	/**
	 * Import a single Klaviyo contact into WordPress.
	 *
	 * @param array $contact              Klaviyo profile data.
	 * @param array $list_mapping         Mapping of Klaviyo list IDs to WP roles.
	 * @param array $tag_mapping          Reserved for future use.
	 * @param bool  $enable_notifications Whether to enable notifications.
	 * @param array $kl_lists             Klaviyo list IDs the contact belongs to.
	 * @param array $kl_tags              Tag name strings.
	 * @return array { status: 'created'|'updated'|'skipped'|'error', message: string }
	 */
	public static function import_contact( $contact, $list_mapping = [], $tag_mapping = [], $enable_notifications = false, $kl_lists = [], $kl_tags = [] ) {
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
		$external_updated = isset( $contact['updated'] ) ? sanitize_text_field( $contact['updated'] ) : '';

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
			if ( $current_source !== 'klaviyo' ) {
				$needs_update = true;
			}
			if ( $enable_notifications && $current_notif !== 'on' ) {
				$needs_update = true;
			}

			if ( ! $needs_update ) {
				$existing_lists = get_user_meta( $existing_user_id, 'mailpn_user_list' );
				foreach ( $kl_lists as $kl_list_id ) {
					$list_post_id = self::get_or_create_list_for_kl_id( sanitize_text_field( $kl_list_id ) );
					if ( $list_post_id && ! in_array( $list_post_id, $existing_lists, false ) ) {
						$needs_update = true;
						break;
					}
				}
			}

			if ( ! $needs_update ) {
				$existing_tags = get_user_meta( $existing_user_id, 'mailpn_user_tag' );
				foreach ( $kl_tags as $tag ) {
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
			update_user_meta( $existing_user_id, 'mailpn_import_source', 'klaviyo' );
			update_user_meta( $existing_user_id, 'mailpn_import_date', time() );
			if ( ! empty( $external_updated ) ) {
				update_user_meta( $existing_user_id, 'mailpn_import_external_updated', $external_updated );
			}

			self::assign_lists_and_tags( $existing_user_id, $kl_lists, $kl_tags );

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
		update_user_meta( $user_id, 'mailpn_import_source', 'klaviyo' );
		update_user_meta( $user_id, 'mailpn_import_date', time() );
		if ( ! empty( $external_updated ) ) {
			update_user_meta( $user_id, 'mailpn_import_external_updated', $external_updated );
		}

		self::assign_lists_and_tags( $user_id, $kl_lists, $kl_tags );

		if ( class_exists( 'PN_Customers_Manager' ) ) {
			/**
			 * Action fired after a contact is imported from Klaviyo.
			 *
			 * @param int   $user_id The new WordPress user ID.
			 * @param array $contact The original Klaviyo contact data.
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
	 * @param array $kl_lists Klaviyo list IDs.
	 * @param array $kl_tags  Tag name strings.
	 */
	private static function assign_lists_and_tags( $user_id, $kl_lists = [], $kl_tags = [] ) {
		foreach ( $kl_lists as $kl_list_id ) {
			$list_post_id = self::get_or_create_list_for_kl_id( sanitize_text_field( $kl_list_id ) );
			if ( $list_post_id ) {
				$existing = get_user_meta( $user_id, 'mailpn_user_list' );
				if ( ! in_array( $list_post_id, $existing, false ) ) {
					add_user_meta( $user_id, 'mailpn_user_list', $list_post_id );
				}
			}
		}
		foreach ( $kl_tags as $tag ) {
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
	 * Get or create a mailpn_list post for a Klaviyo list ID.
	 *
	 * @param string $kl_list_id Klaviyo list ID.
	 * @param string $name       Optional list name for creation.
	 * @return int|false Post ID or false on failure.
	 */
	public static function get_or_create_list_for_kl_id( $kl_list_id, $name = '' ) {
		$existing = get_posts( [
			'post_type'   => 'mailpn_list',
			'meta_key'    => 'mailpn_list_kl_id',
			'meta_value'  => $kl_list_id,
			'numberposts' => 1,
			'post_status' => 'publish',
			'fields'      => 'ids',
		] );

		if ( ! empty( $existing ) ) {
			return $existing[0];
		}

		if ( empty( $name ) ) {
			/* translators: %s: Klaviyo list ID */
			$name = sprintf( __( 'Klaviyo List %s', 'mailpn' ), $kl_list_id );
		}

		$post_id = wp_insert_post( [
			'post_type'   => 'mailpn_list',
			'post_status' => 'publish',
			'post_title'  => sanitize_text_field( $name ),
		], true );

		if ( is_wp_error( $post_id ) ) {
			return false;
		}

		update_post_meta( $post_id, 'mailpn_list_source', 'klaviyo' );
		update_post_meta( $post_id, 'mailpn_list_kl_id', $kl_list_id );
		update_post_meta( $post_id, 'mailpn_list_created', time() );

		return $post_id;
	}

	/**
	 * Import a Klaviyo campaign as a mailpn_mail draft template.
	 *
	 * @param array  $campaign Klaviyo campaign data.
	 * @param string $html     Campaign HTML content.
	 * @return array { status: 'created'|'skipped'|'error', message: string, post_id: int }
	 */
	public static function import_campaign_as_template( $campaign, $html ) {
		$kl_id = isset( $campaign['id'] ) ? sanitize_text_field( $campaign['id'] ) : '';
		$name  = isset( $campaign['name'] ) ? sanitize_text_field( $campaign['name'] ) : '';

		if ( empty( $name ) ) {
			$name = __( 'Imported Campaign', 'mailpn' );
		}

		if ( empty( $kl_id ) ) {
			return [
				'status'  => 'error',
				'message' => __( 'Campaign has no ID.', 'mailpn' ),
				'post_id' => 0,
			];
		}

		// Check for existing import
		$existing = get_posts( [
			'post_type'   => 'mailpn_mail',
			'meta_key'    => 'mailpn_import_kl_id',
			'meta_value'  => $kl_id,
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
		update_post_meta( $post_id, 'mailpn_import_source', 'klaviyo' );
		update_post_meta( $post_id, 'mailpn_import_kl_id', $kl_id );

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
