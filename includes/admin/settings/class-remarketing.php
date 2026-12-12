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

namespace Newsman\Admin\Settings;

use Newsman\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin configuration remarketing
 *
 * @class \Newsman\Admin\Settings\Remarketing
 */
class Remarketing extends Settings {
	/**
	 * Page nonce action
	 *
	 * @var string
	 */
	public $nonce_action = 'newsman-settings-remarketing';

	/**
	 * Form ID. The HTML hidden input name.
	 *
	 * @var string
	 */
	public $form_id = 'newsman_remarketing';

	/**
	 * Form fields
	 *
	 * @var array
	 */
	public $form_fields = array(
		'newsman_useremarketing',
		'newsman_remarketingid',
		'newsman_remarketinganonymizeip',
		'newsman_remarketingsendtelephone',
		'newsman_remarketingthemecartcompatibility',
		'newsman_remarketingproductattributes',
		'newsman_remarketingcustomerattributes',
		'newsman_remarketingordersave',
		'newsman_remarketingexportwordpresssubscribers',
		'newsman_remarketingexportwoocommercesubscribers',
	);

	/**
	 * Form fields shown only when their plugin is active, by form section.
	 *
	 * @var array
	 */
	public $section_form_fields = array(
		'woocommerce'        => array(
			'newsman_remarketingsendtelephone',
			'newsman_remarketingthemecartcompatibility',
			'newsman_remarketingordersave',
			'newsman_remarketingcustomerattributes',
		),
		'action_scheduler'   => array(
			'newsman_remarketingexportwordpresssubscribers',
			'newsman_remarketingexportwoocommercesubscribers',
		),
		'product_attributes' => array(
			'newsman_remarketingproductattributes',
		),
	);

	/**
	 * Customer attributes fetched from order
	 *
	 * @var array
	 */
	protected $customer_attributes = array(
		'billing_company'  => 'Billing Company',
		'billing_city'     => 'Billing City',
		'billing_state'    => 'Billing State/County',
		'billing_country'  => 'Billing Country',
		'shipping_company' => 'Shipping Company',
		'shipping_city'    => 'Shipping City',
		'shipping_state'   => 'Shipping State/County',
		'shipping_country' => 'Shipping Country',
	);

	/**
	 * Includes the html for the admin page.
	 *
	 * @return void
	 */
	public function include_page() {
		include_once plugin_dir_path( __FILE__ ) . '../../../src/backend-remarketing.php';
	}

	/**
	 * Process form
	 *
	 * @return void
	 */
	public function process_form() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized user', 'newsman' ) );
		}

		$form_id_value           = '';
		$this->valid_credentials = true;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( isset( $_POST[ $this->form_id ] ) && ! empty( $_POST[ $this->form_id ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$form_id_value = sanitize_text_field( wp_unslash( $_POST[ $this->form_id ] ) );
		}

		if ( 'Y' === $form_id_value ) {
			$this->init_form_values_from_post();
			$this->save_form_values();

			try {
				$available_lists = $this->retrieve_api_all_lists();
				if ( false === $available_lists ) {
					$this->valid_credentials = false;
				}
				$this->set_message_backend( 'updated', esc_html__( 'Options saved.', 'newsman' ) );
			} catch ( \Exception $e ) {
				$this->logger->log_exception( $e );
				$this->valid_credentials = false;
				$this->set_message_backend( 'error', esc_html__( 'Invalid Credentials. Please configure them in Settings tab.', 'newsman' ) . ' | ' . $e->getMessage() );
			}
		} else {
			$this->init_form_values_from_option();

			try {
				$available_lists = $this->retrieve_api_all_lists();
				if ( false === $available_lists ) {
					$this->valid_credentials = false;
				}
			} catch ( \Exception $e ) {
				$this->logger->log_exception( $e );
				$this->valid_credentials = false;
				$this->set_message_backend( 'error', esc_html__( 'Invalid Credentials. Please configure them in Settings tab.', 'newsman' ) . ' | ' . $e->getMessage() );
			}
		}
	}

	/**
	 * Get customer attributes
	 *
	 * @return array
	 */
	public function get_customer_attributes() {
		return apply_filters(
			'newsman_admin_settings_remarketing_customer_attributes',
			$this->customer_attributes
		);
	}

	/**
	 * Save admin configuration from form fields.
	 * Unschedule recurring hooks in Action Scheduler.
	 *
	 * @return array
	 * @deprecated since 3.5.0
	 */
	public function save_form_values() {
		$form_values = parent::save_form_values();

		return $form_values;
	}
}
