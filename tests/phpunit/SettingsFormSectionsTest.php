<?php
/**
 * Tests that saving a settings page keeps the options of the sections the page did not show.
 *
 * @package NewsmanApp for WordPress
 */

use Newsman\Admin\Settings\Remarketing;
use Newsman\Admin\Settings\Settings;
use Newsman\Admin\Settings\Sms;

/**
 * Each test renders a real settings page, posts the rendered form back as a browser would (checked
 * checkboxes, selected options, text values) and checks every stored option.
 */
class SettingsFormSectionsTest extends NewsmanTestCase {
	/**
	 * Every plugin the Settings page looks for, active.
	 *
	 * @var array
	 */
	private $all_active = array(
		'woocommerce'      => true,
		'action_scheduler' => true,
		'elementor'        => true,
		'elementor_pro'    => true,
		'contact_form_7'   => true,
		'flamingo'         => true,
		'wpforms'          => true,
		'gravity_forms'    => true,
	);

	/**
	 * Log in as an administrator and fake the NewsMAN API.
	 */
	public function set_up() {
		parent::set_up();
		wp_set_current_user( $this->create_user( 'administrator', 'admin@example.org', 'Site', 'Admin' ) );
		add_filter( 'pre_http_request', array( $this, 'fake_newsman_api' ), 10, 3 );
		add_filter( 'newsman_admin_settings_retrieve_api_all_lists', array( $this, 'fake_lists' ) );
		add_filter( 'newsman_admin_settings_retrieve_api_sms_all_lists', array( $this, 'fake_sms_lists' ) );
	}

	/**
	 * Restore the request globals.
	 */
	public function tear_down() {
		$_GET     = array();
		$_POST    = array();
		$_REQUEST = array();
		unset( $_SERVER['REQUEST_METHOD'] );
		wp_set_current_user( 0 );
		parent::tear_down();
	}

	/**
	 * Every NewsMAN API call answers an empty list: no request leaves the test.
	 *
	 * @param false|array $pre  Short-circuit value.
	 * @param array       $args Request arguments.
	 * @param string      $url  Request URL.
	 * @return array
	 */
	public function fake_newsman_api( $pre, $args, $url ) {
		unset( $pre, $args, $url );
		return array(
			'headers'  => array(),
			'cookies'  => array(),
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'body'     => '[]',
		);
	}

	/**
	 * The email lists of the fake account.
	 *
	 * @return array
	 */
	public function fake_lists() {
		return array(
			array(
				'list_id'   => '1',
				'list_name' => 'Main',
			),
		);
	}

	/**
	 * The SMS lists of the fake account: 5 and 6.
	 *
	 * @return array
	 */
	public function fake_sms_lists() {
		return array(
			array(
				'list_id'   => '5',
				'list_name' => 'SMS five',
			),
			array(
				'list_id'   => '6',
				'list_name' => 'SMS six',
			),
		);
	}

	/**
	 * Cases for the Settings page: plugins active, sections the page must not show.
	 *
	 * @return array
	 */
	public function settings_cases() {
		$cases            = array(
			'all plugins active' => array( array(), array() ),
			'no plugin active'   => array(
				array_keys( $this->all_active ),
				array( 'woocommerce', 'developer_woocommerce', 'action_scheduler', 'elementor', 'elementor_pro', 'contact_form_7', 'flamingo', 'wpforms', 'gravity_forms' ),
			),
		);
		$hidden_by_plugin = array(
			'woocommerce'      => array( 'woocommerce', 'developer_woocommerce', 'action_scheduler' ),
			'action_scheduler' => array( 'action_scheduler' ),
			'elementor'        => array( 'elementor', 'elementor_pro' ),
			'elementor_pro'    => array( 'elementor_pro' ),
			'contact_form_7'   => array( 'contact_form_7', 'flamingo' ),
			'flamingo'         => array( 'flamingo' ),
			'wpforms'          => array( 'wpforms' ),
			'gravity_forms'    => array( 'gravity_forms' ),
		);
		foreach ( $hidden_by_plugin as $plugin => $sections ) {
			$cases[ 'without ' . $plugin ] = array( array( $plugin ), $sections );
		}
		return $cases;
	}

