<?php
/**
 * Plugin URI: https://github.com/Newsman/WP-Plugin-NewsmanApp
 * Title: Newsman remarketing class.
 * Author: Newsman
 * Author URI: https://newsman.com
 * License: GPLv2 or later
 *
 * @package NewsmanApp for WordPress
 */

namespace Newsman\Admin;

use Newsman\Config;
use Newsman\Logger;
use Newsman\Subscribe\Segments;
use Newsman\Util\WooCommerceExist;
use Newsman\Util\ElementorExist;
use Newsman\Util\ContactForm7Exist;
use Newsman\Util\FlamingoExist;
use Newsman\Util\WPFormsExist;
use Newsman\Util\GravityFormsExist;
use Newsman\Util\ActionScheduler as NewsmanActionScheduler;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin settings class
 *
 * @class \Newsman\Admin\Settings
 */
class Settings {
	/**
	 * Config
	 *
	 * @var Config
	 */
	protected $config;

	/**
	 * Logger
	 *
	 * @var Logger
	 */
	protected $logger;

	/**
	 *  Woo Commerce Exists
	 *
	 * @var WooCommerceExist
	 */
	protected $woo_commerce_exists;

	/**
	 *  Action Scheduler Util
	 *
	 * @var NewsmanActionScheduler
	 */
	protected $action_scheduler;

	/**
	 *  Elementor Exists
	 *
	 * @var ElementorExist
	 */
	protected $elementor_exists;

	/**
	 *  Contact Form 7 Exists
	 *
	 * @var ContactForm7Exist
	 */
	protected $contact_form_7_exists;

	/**
	 *  WPForms Exists
	 *
	 * @var WPFormsExist
	 */
	protected $wpforms_exists;

	/**
	 *  Flamingo Exists
	 *
	 * @var FlamingoExist
	 */
	protected $flamingo_exists;

	/**
	 *  Gravity Forms Exists
	 *
	 * @var GravityFormsExist
	 */
	protected $gravity_forms_exists;

	/**
	 * Page nonce action
	 *
	 * @var string
	 */
	public $nonce_action = 'newsman-settings';

	/**
	 * New nonce for the page
	 *
	 * @var string
	 */
	public $new_nonce = '';

	/**
	 * Form ID. The HTML hidden input name.
	 *
	 * @var string
	 */
	public $form_id = '';

	/**
	 * Form fields
	 *
	 * @var array
	 */
	public $form_fields = array();

	/**
	 * Form fields shown only in some cases, by form section: section name => field names.
	 *
	 * The page shows a section only when its plugin is active (WooCommerce, Elementor, ...). When
	 * the submitted form did not show a section, saving keeps the stored values of its fields.
	 *
	 * @var array
	 */
	public $section_form_fields = array();

	/**
	 * Form fields that the last init_form_values_from_post() found not shown, so not saved.
	 *
	 * @var array
	 */
	protected $not_shown_form_fields = array();

	/**
	 * Form values
	 *
	 * @var array
	 */
	public $form_values = array();

	/**
	 * Is valid credentials
	 *
	 * @var bool
	 */
	public $valid_credentials = true;

	/**
	 * Messages
	 *
	 * @var array
	 */
	public $messages = array();

	/**
	 * Class construct
	 */
	public function __construct() {
		$this->config                = Config::init();
		$this->logger                = Logger::init();
		$this->woo_commerce_exists   = new WooCommerceExist();
		$this->action_scheduler      = new NewsmanActionScheduler();
		$this->elementor_exists      = new ElementorExist();
		$this->contact_form_7_exists = new ContactForm7Exist();
		$this->wpforms_exists        = new WPFormsExist();
		$this->flamingo_exists       = new FlamingoExist();
		$this->gravity_forms_exists  = new GravityFormsExist();
	}

