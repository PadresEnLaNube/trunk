<?php
/**
 * Secrets handling: exclusion from settings export/import and encryption
 * at rest for API keys and the SMTP password.
 *
 * Encryption uses sodium_crypto_secretbox with a key derived from the
 * wp-config.php salts, stored with an "enc:v1:" prefix. It is transparent
 * to the rest of the plugin through option filters: get_option() returns
 * the plain value, update_option()/add_option() store it encrypted.
 * If the salts in wp-config.php are rotated, stored secrets can no longer
 * be decrypted and must be re-entered. If sodium is unavailable, values
 * are stored as before (plain) rather than breaking sending/imports.
 *
 * @link       padresenlanube.com/
 * @since      1.0.121
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Secrets {

  const PREFIX = 'enc:v1:';

  public static function secret_keys() {
    return [
      'mailpn_smtp_password',
      'mailpn_bounce_imap_password',
      'mailpn_ac_api_key',
      'mailpn_mc_api_key',
      'mailpn_kl_api_key',
      'mailpn_br_api_key',
    ];
  }

  public static function is_secret_key($key) {
    return in_array($key, self::secret_keys(), true);
  }

  public static function register() {
    foreach (self::secret_keys() as $key) {
      add_filter('pre_update_option_' . $key, [__CLASS__, 'filter_encrypt'], 10, 3);
      add_filter('pre_add_option_' . $key, [__CLASS__, 'filter_encrypt_new'], 10, 2);
      add_filter('option_' . $key, [__CLASS__, 'filter_decrypt']);
    }
  }

  private static function available() {
    return function_exists('sodium_crypto_secretbox')
      && function_exists('sodium_crypto_secretbox_open')
      && defined('SODIUM_CRYPTO_SECRETBOX_NONCEBYTES')
      && defined('SODIUM_CRYPTO_SECRETBOX_KEYBYTES');
  }

  private static function key() {
    // 32 raw bytes for SODIUM_CRYPTO_SECRETBOX_KEYBYTES.
    return hash('sha256', wp_salt('auth') . '|' . wp_salt('secure_auth') . '|mailpn-secrets-v1', true);
  }

  public static function encrypt($value) {
    if (!is_string($value) || $value === '' || strpos($value, self::PREFIX) === 0) {
      return $value;
    }
    if (!self::available()) {
      return $value;
    }

    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $cipher = sodium_crypto_secretbox($value, $nonce, self::key());

    return self::PREFIX . base64_encode($nonce . $cipher);
  }

  public static function decrypt($value) {
    if (!is_string($value) || strpos($value, self::PREFIX) !== 0) {
      return $value;
    }
    if (!self::available()) {
      return '';
    }

    $raw = base64_decode(substr($value, strlen(self::PREFIX)), true);
    if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
      return '';
    }

    $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $cipher = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $plain = sodium_crypto_secretbox_open($cipher, $nonce, self::key());

    return $plain === false ? '' : $plain;
  }

  public static function filter_encrypt($value, $old_value, $option) {
    return self::encrypt($value);
  }

  public static function filter_encrypt_new($value, $option) {
    return self::encrypt($value);
  }

  public static function filter_decrypt($value) {
    return self::decrypt($value);
  }

  /**
   * One-time migration of plain-text secrets already in the options table.
   * Hooked on admin_init; exits early once done or if sodium is missing
   * (so it retries on a later load instead of marking itself complete).
   */
  public static function maybe_migrate() {
    if (get_option('mailpn_secrets_migrated_v1')) {
      return;
    }
    if (!self::available()) {
      return;
    }

    global $wpdb;
    foreach (self::secret_keys() as $key) {
      // Read the raw stored value, bypassing the decrypt filter.
      $raw = $wpdb->get_var($wpdb->prepare(
        "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
        $key
      ));
      if (is_string($raw) && $raw !== '' && strpos($raw, self::PREFIX) !== 0) {
        // update_option() re-encrypts through the pre_update filter.
        update_option($key, $raw);
      }
    }

    update_option('mailpn_secrets_migrated_v1', 1);
  }
}