	/**
	 * Saving the Settings page keeps the options of the sections it did not show, saves the others.
	 *
	 * @dataProvider settings_cases
	 * @param array $inactive        Plugins not active.
	 * @param array $hidden_sections Sections the page must not show.
	 */
	public function test_settings_save_keeps_options_of_sections_not_shown( $inactive, $hidden_sections ) {
		$active = $this->all_active;
		foreach ( $inactive as $plugin ) {
			$active[ $plugin ] = false;
		}
		$this->check_save_keeps_hidden_sections( Settings::class, 'src/backend-settings.php', $active, $hidden_sections );
	}

	/**
	 * Saving the Remarketing page keeps the WooCommerce options when WooCommerce is not active.
	 */
	public function test_remarketing_save_without_woocommerce_keeps_its_options() {
		$active                     = $this->all_active;
		$active['woocommerce']      = false;
		$active['action_scheduler'] = false;
		$this->check_save_keeps_hidden_sections(
			Remarketing::class,
			'src/backend-remarketing.php',
			$active,
			array( 'woocommerce', 'action_scheduler', 'product_attributes' )
		);
	}

	/**
	 * Saving the Remarketing page keeps the export options when Action Scheduler is not there,
	 * and saves every option the page shows.
	 */
	public function test_remarketing_save_with_woocommerce() {
		$this->require_woocommerce();
		$this->check_save_keeps_hidden_sections( Remarketing::class, 'src/backend-remarketing.php', $this->all_active, array() );

		$active                     = $this->all_active;
		$active['action_scheduler'] = false;
		$this->check_save_keeps_hidden_sections( Remarketing::class, 'src/backend-remarketing.php', $active, array( 'action_scheduler' ) );
	}

	/**
	 * Saving the SMS page with Use SMS off, or without SMS lists, keeps the SMS list chosen on the
	 * Sync page; the AWB messages stay when their courier plugin is not active.
	 */
	public function test_sms_save_keeps_sms_list_and_awb_messages() {
		$this->check_save_keeps_hidden_sections(
			Sms::class,
			'src/backend-sms.php',
			$this->all_active,
			array( 'sms_list', 'cargus', 'sameday', 'fancourier' ),
			array( 'newsman_usesms' => '' )
		);

		remove_filter( 'newsman_admin_settings_retrieve_api_sms_all_lists', array( $this, 'fake_sms_lists' ) );
		add_filter( 'newsman_admin_settings_retrieve_api_sms_all_lists', '__return_empty_array' );
		$this->check_save_keeps_hidden_sections(
			Sms::class,
			'src/backend-sms.php',
			$this->all_active,
			array( 'sms_list', 'cargus', 'sameday', 'fancourier' ),
			array( 'newsman_usesms' => 'on' )
		);
	}

	/**
	 * With Use SMS on and the SMS lists there, the SMS page saves the SMS list chosen in it; with the
	 * courier plugins active it saves their AWB messages.
	 */
	public function test_sms_save_saves_the_sections_it_shows() {
		add_filter( 'newsman_config_is_cargus_plugin_active', '__return_true' );
		add_filter( 'newsman_config_is_sameday_plugin_active', '__return_true' );
		add_filter( 'newsman_config_is_fancourier_plugin_active', '__return_true' );
		$this->check_save_keeps_hidden_sections( Sms::class, 'src/backend-sms.php', $this->all_active, array(), array( 'newsman_usesms' => 'on' ) );

		$this->seed_options( Sms::class, array( 'newsman_usesms' => 'on' ) );
		$post                    = $this->post_from_html( $this->render( Sms::class, 'src/backend-sms.php', $this->all_active ) );
		$post['newsman_smslist'] = '6';
		$this->submit( Sms::class, 'src/backend-sms.php', $this->all_active, $post );
		$this->assertSame( '6', get_option( 'newsman_smslist' ) );
	}

