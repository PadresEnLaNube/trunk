<?php
/**
 * Mailchimp Import functionality.
 *
 * Handles communication with the Mailchimp API v3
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

class MAILPN_Import_Mailchimp {

	/**
	 * Extract datacenter from Mailchimp API key.
	 *
	 * The datacenter is the suffix after the last hyphen (e.g. 'us1' from 'abc123-us1').
	 *
	 * @param string $api_key Mailchimp API key.
	 * @return string Datacenter identifier or empty string.
	 */
	public static function extract_dc( $api_key ) {
		if ( empty( $api_key ) || strpos( $api_key, '-' ) === false ) {
			return '';
		}
		$parts = explode( '-', $api_key );
		return end( $parts );
	}

	/**
	 * Make an authenticated request to the Mailchimp API v3.
	 *
	 * @param string $endpoint API endpoint (e.g. 'ping', 'lists').
	 * @param string $api_key  Mailchimp API key.
	 * @return array|WP_Error Decoded response body or WP_Error on failure.
	 */
	public static function api_request( $endpoint, $api_key ) {
		$dc = self::extract_dc( $api_key );

		if ( empty( $dc ) ) {
			return new WP_Error( 'mc_invalid_key', __( 'Invalid Mailchimp API key format.', 'mailpn' ) );
		}

		$url = 'https://' . sanitize_key( $dc ) . '.api.mailchimp.com/3.0/' . ltrim( $endpoint, '/' );

		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Required for HTTP Basic Auth per Mailchimp API spec.
		$response = wp_remote_get( $url, [
			'timeout' => 30,
			'headers' => [
				'Authorization' => 'Basic ' . base64_encode( 'mailpn:' . $api_key ),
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
			$message = isset( $data['detail'] ) ? $data['detail'] : ( isset( $data['title'] ) ? $data['title'] : '' );
			return new WP_Error(
				'mc_api_error',
				/* translators: %1$d: HTTP status code, %2$s: error message */
				sprintf( __( 'Mailchimp API error %1$d: %2$s', 'mailpn' ), $code, $message )
			);
		}

		if ( null === $data ) {
			return new WP_Error( 'mc_api_parse_error', __( 'Could not parse Mailchimp API response.', 'mailpn' ) );
		}

		return $data;
	}

	/**
	 * Test the connection to a Mailchimp account.
	 *
	 * @param string $api_key Mailchimp API key.
	 * @return array { success: bool, message: string }
	 */
	public static function test_connection( $api_key ) {
		$result = self::api_request( 'ping', $api_key );

		if ( is_wp_error( $result ) ) {
			return [
				'success' => false,
				'message' => $result->get_error_message(),
			];
		}

		if ( isset( $result['health_status'] ) ) {
			return [
				'success' => true,
				'message' => __( 'Connection successful.', 'mailpn' ),
			];
		}

		return [
			'success' => false,
			'message' => __( 'Unexpected response from Mailchimp.', 'mailpn' ),
		];
	}

	/**
	 * Fetch all lists (audiences) from Mailchimp.
	 *
	 * @param string $api_key Mailchimp API key.
	 * @return array|WP_Error List of lists.
	 */
	public static function fetch_lists( $api_key ) {
		$result = self::api_request( 'lists?count=100&fields=lists.id,lists.name,lists.stats', $api_key );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return isset( $result['lists'] ) ? $result['lists'] : [];
	}

	/**
	 * Fetch members from all Mailchimp lists, deduplicated by email.
	 *
	 * @param string $api_key Mailchimp API key.
	 * @param int    $offset  Pagination offset (across all lists combined).
	 * @param int    $limit   Number of members to return.
	 * @return array|WP_Error { contacts: array, total: int }
	 */
	public static function fetch_all_members( $api_key, $offset = 0, $limit = 25 ) {
		$lists = self::fetch_lists( $api_key );

		if ( is_wp_error( $lists ) ) {
			return $lists;
		}

		if ( empty( $lists ) ) {
			return [ 'contacts' => [], 'total' => 0 ];
		}

		// Sum total member counts for the total estimate
		$total = 0;
		foreach ( $lists as $list ) {
			$total += isset( $list['stats']['member_count'] ) ? intval( $list['stats']['member_count'] ) : 0;
		}

		// Fetch a batch of members from lists sequentially, skipping by offset
		$all_members = [];
		$seen_emails = [];
		$global_index = 0;
		$collected = 0;

		foreach ( $lists as $list ) {
			$list_id = isset( $list['id'] ) ? $list['id'] : '';
			if ( empty( $list_id ) ) {
				continue;
			}

			$list_member_count = isset( $list['stats']['member_count'] ) ? intval( $list['stats']['member_count'] ) : 0;
			if ( $list_member_count === 0 ) {
				continue;
			}

			// If this entire list is before our offset, skip it
			if ( $global_index + $list_member_count <= $offset ) {
				$global_index += $list_member_count;
				continue;
			}

			// Calculate local offset within this list
			$local_offset = max( 0, $offset - $global_index );
			$local_limit = $limit - $collected;

			$endpoint = sprintf(
				'lists/%s/members?count=%d&offset=%d&fields=members.id,members.email_address,members.merge_fields,members.status,members.list_id,members.unique_email_id,members.last_changed',
				$list_id,
				absint( $local_limit ),
				absint( $local_offset )
			);

			$result = self::api_request( $endpoint, $api_key );

			if ( is_wp_error( $result ) ) {
				$global_index += $list_member_count;
				continue;
			}

			$members = isset( $result['members'] ) ? $result['members'] : [];

			foreach ( $members as $member ) {
				$email = isset( $member['email_address'] ) ? strtolower( $member['email_address'] ) : '';
				if ( empty( $email ) || isset( $seen_emails[ $email ] ) ) {
					continue;
				}
				$seen_emails[ $email ] = true;
				$all_members[] = $member;
				$collected++;

				if ( $collected >= $limit ) {
					break 2;
				}
			}

			$global_index += $list_member_count;
		}

		return [
			'contacts' => $all_members,
			'total'    => $total,
		];
	}

	/**
	 * Fetch campaigns from Mailchimp.
	 *
	 * @param string $api_key Mailchimp API key.
	 * @param int    $offset  Pagination offset.
	 * @param int    $limit   Number of campaigns to fetch.
	 * @return array|WP_Error { campaigns: array, total: int }
	 */
	public static function fetch_campaigns( $api_key, $offset = 0, $limit = 10 ) {
		$endpoint = sprintf( 'campaigns?count=%d&offset=%d', absint( $limit ), absint( $offset ) );
		$result   = self::api_request( $endpoint, $api_key );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return [
			'campaigns' => isset( $result['campaigns'] ) ? $result['campaigns'] : [],
			'total'     => isset( $result['total_items'] ) ? intval( $result['total_items'] ) : 0,
		];
	}

	/**
	 * Fetch the HTML content of a Mailchimp campaign.
	 *
	 * @param string $api_key     Mailchimp API key.
	 * @param string $campaign_id Mailchimp campaign ID.
	 * @return string|WP_Error HTML content or WP_Error.
	 */
	public static function fetch_campaign_content( $api_key, $campaign_id ) {
		$endpoint = sprintf( 'campaigns/%s/content', sanitize_text_field( $campaign_id ) );
		$result   = self::api_request( $endpoint, $api_key );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( ! empty( $result['html'] ) ) {
			return $result['html'];
		}

		return '';
	}

	/**
	 * Fetch tags from all Mailchimp lists.
	 *
	 * @param string $api_key Mailchimp API key.
	 * @return array List of tag objects with id and name.
	 */
	public static function fetch_tags( $api_key ) {
		$lists = self::fetch_lists( $api_key );

		if ( is_wp_error( $lists ) || empty( $lists ) ) {
			return [];
		}

		$all_tags = [];
		$seen_names = [];

		foreach ( $lists as $list ) {
			$list_id = isset( $list['id'] ) ? $list['id'] : '';
			if ( empty( $list_id ) ) {
				continue;
			}

			$result = self::api_request( sprintf( 'lists/%s/tag-search', $list_id ), $api_key );

			if ( is_wp_error( $result ) || empty( $result['tags'] ) ) {
				continue;
			}

			foreach ( $result['tags'] as $tag ) {
				$name = isset( $tag['name'] ) ? $tag['name'] : '';
				if ( ! empty( $name ) && ! isset( $seen_names[ $name ] ) ) {
					$seen_names[ $name ] = true;
					$all_tags[] = [
						'id'  => isset( $tag['id'] ) ? $tag['id'] : '',
						'tag' => $name,
					];
				}
			}
		}

		return $all_tags;
	}

	/**
	 * Fetch tags for a specific list member.
	 *
	 * @param string $api_key         Mailchimp API key.
	 * @param string $list_id         Mailchimp list ID.
	 * @param string $subscriber_hash MD5 hash of the member's email (lowercase).
	 * @return array List of tag name strings.
	 */
	public static function fetch_contact_tags( $api_key, $list_id, $subscriber_hash ) {
		$endpoint = sprintf( 'lists/%s/members/%s/tags', sanitize_text_field( $list_id ), sanitize_text_field( $subscriber_hash ) );
		$result   = self::api_request( $endpoint, $api_key );

		if ( is_wp_error( $result ) || empty( $result['tags'] ) ) {
			return [];
		}

		$tag_names = [];
		foreach ( $result['tags'] as $tag ) {
			if ( isset( $tag['name'] ) ) {
				$tag_names[] = $tag['name'];
			}
		}

		return $tag_names;
	}

	/**
	 * Import a single Mailchimp contact into WordPress.
	 *
	 * Creates or updates the user and sets newsletter meta.
	 *
	 * @param array $contact              Mailchimp member data.
	 * @param array $list_mapping         Mapping of MC list IDs to WP roles.
	 * @param array $tag_mapping          Reserved for future use.
	 * @param bool  $enable_notifications Whether to enable notifications.
	 * @param array $mc_lists             Mailchimp list IDs the contact belongs to.
	 * @param array $mc_tags              Tag name strings.
	 * @return array { status: 'created'|'updated'|'skipped'|'error', message: string }
	 */
	public static function import_contact( $contact, $list_mapping = [], $tag_mapping = [], $enable_notifications = false, $mc_lists = [], $mc_tags = [] ) {
		$email = isset( $contact['email_address'] ) ? sanitize_email( $contact['email_address'] ) : '';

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

		$first_name = '';
		$last_name  = '';
		if ( isset( $contact['merge_fields'] ) ) {
			$first_name = isset( $contact['merge_fields']['FNAME'] ) ? sanitize_text_field( $contact['merge_fields']['FNAME'] ) : '';
			$last_name  = isset( $contact['merge_fields']['LNAME'] ) ? sanitize_text_field( $contact['merge_fields']['LNAME'] ) : '';
		}

		// Extract external updated timestamp for fast skip comparison
		$external_updated = isset( $contact['last_changed'] ) ? sanitize_text_field( $contact['last_changed'] ) : '';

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
			if ( $current_source !== 'mailchimp' ) {
				$needs_update = true;
			}
			if ( $enable_notifications && $current_notif !== 'on' ) {
				$needs_update = true;
			}

			if ( ! $needs_update ) {
				$existing_lists = get_user_meta( $existing_user_id, 'mailpn_user_list' );
				foreach ( $mc_lists as $mc_list_id ) {
					$list_post_id = self::get_or_create_list_for_mc_id( sanitize_text_field( $mc_list_id ) );
					if ( $list_post_id && ! in_array( $list_post_id, $existing_lists, false ) ) {
						$needs_update = true;
						break;
					}
				}
			}

			if ( ! $needs_update ) {
				$existing_tags = get_user_meta( $existing_user_id, 'mailpn_user_tag' );
				foreach ( $mc_tags as $tag ) {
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
			update_user_meta( $existing_user_id, 'mailpn_import_source', 'mailchimp' );
			update_user_meta( $existing_user_id, 'mailpn_import_date', time() );
			if ( ! empty( $external_updated ) ) {
				update_user_meta( $existing_user_id, 'mailpn_import_external_updated', $external_updated );
			}

			self::assign_lists_and_tags( $existing_user_id, $mc_lists, $mc_tags );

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
		update_user_meta( $user_id, 'mailpn_import_source', 'mailchimp' );
		update_user_meta( $user_id, 'mailpn_import_date', time() );
		if ( ! empty( $external_updated ) ) {
			update_user_meta( $user_id, 'mailpn_import_external_updated', $external_updated );
		}

		self::assign_lists_and_tags( $user_id, $mc_lists, $mc_tags );

		if ( class_exists( 'PN_Customers_Manager' ) ) {
			/**
			 * Action fired after a contact is imported from Mailchimp.
			 *
			 * @param int   $user_id The new WordPress user ID.
			 * @param array $contact The original Mailchimp contact data.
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
	 * @param array $mc_lists Mailchimp list IDs.
	 * @param array $mc_tags  Tag name strings.
	 */
	private static function assign_lists_and_tags( $user_id, $mc_lists = [], $mc_tags = [] ) {
		foreach ( $mc_lists as $mc_list_id ) {
			$list_post_id = self::get_or_create_list_for_mc_id( sanitize_text_field( $mc_list_id ) );
			if ( $list_post_id ) {
				$existing = get_user_meta( $user_id, 'mailpn_user_list' );
				if ( ! in_array( $list_post_id, $existing, false ) ) {
					add_user_meta( $user_id, 'mailpn_user_list', $list_post_id );
				}
			}
		}
		foreach ( $mc_tags as $tag ) {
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
	 * Get or create a mailpn_list post for a Mailchimp list ID.
	 *
	 * @param string $mc_list_id Mailchimp list (audience) ID.
	 * @param string $name       Optional list name for creation.
	 * @return int|false Post ID or false on failure.
	 */
	public static function get_or_create_list_for_mc_id( $mc_list_id, $name = '' ) {
		$existing = get_posts( [
			'post_type'   => 'mailpn_list',
			'meta_key'    => 'mailpn_list_mc_id',
			'meta_value'  => $mc_list_id,
			'numberposts' => 1,
			'post_status' => 'publish',
			'fields'      => 'ids',
		] );

		if ( ! empty( $existing ) ) {
			return $existing[0];
		}

		if ( empty( $name ) ) {
			/* translators: %s: Mailchimp list ID */
			$name = sprintf( __( 'MC List %s', 'mailpn' ), $mc_list_id );
		}

		$post_id = wp_insert_post( [
			'post_type'   => 'mailpn_list',
			'post_status' => 'publish',
			'post_title'  => sanitize_text_field( $name ),
		], true );

		if ( is_wp_error( $post_id ) ) {
			return false;
		}

		update_post_meta( $post_id, 'mailpn_list_source', 'mailchimp' );
		update_post_meta( $post_id, 'mailpn_list_mc_id', $mc_list_id );
		update_post_meta( $post_id, 'mailpn_list_created', time() );

		return $post_id;
	}

	/**
	 * Import a Mailchimp campaign as a mailpn_mail draft template.
	 *
	 * @param array  $campaign Mailchimp campaign data.
	 * @param string $html     Campaign HTML content.
	 * @return array { status: 'created'|'skipped'|'error', message: string, post_id: int }
	 */
	public static function import_campaign_as_template( $campaign, $html ) {
		$mc_id = isset( $campaign['id'] ) ? sanitize_text_field( $campaign['id'] ) : '';
		$name  = '';

		if ( isset( $campaign['settings']['title'] ) ) {
			$name = sanitize_text_field( $campaign['settings']['title'] );
		} elseif ( isset( $campaign['settings']['subject_line'] ) ) {
			$name = sanitize_text_field( $campaign['settings']['subject_line'] );
		}

		if ( empty( $name ) ) {
			$name = __( 'Imported Campaign', 'mailpn' );
		}

		if ( empty( $mc_id ) ) {
			return [
				'status'  => 'error',
				'message' => __( 'Campaign has no ID.', 'mailpn' ),
				'post_id' => 0,
			];
		}

		// Check for existing import
		$existing = get_posts( [
			'post_type'   => 'mailpn_mail',
			'meta_key'    => 'mailpn_import_mc_id',
			'meta_value'  => $mc_id,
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
		if ( isset( $campaign['settings']['subject_line'] ) && '' !== trim( (string) $campaign['settings']['subject_line'] ) ) {
			update_post_meta( $post_id, 'mailpn_subject', sanitize_text_field( $campaign['settings']['subject_line'] ) );
		}
		update_post_meta( $post_id, 'mailpn_import_source', 'mailchimp' );
		update_post_meta( $post_id, 'mailpn_import_mc_id', $mc_id );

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