	/**
	 * Is OAuth allow or redirect.
	 *
	 * @param bool $inside_oauth In OAuth process than redirect.
	 * @return void
	 */
	public function is_oauth( $inside_oauth = false ) {
		if ( $inside_oauth ) {
			if ( ! empty( get_option( 'newsman_userid' ) ) ) {
				wp_safe_redirect( admin_url( 'admin.php?page=NewsmanSettings' ) );
			}

			return;
		}

		if ( empty( get_option( 'newsman_userid' ) ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=NewsmanOauth' ) );
		}
	}

	/**
	 * Set message
	 *
	 * @param string $status The status of the message (the css class of the message).
	 * @param string $message The actual message.
	 * @return void
	 */
	public function set_message_backend( $status, $message ) {
		$this->messages[] = array(
			'status'  => $status,
			'message' => $message,
		);
	}

	/**
	 * Returns messages for backend.
	 *
	 * @return array The messages array
	 */
	public function get_backend_messages() {
		return $this->messages;
	}

	/**
	 * Call API get all lists by current API user ID
	 *
	 * @param null|int|string $user_id API user ID.
	 * @param null|string     $api_key API key.
	 * @return array|false
	 */
	public function retrieve_api_all_lists( $user_id = null, $api_key = null ) {
		try {
			if ( null === $user_id ) {
				$user_id = $this->config->get_user_id();
			}
			if ( null === $api_key ) {
				$api_key = $this->config->get_api_key();
			}

			$context = new \Newsman\Service\Context\Configuration\User();
			$context->set_user_id( $user_id )
				->set_api_key( $api_key );
			$get_list_all = new \Newsman\Service\Configuration\GetListAll();
			$lists_data   = $get_list_all->execute( $context );
			return apply_filters(
				'newsman_admin_settings_retrieve_api_all_lists',
				$lists_data,
				array(
					'user_id' => $user_id,
					'api_key' => $api_key,
				)
			);
		} catch ( \Exception $e ) {
			$this->logger->log_exception( $e );
			return false;
		}
	}

	/**
	 * Get the list of segments for a Newsman list, as `[ ['segment_id' => ..., 'segment_name' => ...], ... ]`.
	 *
	 * Reads through the per-blog Segments cache (populated by one bulk
	 * `segment.all?list_id=all` call) and reshapes the entry for `$list_id` into
	 * the legacy template format. `$user_id` / `$api_key` are accepted for
	 * back-compat but ignored — `Segments::get_by_list()` sources credentials
	 * from Config like every other read-through caller.
	 *
	 * @param string          $list_id API list ID.
	 * @param null|int|string $user_id Unused. Kept for back-compat.
	 * @param null|string     $api_key Unused. Kept for back-compat.
	 * @return array|false
	 */
	public function retrieve_api_all_segments( $list_id, $user_id = null, $api_key = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		try {
			$by_list  = Segments::get_by_list( get_current_blog_id() );
			$list_key = (string) $list_id;
			$segments = isset( $by_list[ $list_key ] ) && is_array( $by_list[ $list_key ] )
				? $by_list[ $list_key ]
				: array();

			$segments_data = array();
			foreach ( $segments as $segment_id => $segment_name ) {
				$segments_data[] = array(
					'segment_id'   => (string) $segment_id,
					'segment_name' => (string) $segment_name,
				);
			}

			return apply_filters(
				'newsman_admin_settings_retrieve_api_all_segments',
				$segments_data,
				array(
					'list_id' => $list_id,
					'user_id' => $user_id,
					'api_key' => $api_key,
				)
			);
		} catch ( \Exception $e ) {
			$this->logger->log_exception( $e );
			return false;
		}
	}

	/**
	 * Call API get all SMS lists by current API user ID
	 *
	 * @param null|int|string $user_id API user ID.
	 * @param null|string     $api_key API key.
	 * @return array|false
	 */
	public function retrieve_api_sms_all_lists( $user_id = null, $api_key = null ) {
		try {
			if ( null === $user_id ) {
				$user_id = $this->config->get_user_id();
			}
			if ( null === $api_key ) {
				$api_key = $this->config->get_api_key();
			}

			$blog_id      = get_current_blog_id();
			$user_id_int  = (int) $user_id;
			$cached_lists = $user_id_int > 0 ? \Newsman\Subscribe\SmsLists_Transient::get( $blog_id, $user_id_int ) : null;
			if ( null !== $cached_lists ) {
				/** This filter is documented in this method */
				return apply_filters(
					'newsman_admin_settings_retrieve_api_sms_all_lists',
					$cached_lists,
					array(
						'user_id' => $user_id,
						'api_key' => $api_key,
					)
				);
			}

			$context = new \Newsman\Service\Context\Configuration\User();
			$context->set_user_id( $user_id )
				->set_api_key( $api_key );
			$get_sms_list_all = new \Newsman\Service\Configuration\Sms\GetListAll();
			$lists_data       = $get_sms_list_all->execute( $context );

			if ( $user_id_int > 0 && is_array( $lists_data ) ) {
				\Newsman\Subscribe\SmsLists_Transient::save( $blog_id, $user_id_int, $lists_data );
			}

			return apply_filters(
				'newsman_admin_settings_retrieve_api_sms_all_lists',
				$lists_data,
				array(
					'user_id' => $user_id,
					'api_key' => $api_key,
				)
			);
		} catch ( \Exception $e ) {
			$this->logger->log_exception( $e );
			// Stale-on-error: serve the persistent last-known-good payload if
			// any exists, instead of returning false (which surfaces as a "Could
			// not get the lists or the segments" admin notice on the Sync page).
			if ( ! empty( $user_id_int ) && $user_id_int > 0 ) {
				$stale = \Newsman\Subscribe\SmsLists_Transient::get_stale( $blog_id, $user_id_int );
				if ( is_array( $stale ) ) {
					return apply_filters(
						'newsman_admin_settings_retrieve_api_sms_all_lists',
						$stale,
						array(
							'user_id' => $user_id,
							'api_key' => $api_key,
						)
					);
				}
			}
			return false;
		}
	}

	/**
	 * Call API set feed on list
	 *
	 * @param string $list_id List ID.
	 * @param string $url URL of feed.
	 * @param string $website Website URL.
	 * @param string $type Type of the feed.
	 * @param bool   $return_id Is return the ID of the feed.
	 * @return array|false
	 */
	public function set_feed_on_list( $list_id, $url, $website, $type = 'fixed', $return_id = false ) {
		try {
			if ( null === $list_id ) {
				$list_id = $this->get_config()->get_list_id();
			}

			$context = new \Newsman\Service\Context\Configuration\SetFeedOnList();
			$context->set_list_id( $list_id )
				->set_url( $url )
				->set_website( $website )
				->set_type( $type )
				->set_return_id( $return_id );
			$context = apply_filters(
				'newsman_admin_settings_set_feed_on_list_context',
				$context,
				array(
					'list_id'   => $list_id,
					'url'       => $url,
					'website'   => $website,
					'type'      => $type,
					'return_id' => $return_id,
				)
			);

			$set_feed = new \Newsman\Service\Configuration\SetFeedOnList();
			$result   = $set_feed->execute( $context );
			return apply_filters(
				'newsman_admin_settings_set_feed_on_list',
				$result,
				array(
					'list_id'   => $list_id,
					'url'       => $url,
					'website'   => $website,
					'type'      => $type,
					'return_id' => $return_id,
				)
			);
		} catch ( \Exception $e ) {
			$this->logger->log_exception( $e );
			return false;
		}
	}

	/**
	 * Get existing authenticate token or generate a new one if it doesn't exist.
	 *
	 * @return string
	 */
	public function ensure_authenticate_token() {
		$token = get_option( 'newsman_authenticate_token' );
		if ( ! empty( $token ) ) {
			return $token;
		}

		$token = \Newsman\Util\RandomPassword::generate( 32 );
		update_option( 'newsman_authenticate_token', $token, Config::AUTOLOAD_OPTIONS );

		return $token;
	}

	/**
	 * Call API save list integration setup
	 *
	 * @param string $list_id List ID.
	 * @param string $api_url URL where Newsman calls the exposed API.
	 * @param string $api_key Authorization key for API access.
	 * @return bool|array
	 */
	public function save_list_integration_setup( $list_id, $api_url, $api_key ) {
		try {
			if ( null === $list_id ) {
				$list_id = $this->get_config()->get_list_id();
			}

			$payload = array(
				'api_url'                   => $api_url,
				'api_key'                   => $api_key,
				'plugin_version'            => defined( 'NEWSMAN_VERSION' ) ? NEWSMAN_VERSION : '',
				// phpcs:ignore Squiz.PHP.CommentedOutCode.Found -- kept for reference.
				// 'platform_name'             => 'WordPress',
				'platform_version'          => get_bloginfo( 'version' ),
				'platform_language'         => 'PHP',
				'platform_language_version' => phpversion(),
				'platform_server_ip'        => ( new \Newsman\Util\ServerIpResolver() )->resolve(),
			);

			if ( ! $this->is_woo_commerce_exists() ) {
				$payload['platform_has_products'] = 0;
			}

			$context = new \Newsman\Service\Context\Configuration\SaveListIntegrationSetup();
			$context->set_list_id( $list_id )
				// phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- API parameter value, not display text.
				->set_integration( 'wordpress' )
				->set_payload( $payload );
			$context = apply_filters(
				'newsman_admin_settings_save_list_integration_setup_context',
				$context,
				array(
					'list_id' => $list_id,
					'api_url' => $api_url,
					'api_key' => $api_key,
				)
			);

			$service = new \Newsman\Service\Configuration\Integration\SaveListIntegrationSetup();
			$result  = $service->execute( $context );
			return apply_filters(
				'newsman_admin_settings_save_list_integration_setup',
				$result,
				array(
					'list_id' => $list_id,
					'api_url' => $api_url,
					'api_key' => $api_key,
				)
			);
		} catch ( \Exception $e ) {
			$this->logger->log_exception( $e );
			return false;
		}
	}

	/**
	 * Call API update feed and set authorize header name and secret
	 *
	 * @param string $list_id List ID.
	 * @param string $feed_id Feed ID.
	 * @param string $auth_name Authorize header name.
	 * @param string $auth_value Authorize header value.
	 * @return false|string|array
	 */
	protected function update_feed_authorize( $list_id, $feed_id, $auth_name, $auth_value ) {
		try {
			if ( null === $list_id ) {
				$list_id = $this->get_config()->get_list_id();
			}

			$properties = array(
				'auth_header_name'  => $auth_name,
				'auth_header_value' => $auth_value,
			);

			$context = new \Newsman\Service\Context\Configuration\UpdateFeed();
			$context->set_list_id( $list_id )
				->set_feed_id( $feed_id )
				->set_properties( $properties );
			$set_feed = new \Newsman\Service\Configuration\UpdateFeed();
			return $set_feed->execute( $context );
		} catch ( \Exception $e ) {
			$this->logger->log_exception( $e );
			return false;
		}
	}

	/**
	 * Update export authorize header options
	 *
	 * @param string $auth_name Authorize header name.
	 * @param string $auth_value Authorize header value.
	 * @return void
	 */
	protected function update_export_authorize_header( $auth_name, $auth_value ) {
		update_option( 'newsman_export_authorize_header_name', $auth_name, Config::AUTOLOAD_OPTIONS );
		update_option( 'newsman_export_authorize_header_key', $auth_value, Config::AUTOLOAD_OPTIONS );
	}

	/**
	 * Generates a random string containing lowercase letters (a-z) and hyphens (-).
	 * Suitable for use as an HTTP header name.
	 *
	 * @param int $length The length of the random string to generate. Default is 16.
	 * @param int $recursion_depth Tracks recursion depth to prevent infinite loops. Don't set manually.
	 * @return string The randomly generated string.
	 */
	protected function generate_random_header_name( $length = 16, $recursion_depth = 0 ) {
		// Prevent infinite recursion - limit to 3 levels.
		if ( $recursion_depth > 3 ) {
			$characters = 'abcdefghijklmnopqrstuvwxyz';
			return substr( str_shuffle( $characters ), 0, $length );
		}

		$characters        = 'abcdefghijklmnopqrstuvwxyz-';
		$characters_length = strlen( $characters );
		$random_string     = '';

		for ( $i = 0; $i < $length; $i++ ) {
			$random_string .= $characters[ wp_rand( 0, $characters_length - 1 ) ];
		}

		// Ensure the string doesn't start or end with a hyphen, and doesn't have consecutive hyphens.
		$random_string = ltrim( $random_string, '-' );
		$random_string = rtrim( $random_string, '-' );
		$random_string = preg_replace( '/-{2,}/', '-', $random_string );

		// If after cleanup the string is too short, append some random letters.
		if ( strlen( $random_string ) < $length / 2 ) {
			$additional     = $this->generate_random_header_name(
				$length - strlen( $random_string ),
				$recursion_depth + 1
			);
			$random_string .= $additional;
		}

		return $random_string;
	}

	/**
	 * Generate a random alphanumeric password.
	 *
	 * @param int $length Password length.
	 * @return string
	 * @deprecated Use \Newsman\Util\RandomPassword::generate() instead.
	 */
	protected function generate_random_password( $length = 16 ) {
		$lowercase = 'abcdefghijklmnopqrstuvwxyz';
		$uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
		$numbers   = '0123456789';

		// Combine all characters.
		$all_chars    = $lowercase . $uppercase . $numbers;
		$chars_length = strlen( $all_chars );

		$password = '';
		for ( $i = 0; $i < $length; $i++ ) {
			$password .= $all_chars[ wp_rand( 0, $chars_length - 1 ) ];
		}

		// Ensure password has at least one character from each required set.
		$has_lowercase = preg_match( '/[a-z]/', $password );
		$has_uppercase = preg_match( '/[A-Z]/', $password );
		$has_number    = preg_match( '/[0-9]/', $password );

		// Replace characters if any required type is missing.
		if ( ! $has_lowercase ) {
			$password[ wp_rand( 0, $length - 1 ) ] = $lowercase[ wp_rand( 0, strlen( $lowercase ) - 1 ) ];
		}

		if ( ! $has_uppercase ) {
			$password[ wp_rand( 0, $length - 1 ) ] = $uppercase[ wp_rand( 0, strlen( $uppercase ) - 1 ) ];
		}

		if ( ! $has_number ) {
			$password[ wp_rand( 0, $length - 1 ) ] = $numbers[ wp_rand( 0, strlen( $numbers ) - 1 ) ];
		}

		return $password;
	}

	/**
	 * Is valid API credentials
	 *
	 * @param null|int|string $user_id API user ID.
	 * @param null|string     $api_key API key.
	 *
	 * @return bool
	 */
	public function is_valid_credentials( $user_id = null, $api_key = null ) {
		return ( false !== $this->retrieve_api_all_lists( $user_id, $api_key ) );
	}

	/**
	 * API get remarketing settings
	 *
	 * @param string      $list_id List ID.
	 * @param null|string $user_id User ID.
	 * @param null|string $api_key API key.
	 * @return array|false
	 */
	public function get_remarketing_settings( $list_id, $user_id = null, $api_key = null ) {
		try {
			if ( null === $user_id ) {
				$user_id = $this->config->get_user_id();
			}
			if ( null === $api_key ) {
				$api_key = $this->config->get_api_key();
			}

			$context = new \Newsman\Service\Context\Configuration\EmailList();
			$context->set_user_id( $user_id )
				->set_api_key( $api_key )
				->set_list_id( $list_id );
			$get_settings = new \Newsman\Service\Configuration\Remarketing\GetSettings();
			return $get_settings->execute( $context );
		} catch ( \Exception $e ) {
			$this->logger->log_exception( $e );
			return false;
		}
	}

	/**
	 * Get page's current nonce
	 *
	 * @return string
	 */
	public function get_current_nonce() {
		$nonce = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_REQUEST['_wpnonce'] ) && ! empty( $_REQUEST['_wpnonce'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$nonce = sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) );
		}
		return $nonce;
	}

	/**
	 * Validate current nonce on page.
	 * Every POST needs the nonce, so a field the page reads outside the listed
	 * parameters (a second submit button) cannot be forged either.
	 *
	 * @param array $request_parameters Names of the GET or POST parameters that trigger the nonce validation.
	 * @return bool
	 */
	public function validate_nonce( $request_parameters = array() ) {
		$has_parameters = isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) );
		foreach ( $request_parameters as $name ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_REQUEST[ $name ] ) ) {
				$has_parameters = true;
				break;
			}
		}

		$nonce = $this->get_current_nonce();
		if ( ! empty( $nonce ) || $has_parameters ) {
			return wp_verify_nonce( $nonce, $this->nonce_action ) ? true : false;
		}
		return true;
	}

	/**
	 * Create a new nonce for page (current rendered page)
	 *
	 * @return string
	 */
	public function create_nonce() {
		$this->new_nonce = wp_create_nonce( $this->nonce_action );
		wp_nonce_field( $this->nonce_action, '_wpnonce', false );
		return $this->new_nonce;
	}

	/**
	 * Print the hidden input that tells the save the form shows a section.
	 *
	 * Every form prints the section "form", so that a save can tell a form that shows none of the
	 * optional sections from a form posted without these inputs.
	 *
	 * @param string $section Section name, a key of $section_form_fields or "form".
	 * @return void
	 */
	public function the_shown_section_input( $section ) {
		echo '<input type="hidden" name="newsman_shown_sections[]" value="' . esc_attr( $section ) . '" />';
	}

	/**
	 * Form fields of the sections that the submitted form did not show.
	 *
	 * A form posted without the newsman_shown_sections inputs saves every field, as before.
	 *
	 * @return array
	 */
	public function get_not_shown_form_fields() {
		$fields = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! empty( $this->section_form_fields ) && isset( $_POST['newsman_shown_sections'] ) && is_array( $_POST['newsman_shown_sections'] ) ) {
			$shown = array();
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			foreach ( wp_unslash( $_POST['newsman_shown_sections'] ) as $value ) {
				if ( is_scalar( $value ) ) {
					$shown[] = sanitize_text_field( (string) $value );
				}
			}
			foreach ( $this->section_form_fields as $section => $names ) {
				if ( ! in_array( (string) $section, $shown, true ) ) {
					$fields = array_merge( $fields, (array) $names );
				}
			}
		}

		return apply_filters( 'newsman_admin_settings_not_shown_form_fields', array_values( array_unique( $fields ) ), $this );
	}

	/**
	 * Initialize form values from POST variable
	 *
	 * @return void
	 */
	public function init_form_values_from_post() {
		$this->form_fields = apply_filters(
			'newsman_admin_settings_init_form_values_from_post_before',
			$this->get_form_fields()
		);

		$this->not_shown_form_fields = $this->get_not_shown_form_fields();
		foreach ( $this->get_form_fields() as $name ) {
			if ( in_array( $name, $this->not_shown_form_fields, true ) ) {
				// The submitted form did not show this field: keep the stored value.
				$this->form_values[ $name ] = get_option( $name );
				continue;
			}

			$this->form_values[ $name ] = '';

			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( isset( $_POST[ $name ] ) && ! empty( $_POST[ $name ] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Missing
				if ( is_array( $_POST[ $name ] ) ) {
					$this->form_values[ $name ] = array();
					// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					foreach ( $_POST[ $name ] as $key => $value ) {
						$this->form_values[ $name ][ $key ] = sanitize_text_field( wp_unslash( $value ) );
					}
				} else {
					// phpcs:ignore WordPress.Security.NonceVerification.Missing
					$this->form_values[ $name ] = sanitize_text_field( wp_unslash( $_POST[ $name ] ) );
				}
			}
		}
		$this->set_form_values(
			apply_filters(
				'newsman_admin_settings_init_form_values_from_post_after',
				$this->get_form_values(),
				array( 'form_fields' => $this->get_form_fields() )
			)
		);
	}

	/**
	 * Initialize form values from configuration options
	 *
	 * @return void
	 */
	public function init_form_values_from_option() {
		foreach ( $this->get_form_fields() as $name ) {
			$this->form_values[ $name ] = get_option( $name );
		}
		$this->set_form_values(
			apply_filters(
				'newsman_admin_settings_init_form_values_from_option',
				$this->get_form_values(),
				array( 'form_fields' => $this->get_form_fields() )
			)
		);
	}

	/**
	 * Save admin configuration from form fields
	 *
	 * @return array
	 */
	public function save_form_values() {
		$this->set_form_fields(
			apply_filters(
				'newsman_admin_settings_save_form_values_before',
				$this->get_form_fields()
			)
		);

		foreach ( $this->get_form_fields() as $name ) {
			if ( in_array( $name, $this->not_shown_form_fields, true ) ) {
				continue;
			}
			if ( isset( $this->form_values[ $name ] ) ) {
				if ( is_array( $this->form_values[ $name ] ) ) {
					update_option(
						esc_html( $name ),
						$this->escape_form_value( $this->form_values[ $name ] ),
						Config::AUTOLOAD_OPTIONS
					);
				} else {
					update_option(
						esc_html( $name ),
						esc_html( $this->form_values[ $name ] ),
						Config::AUTOLOAD_OPTIONS
					);
				}
			}
		}

		$this->set_form_values(
			apply_filters(
				'newsman_admin_settings_save_form_values_after',
				$this->get_form_values(),
				array( 'form_fields' => $this->get_form_fields() )
			)
		);

		return $this->form_values;
	}

	/**
	 * Recursively escapes form values
	 *
	 * Processes single values or nested arrays, applying WordPress escaping
	 * functions to prevent security issues with user input.
	 *
	 * @param mixed  $value The value or array to be escaped.
	 * @param string $context The context for escaping ('attr', 'html', 'url', 'textarea', etc).
	 * @return mixed The escaped value or array.
	 */
	public function escape_form_value( $value, $context = 'html' ) {
		// If value is null, return it as is.
		if ( null === $value ) {
			return $value;
		}

		// Handle array values recursively.
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $item ) {
				$value[ $key ] = $this->escape_form_value( $item, $context );
			}
			return $value;
		}

		// Handle scalar values based on context.
		switch ( $context ) {
			case 'attr':
				return esc_attr( $value );
			case 'url':
				return esc_url( $value );
			case 'textarea':
				return esc_textarea( $value );
			case 'js':
				return esc_js( $value );
			case 'raw':
				return $value;
			case 'html':
			default:
				return esc_html( $value );
		}
	}

	/**
	 * Get \Newsman\Config
	 *
	 * @return Config|null Newsman config.
	 */
	public function get_config() {
		return $this->config;
	}

	/**
	 * Woo Commerce exists
	 *
	 * @return bool
	 */
	public function is_woo_commerce_exists() {
		return $this->woo_commerce_exists->exist();
	}

	/**
	 * Action Scheduler exists
	 *
	 * @return bool
	 */
	public function is_action_scheduler_exists() {
		return $this->action_scheduler->exist();
	}

	/**
	 * Elementor exists.
	 *
	 * Returns true when core Elementor (free or Pro) is loaded — the Newsman
	 * developer toggle is rendered whenever any Elementor is present, even though
	 * the actual integration only activates with Elementor Pro.
	 *
	 * @return bool
	 */
	public function is_elementor_exists() {
		return $this->elementor_exists->core_exist();
	}

	/**
	 * Contact Form 7 exists.
	 *
	 * Used by the backend settings template to gate the "Use Contact Form 7 Integration"
	 * toggle so the row only renders when the plugin is actually present.
	 *
	 * @return bool
	 */
	public function is_contact_form_7_exists() {
		return $this->contact_form_7_exists->exist();
	}

	/**
	 * WPForms exists.
	 *
	 * Used by the backend settings template to gate the "Use WPForms Integration"
	 * toggle so the row only renders when the plugin is actually present.
	 *
	 * @return bool
	 */
	public function is_wpforms_exists() {
		return $this->wpforms_exists->exist();
	}

	/**
	 * Flamingo exists.
	 *
	 * Required for the CF7 "Export Subscribers from Form Submissions" option since
	 * Flamingo is what persists CF7 submissions to `flamingo_inbound` for later export.
	 *
	 * @return bool
	 */
	public function is_flamingo_exists() {
		return $this->flamingo_exists->exist();
	}

	/**
	 * Gravity Forms exists.
	 *
	 * Used by the backend settings template to gate the "Use Gravity Forms Integration"
	 * toggle so the row only renders when the plugin is actually present.
	 *
	 * @return bool
	 */
	public function is_gravity_forms_exists() {
		return $this->gravity_forms_exists->exist();
	}

	/**
	 * Elementor Pro exists.
	 *
	 * Required for the Elementor "Export Subscribers from Form Submissions" option since
	 * the Form widget (and its submissions table `wp_e_submissions`) only ship in Pro.
	 *
	 * @return bool
	 */
	public function is_elementor_pro_exists() {
		return $this->elementor_exists->exist();
	}

	/**
	 * Set form fields
	 *
	 * @param array $form_fields Set form fields.
	 * @return void
	 */
	public function set_form_fields( $form_fields ) {
		$form_fields       = apply_filters(
			'newsman_admin_settings_set_form_fields',
			$form_fields
		);
		$this->form_fields = $form_fields;
	}

	/**
	 * Get form fields
	 *
	 * @return array
	 */
	public function get_form_fields() {
		return apply_filters(
			'newsman_admin_settings_get_form_fields',
			$this->form_fields
		);
	}

	/**
	 * Set form values
	 *
	 * @param array $form_values Set form values.
	 * @return void
	 */
	public function set_form_values( $form_values ) {
		$form_values       = apply_filters(
			'newsman_admin_settings_set_form_values',
			$form_values
		);
		$this->form_values = $form_values;
	}

	/**
	 * Get form values
	 *
	 * @return array
	 */
	public function get_form_values() {
		return apply_filters(
			'newsman_admin_settings_get_form_values',
			$this->form_values
		);
	}

	/**
	 * Set form value by name
	 *
	 * @param string     $name Name of value.
	 * @param mixed|null $value Value to set.
	 * @return $this
	 */
	public function set_form_value( $name, $value ) {
		$value = apply_filters(
			'newsman_admin_settings_set_form_value_' . $name,
			$value
		);

		$this->form_values[ $name ] = $value;
		return $this;
	}

	/**
	 * Get form value by name
	 *
	 * @param string $name Name of value.
	 * @return mixed|null
	 */
	public function get_form_value( $name ) {
		$value = apply_filters( 'newsman_admin_settings_get_form_value_' . $name, $this->form_values[ $name ] );
		return $value;
	}

	/**
	 * Get admin action URL with added nonce.
	 *
	 * @param string      $action WP admin action.
	 * @param string      $redirect_to Redirect URL.
	 * @param string|bool $action_nonce Nonce namespace.
	 * @return string
	 */
	public function get_action_nonce_url( $action, $redirect_to, $action_nonce = false ) {
		if ( false === $action_nonce ) {
			$action_nonce = $action;
		}
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'      => $action,
					'redirect_to' => rawurlencode( $redirect_to ),
				),
				admin_url( 'admin.php' )
			),
			$action_nonce
		);
	}

	/**
	 * Has single action schedule
	 *
	 * @return bool
	 */
	public function is_single_action_schedule() {
		return $this->action_scheduler->exist() && $this->action_scheduler->is_single_action();
	}
}