	/**
	 * A value posted for a field of a section the form did not show is not saved.
	 */
	public function test_value_posted_for_a_section_not_shown_is_not_saved() {
		$active              = $this->all_active;
		$active['elementor'] = false;
		$this->seed_options( Settings::class );

		$post                             = $this->post_from_html( $this->render( Settings::class, 'src/backend-settings.php', $active ) );
		$post['newsman_elementor_active'] = '';
		$this->submit( Settings::class, 'src/backend-settings.php', $active, $post );

		$this->assertSame( 'on', get_option( 'newsman_elementor_active' ) );
	}

	/**
	 * An option of a section the form did not show, never stored before, is not created.
	 */
	public function test_option_of_a_section_not_shown_is_not_created() {
		$active                  = $this->all_active;
		$active['gravity_forms'] = false;
		$active['woocommerce']   = false;
		$this->seed_options( Settings::class );
		delete_option( 'newsman_gravity_forms_active' );
		delete_option( 'newsman_myaccountnewsletter_menu_label' );

		$post = $this->post_from_html( $this->render( Settings::class, 'src/backend-settings.php', $active ) );
		$this->submit( Settings::class, 'src/backend-settings.php', $active, $post );

		$this->assertFalse( get_option( 'newsman_gravity_forms_active' ) );
		$this->assertFalse( get_option( 'newsman_myaccountnewsletter_menu_label' ) );
	}

	/**
	 * A form posted without the newsman_shown_sections inputs saves every field, as before: the
	 * fields it does not post are emptied.
	 */
	public function test_form_without_section_inputs_saves_every_field() {
		$active              = $this->all_active;
		$active['elementor'] = false;
		$this->seed_options( Settings::class );

		$post = $this->post_from_html( $this->render( Settings::class, 'src/backend-settings.php', $active ) );
		unset( $post['newsman_shown_sections'] );
		$this->submit( Settings::class, 'src/backend-settings.php', $active, $post );

		$this->assertSame( '', get_option( 'newsman_elementor_active' ) );
		$this->assertSame( '', get_option( 'newsman_elementor_export_subscribers' ) );
	}

	/**
	 * The pages print a section input exactly when they show the section's fields, and every field
	 * outside the sections in every case: a field the page can hide must be in a section.
	 */
	public function test_section_inputs_match_the_fields_shown() {
		$pages = array(
			array( Settings::class, 'src/backend-settings.php', array() ),
			array( Sms::class, 'src/backend-sms.php', array( 'newsman_usesms' => 'on' ) ),
			array( Sms::class, 'src/backend-sms.php', array( 'newsman_usesms' => '' ) ),
			array( Remarketing::class, 'src/backend-remarketing.php', array() ),
		);
		add_filter( 'newsman_config_is_cargus_plugin_active', '__return_true' );
		$environments = array( $this->all_active, array_fill_keys( array_keys( $this->all_active ), false ) );
		if ( ! $this->has_woocommerce() ) {
			// The WooCommerce part of the Remarketing page calls WooCommerce.
			$pages[3] = array( Remarketing::class, 'src/backend-remarketing.php', array( 'skip_active' => true ) );
		}

		foreach ( $pages as $page_case ) {
			list( $page_class, $template, $options ) = $page_case;
			foreach ( $environments as $active ) {
				if ( ! empty( $options['skip_active'] ) && $active['woocommerce'] ) {
					continue;
				}
				unset( $options['skip_active'] );
				$this->seed_options( $page_class, $options );
				$html  = $this->render( $page_class, $template, $active );
				$names = $this->field_names( $html );
				$page  = new $page_class();
				$shown = $this->shown_sections( $html );
				$label = $page_class . ' ' . wp_json_encode( $active ) . ' ' . wp_json_encode( $options );

				$this->assertContains( 'form', $shown, $label );
				$in_sections = array();
				foreach ( $page->section_form_fields as $section => $fields ) {
					foreach ( $fields as $field ) {
						$in_sections[] = $field;
						$this->assertSame(
							in_array( $section, $shown, true ),
							in_array( $field, $names, true ),
							$label . ': field ' . $field . ' of section ' . $section
						);
					}
				}
				foreach ( array_diff( $page->form_fields, $in_sections ) as $field ) {
					$this->assertContains( $field, $names, $label . ': field outside the sections' );
				}
			}
		}
	}

	/**
	 * Render the page, post it back with changed values, check every option.
	 *
	 * @param string $page_class           Page class.
	 * @param string $template        Template file, from the plugin directory.
	 * @param array  $active          Plugins active, see $all_active.
	 * @param array  $hidden_sections Sections the page must not show.
	 * @param array  $options         Options to store over the seeded ones.
	 * @return void
	 */
	private function check_save_keeps_hidden_sections( $page_class, $template, $active, $hidden_sections, $options = array() ) {
		$seeded = $this->seed_options( $page_class, $options );
		$html   = $this->render( $page_class, $template, $active );
		$page   = new $page_class();

		$shown = $this->shown_sections( $html );
		foreach ( array_keys( $page->section_form_fields ) as $section ) {
			$this->assertSame( ! in_array( $section, $hidden_sections, true ), in_array( $section, $shown, true ), 'Section ' . $section );
		}

		$hidden_fields = array();
		foreach ( $hidden_sections as $section ) {
			$hidden_fields = array_merge( $hidden_fields, $page->section_form_fields[ $section ] );
		}

		// Change what a person would change: every checkbox shown is unchecked, the text of the
		// optional sections is rewritten.
		$post = $this->post_from_html( $html );
		foreach ( $page->section_form_fields as $section => $fields ) {
			foreach ( $fields as $field ) {
				if ( isset( $post[ $field ] ) && 'on' === $post[ $field ] ) {
					unset( $post[ $field ] );
				} elseif ( isset( $post[ $field ] ) && is_string( $post[ $field ] ) && 0 === strpos( $post[ $field ], 'Stored ' ) ) {
					$post[ $field ] = 'New text';
				}
			}
		}
		$this->submit( $page_class, $template, $active, $post );

		foreach ( $page->form_fields as $field ) {
			if ( in_array( $field, $hidden_fields, true ) ) {
				$this->assertSame( $seeded[ $field ], get_option( $field ), 'Option of a section not shown changed: ' . $field );
				continue;
			}
			$expected = isset( $post[ $field ] ) ? $post[ $field ] : '';
			$expected = is_array( $expected ) ? $page->escape_form_value( $expected ) : esc_html( $expected );
			$this->assertSame( $expected, get_option( $field ), 'Option of a section shown: ' . $field );
		}
	}

	/**
	 * Store a value for every field of the page: "on", or a text for the text fields.
	 *
	 * @param string $page_class   Page class.
	 * @param array  $options Values that replace the seeded ones.
	 * @return array Stored values by option name.
	 */
	private function seed_options( $page_class, $options = array() ) {
		$this->enable_api();
		update_option( 'newsman_userid', '42' );
		update_option( 'newsman_apikey', self::API_KEY );

		$texts  = array(
			'newsman_checkoutnewslettermessage',
			'newsman_checkout_order_status_label',
			'newsman_myaccountnewsletter_menu_label',
			'newsman_myaccountnewsletter_page_title',
			'newsman_myaccountnewsletter_checkbox_label',
			'newsman_developeruserip',
			'newsman_developerpluginlazypriority',
			'newsman_sms_cargus_awb_message',
			'newsman_sms_sameday_awb_message',
			'newsman_sms_fancourier_awb_message',
		);
		$values = array(
			'newsman_elementor_export_form_id'           => 'abc12345',
			'newsman_contact_form_7_export_form_id'      => '77',
			'newsman_wpforms_export_form_id'             => '88',
			'newsman_gravity_forms_export_form_id'       => '99',
			'newsman_smslist'                            => '5',
			'newsman_remarketingordersave'               => array( 'wc-completed' ),
			'newsman_remarketingcustomerattributes'      => array( 'billing_phone' ),
			'newsman_remarketingproductattributes'       => array( 'pa_color' ),
			// Stored escaped, as the save stores it: kept byte for byte, not escaped again.
			'newsman_myaccountnewsletter_checkbox_label' => 'Stored Tom &amp; Jerry',
		);
		set_transient( 'newsman_elementor_newsletter_forms_' . get_current_blog_id(), array( 'abc12345' => 'Page - Form' ), HOUR_IN_SECONDS );
		set_transient( 'newsman_wpforms_newsletter_forms_' . get_current_blog_id(), array( 88 => 'Form (#88)' ), HOUR_IN_SECONDS );
		set_transient( 'newsman_gravity_forms_newsletter_forms_' . get_current_blog_id(), array( 99 => 'Form (#99)' ), HOUR_IN_SECONDS );

		$page   = new $page_class();
		$seeded = array();
		foreach ( $page->form_fields as $field ) {
			if ( in_array( $field, array( 'newsman_userid', 'newsman_apikey' ), true ) ) {
				$seeded[ $field ] = get_option( $field );
				continue;
			}
			if ( isset( $options[ $field ] ) ) {
				$value = $options[ $field ];
			} elseif ( isset( $values[ $field ] ) ) {
				$value = $values[ $field ];
			} elseif ( in_array( $field, $texts, true ) ) {
				$value = 'Stored ' . $field;
			} else {
				$value = 'on';
			}
			update_option( $field, $value );
			$seeded[ $field ] = $value;
		}
		return $seeded;
	}

	/**
	 * A page with the plugin checks answering as given.
	 *
	 * @param string $page_class  Page class.
	 * @param array  $active Plugins active, see $all_active.
	 * @return \Newsman\Admin\Settings
	 */
	private function make_page( $page_class, $active ) {
		$page = new $page_class();
		$set  = Closure::bind(
			function ( $active ) {
				$this->woo_commerce_exists   = new class( $active['woocommerce'] ) {
					/**
					 * Answer.
					 *
					 * @var bool
					 */
					private $answer;

					/**
					 * Constructor.
					 *
					 * @param bool $answer Answer.
					 */
					public function __construct( $answer ) {
						$this->answer = $answer;
					}

					/**
					 * Whether the plugin is active.
					 *
					 * @return bool
					 */
					public function exist() {
						return $this->answer;
					}

					/**
					 * Whether the free plugin is active.
					 *
					 * @return bool
					 */
					public function core_exist() {
						return $this->answer;
					}
				};
				$answer                      = get_class( $this->woo_commerce_exists );
				$this->action_scheduler      = new $answer( $active['action_scheduler'] );
				$this->contact_form_7_exists = new $answer( $active['contact_form_7'] );
				$this->flamingo_exists       = new $answer( $active['flamingo'] );
				$this->wpforms_exists        = new $answer( $active['wpforms'] );
				$this->gravity_forms_exists  = new $answer( $active['gravity_forms'] );
				// Elementor: core_exist() is Elementor, exist() is Elementor Pro.
				$this->elementor_exists = new class( $active['elementor'], $active['elementor'] && $active['elementor_pro'] ) {
					/**
					 * Elementor active.
					 *
					 * @var bool
					 */
					private $core;

					/**
					 * Elementor Pro active.
					 *
					 * @var bool
					 */
					private $pro;

					/**
					 * Constructor.
					 *
					 * @param bool $core Elementor active.
					 * @param bool $pro  Elementor Pro active.
					 */
					public function __construct( $core, $pro ) {
						$this->core = $core;
						$this->pro  = $pro;
					}

					/**
					 * Whether Elementor Pro is active.
					 *
					 * @return bool
					 */
					public function exist() {
						return $this->pro;
					}

					/**
					 * Whether Elementor is active.
					 *
					 * @return bool
					 */
					public function core_exist() {
						return $this->core;
					}
				};
			},
			$page,
			get_class( $page )
		);
		$set( $active );
		return $page;
	}

	/**
	 * Render the page template for a GET request.
	 *
	 * @param string $page_class    Page class.
	 * @param string $template Template file, from the plugin directory.
	 * @param array  $active   Plugins active.
	 * @return string
	 */
	private function render( $page_class, $template, $active ) {
		$this->request( 'GET', array() );
		return $this->include_template( $this->make_page( $page_class, $active ), $template );
	}

	/**
	 * Post the form to the page, as WordPress gets it (slashed).
	 *
	 * @param string $page_class    Page class.
	 * @param string $template Template file, from the plugin directory.
	 * @param array  $active   Plugins active.
	 * @param array  $post     Posted fields.
	 * @return string
	 */
	private function submit( $page_class, $template, $active, $post ) {
		$this->request( 'POST', wp_slash( $post ) );
		$html = $this->include_template( $this->make_page( $page_class, $active ), $template );
		$this->assertStringContainsString( 'Options saved.', $html );
		return $html;
	}

	/**
	 * Set the request globals.
	 *
	 * @param string $method HTTP method.
	 * @param array  $post   Body parameters.
	 * @return void
	 */
	private function request( $method, $post ) {
		$_SERVER['REQUEST_METHOD'] = $method;
		$_GET                      = array();
		$_POST                     = $post;
		$_REQUEST                  = $post;
	}

	/**
	 * Include the template in the page object's scope (the page includes it with include_once).
	 *
	 * @param \Newsman\Admin\Settings $page     Page.
	 * @param string                  $template Template file, from the plugin directory.
	 * @return string
	 */
	private function include_template( $page, $template ) {
		$render = Closure::bind(
			function ( $file ) {
				ob_start();
				include $file;
				return ob_get_clean();
			},
			$page,
			get_class( $page )
		);
		return $render( NEWSMAN_PLUGIN_DIR . $template );
	}

	/**
	 * The fields a browser posts for the page's form: checked checkboxes, the selected options (the
	 * first one when none is selected), text inputs, text areas and hidden inputs.
	 *
	 * @param string $html Page HTML.
	 * @return array
	 */
	private function post_from_html( $html ) {
		$xpath = $this->xpath( $html );
		$post  = array();
		foreach ( $xpath->query( '//form[.//input[@name="_wpnonce"]]//*[self::input or self::select or self::textarea][@name]' ) as $element ) {
			$name  = $element->getAttribute( 'name' );
			$value = null;
			if ( 'input' === $element->nodeName ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM property.
				$type = strtolower( $element->getAttribute( 'type' ) );
				if ( in_array( $type, array( 'submit', 'button', 'radio' ), true ) ) {
					continue;
				}
				if ( 'checkbox' === $type ) {
					if ( ! $element->hasAttribute( 'checked' ) ) {
						continue;
					}
					$value = $element->hasAttribute( 'value' ) ? $element->getAttribute( 'value' ) : 'on';
				} else {
					$value = $element->getAttribute( 'value' );
				}
			} elseif ( 'textarea' === $element->nodeName ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM property.
				$value = $element->textContent; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM property.
			} else {
				$selected = $xpath->query( './/option[@selected]', $element );
				$options  = $xpath->query( './/option', $element );
				if ( $element->hasAttribute( 'multiple' ) ) {
					foreach ( $selected as $option ) {
						$post[ substr( $name, 0, -2 ) ][] = $option->getAttribute( 'value' );
					}
					continue;
				}
				if ( 0 === $options->length ) {
					continue;
				}
				$option = $selected->length ? $selected->item( 0 ) : $options->item( 0 );
				$value  = $option->getAttribute( 'value' );
			}

			if ( '[]' === substr( $name, -2 ) ) {
				$post[ substr( $name, 0, -2 ) ][] = $value;
			} else {
				$post[ $name ] = $value;
			}
		}
		return $post;
	}

	/**
	 * Names of the fields of the page's form.
	 *
	 * @param string $html Page HTML.
	 * @return array
	 */
	private function field_names( $html ) {
		$names = array();
		foreach ( $this->xpath( $html )->query( '//form[.//input[@name="_wpnonce"]]//*[self::input or self::select or self::textarea][@name]' ) as $element ) {
			$names[] = preg_replace( '/\[\]$/', '', $element->getAttribute( 'name' ) );
		}
		return array_values( array_unique( $names ) );
	}

	/**
	 * Sections the page's form says it shows.
	 *
	 * @param string $html Page HTML.
	 * @return array
	 */
	private function shown_sections( $html ) {
		$post = $this->post_from_html( $html );
		return isset( $post['newsman_shown_sections'] ) ? $post['newsman_shown_sections'] : array();
	}

	/**
	 * XPath over the page HTML.
	 *
	 * @param string $html Page HTML.
	 * @return DOMXPath
	 */
	private function xpath( $html ) {
		$dom      = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$dom->loadHTML( '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>' );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		return new DOMXPath( $dom );
	}
}
