<?php
/**
 * Title: Newsman admin options
 *
 * @package NewsmanApp for WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template partial included within a method; variables are method-local.

/**
 * Current class for output
 *
 * @var \Newsman\Admin\Settings\Settings $this
 */

$this->is_oauth();

if ( ! $this->validate_nonce( array( $this->form_id ) ) ) {
	wp_nonce_ays( $this->nonce_action );
	return;
}
$this->create_nonce();

$this->process_form();
$form_values = $this->get_form_values();
?>
<div class="tabset-img">
	<img src="<?php echo esc_url( NEWSMAN_PLUGIN_URL ); ?>src/img/logo.png" alt="<?php echo esc_attr__( 'NewsMAN', 'newsman' ); ?>" title="<?php echo esc_attr__( 'NewsMAN', 'newsman' ); ?>" />
	<a class="nzm-link" href="https://www.newsman.com/" target="_blank">www.newsman.com</a>
</div>
<div class="nzm-tabset">
	<input type="radio" name="tabset" id="tabNewsman" aria-controls="">
	<label for="tabNewsman" id="newsmanBtn"><?php echo esc_html__( 'NewsMAN', 'newsman' ); ?></label>
	<input type="radio" name="tabset" id="tabSync" aria-controls="">
	<label for="tabSync" id="syncBtn"><?php echo esc_html__( 'Sync', 'newsman' ); ?></label>
	<input type="radio" name="tabset" id="tabRemarketing" aria-controls="">
	<label for="tabRemarketing" id="remarketingBtn"><?php echo esc_html__( 'Remarketing', 'newsman' ); ?></label>
	<?php if ( $this->is_woo_commerce_exists() ) : ?>
		<input type="radio" name="tabset" id="tabSms" aria-controls="">
		<label for="tabSms" id="smsBtn"><?php echo esc_html__( 'SMS', 'newsman' ); ?></label>
	<?php endif; ?>
	<input type="radio" name="tabset" id="tabSettings" aria-controls="" checked>
	<label for="tabSettings" id="settingsBtn"><?php echo esc_html__( 'Settings', 'newsman' ); ?></label>
	<div class="tab-panels">
		<section id="tabSettings" class="tab-panel">
			<div class="wrap wrap-settings-admin-page">
				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin.php?page=NewsmanSettings' ) ); ?>">
					<input type="hidden" id="_wpnonce" name="_wpnonce" value="<?php echo esc_html( $this->new_nonce ); ?>"/>
					<input type="hidden" name="<?php echo esc_attr( $this->form_id ); ?>" value="Y" />
					<?php $this->the_shown_section_input( 'form' ); ?>
					<?php foreach ( $this->get_backend_messages() as $message ) : ?>
					<div class="<?php echo ( is_array( $message ) && isset( $message['status'] ) ) ? esc_attr( $message['status'] ) : ''; ?>">
						<p><strong><?php echo ( is_array( $message ) && isset( $message['message'] ) ) ? esc_attr( $message['message'] ) : ''; ?></strong></p>
					</div>
					<?php endforeach; ?>
					<h2><?php echo esc_html__( 'NewsMAN Connection', 'newsman' ); ?></h2>
					<table class="form-table newsman-table newsman-tbl-fixed">
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_apikey"><?php echo esc_html__( 'API KEY', 'newsman' ); ?></label>
							</th>
							<td>
								<input type="text" name="newsman_apikey" id="newsman_apikey"
									value="<?php echo esc_attr( $form_values['newsman_apikey'] ); ?>"/>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_userid"><?php echo esc_html__( 'User ID', 'newsman' ); ?></label>
							</th>
							<td>
								<input class="nzm-small-input" type="text" name="newsman_userid" id="newsman_userid"
									value="<?php echo esc_attr( $form_values['newsman_userid'] ); ?>"/>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label class="nzm-label" for=""><?php echo esc_html__( 'Credentials Status', 'newsman' ); ?></label>
							</th>
							<td>
								<div class="credentials-status <?php echo esc_html( $this->valid_credentials ? 'credentials-valid' : 'credentials-invalid' ); ?>">
									<span><?php echo $this->valid_credentials ? esc_html__( 'Valid', 'newsman' ) : esc_html__( 'Invalid', 'newsman' ); ?></span>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row">
								&nbsp;
							</th>
							<td>
								<button type="button" class="button button-primary" style="vertical-align: middle;" onclick="if(confirm('<?php echo esc_js( __( 'Reconfigure with Newsman Oauth ?', 'newsman' ) ); ?>')) { window.location.href = '<?php echo esc_url( admin_url( 'admin.php?page=NewsmanOauth' ) ); ?>'; }">
									<?php echo esc_html__( 'Reconfigure with Newsman Oauth', 'newsman' ); ?>
								</button>
								<span style="font-size: 16px; vertical-align: middle;">
									&nbsp;<?php echo esc_html__( 'Site ', 'newsman' ); ?><strong><?php echo esc_html( get_bloginfo( 'name' ) ); ?></strong><?php echo ' (ID: <strong>' . esc_html( get_current_blog_id() ) . '</strong>)'; ?>
								</span>
							</td>
						</tr>
					</table>
					<h2>Settings</h2>
					<table class="form-table newsman-table newsman-tbl-fixed">
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_api"><?php echo esc_html__( 'Allow API access', 'newsman' ); ?></label>
							</th>
							<td>
								<input name="newsman_api" type="checkbox"
									id="newsman_api" <?php echo ( ! empty( $form_values['newsman_api'] ) && 'on' === $form_values['newsman_api'] ) ? 'checked' : ''; ?>/>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_senduserip"><?php echo esc_html__( 'Send User IP Address', 'newsman' ); ?></label>
							</th>
							<td>
								<input name="newsman_senduserip" type="checkbox"
									id="newsman_senduserip" <?php echo ( ! empty( $form_values['newsman_senduserip'] ) && 'on' === $form_values['newsman_senduserip'] ) ? 'checked' : ''; ?>/>
							</td>
						</tr>
						<tr style="display: <?php echo ( ! ( ! empty( $form_values['newsman_senduserip'] ) && 'on' === $form_values['newsman_senduserip'] ) ) ? 'table-row' : 'none'; ?>;">
							<th scope="row">
								<label class="nzm-label" for="newsman_serverip"><?php echo esc_html__( 'Server IP Address', 'newsman' ); ?></label>
							</th>
							<td>
								<input class="nzm-small-input" type="text" id="newsman_serverip"
									name="newsman_serverip"
									value="<?php echo ( ! empty( $form_values['newsman_serverip'] ) ) ? esc_attr( $form_values['newsman_serverip'] ) : ''; ?>"/>
								<p class="description"><?php echo esc_html__( 'Please set the public IP address of the server if the user IP address is not sent. NewsMAN subscribe to newsletter requires an IP address.', 'newsman' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_export_authorize_header_name"><?php echo esc_html__( 'Import Authorize Header Name', 'newsman' ); ?></label>
							</th>
							<td>
								<input type="text" name="newsman_export_authorize_header_name" id="newsman_export_authorize_header_name"
									value="<?php echo esc_attr( $form_values['newsman_export_authorize_header_name'] ); ?>"/>
								<p class="description"><?php echo esc_html__( 'HTTP Header Authorization Name. Please set only alphanumeric characters and minus character.', 'newsman' ); ?>
									<?php
									printf(
										wp_kses(
											/* translators: 1: Link to NewsMAN */
											__( 'Please go to <a target="_blank" href="%s">newsman.app</a> in E-Commerce &gt; Feeds and set Header Authorization.', 'newsman' ),
											array(
												'a' => array(
													'href' => array(),
													'target' => array(),
												),
											)
										),
										'https://newsman.app/manager'
									);
									?>
									<?php echo esc_html__( 'NewsMAN will be able to import product feeds securely.', 'newsman' ); ?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_export_authorize_header_key"><?php echo esc_html__( 'Import Authorize Header Key', 'newsman' ); ?></label>
							</th>
							<td>
								<input type="text" name="newsman_export_authorize_header_key" id="newsman_export_authorize_header_key"
									value="<?php echo esc_attr( $form_values['newsman_export_authorize_header_key'] ); ?>"/>
								<p class="description"><?php echo esc_html__( 'HTTP Header Authorization Key. Please set only alphanumeric characters and minus character.', 'newsman' ); ?>
									<?php
									printf(
										wp_kses(
											/* translators: 1: Link to NewsMAN */
											__( 'Please go to <a target="_blank" href="%s">newsman.app</a> in E-Commerce &gt; Feeds and set Header Authorization.', 'newsman' ),
											array(
												'a' => array(
													'href' => array(),
													'target' => array(),
												),
											)
										),
										'https://newsman.app/manager'
									);
									?>
									<?php echo esc_html__( 'NewsMAN will be able to import product feeds securely.', 'newsman' ); ?>
								</p>
							</td>
						</tr>
					</table>
					<h2>Subscribe to Newsletter</h2>
					<table class="form-table newsman-table newsman-tbl-fixed">
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_newslettertype"><?php echo esc_html__( 'Newsletter Opt-in type', 'newsman' ); ?></label>
							</th>
							<td>
								<select class="nzm-small-select" name="newsman_newslettertype" id="newsman_newslettertype">
									<option value="save" <?php echo ( 'save' === $form_values['newsman_newslettertype'] ) ? "selected = ''" : ''; ?>>
										<?php echo esc_html__( 'Opt-in', 'newsman' ); ?>
									</option>
									<option value="init" <?php echo ( 'init' === $form_values['newsman_newslettertype'] ) ? "selected = ''" : ''; ?>>
										<?php echo esc_html__( 'Double Opt-in', 'newsman' ); ?>
									</option>
								</select>
								<p class="description"><?php echo esc_html__( 'Select the type of newsletter opt-in. Double Opt-in is recommended for newsletter subscriptions.', 'newsman' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_form_id"><?php echo esc_html__( 'Confirmation email Form ID.', 'newsman' ); ?></label>
							</th>
							<td>
								<input type="text" id="newsman_form_id" name="newsman_form_id"
										value="<?php echo ( ! empty( $form_values['newsman_form_id'] ) ) ? esc_attr( $form_values['newsman_form_id'] ) : ''; ?>"
										placeholder="form id"/>
								<p class="description"><?php echo esc_html__( 'Form ID used for the confirmation email / form settings.', 'newsman' ); ?>
									<?php
									printf(
										wp_kses(
											__( 'Forms can be created in <a target="_blank" href="https://newsman.app/manager">newsman.app</a> &gt; Forms.', 'newsman' ),
											array(
												'a' => array(
													'href' => array(),
													'target' => array(),
												),
											)
										),
										'https://newsman.app/manager'
									);
									?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_anonymise_on_delete"><?php echo esc_html__( 'Anonymise in NewsMAN when users are deleted', 'newsman' ); ?></label>
							</th>
							<td>
								<input name="newsman_anonymise_on_delete" type="checkbox"
									id="newsman_anonymise_on_delete" <?php echo ( ! isset( $form_values['newsman_anonymise_on_delete'] ) || false === $form_values['newsman_anonymise_on_delete'] || 'on' === $form_values['newsman_anonymise_on_delete'] ) ? 'checked' : ''; ?>/>
								<p class="description"><?php echo esc_html__( 'When a user is deleted, the email address is anonymised in the NewsMAN list. When this is off, the email address is unsubscribed instead. Tools > Erase Personal Data always anonymises.', 'newsman' ); ?></p>
							</td>
						</tr>
					</table>
					<?php if ( $this->is_woo_commerce_exists() ) : ?>
						<?php $this->the_shown_section_input( 'woocommerce' ); ?>
						<h2><?php echo esc_html__( 'Checkout Subscribe to Newsletter and SMS', 'newsman' ); ?></h2>
						<table class="form-table newsman-table newsman-tbl-fixed">
							<tr>
								<th scope="row">
									<label class="nzm-label" for="newsman_checkoutnewsletter"><?php echo esc_html__( 'Enable Newsletter Checkbox', 'newsman' ); ?></label>
								</th>
								<td>
									<input name="newsman_checkoutnewsletter" type="checkbox"
										id="newsman_checkoutnewsletter" <?php echo ( ! empty( $form_values['newsman_checkoutnewsletter'] ) && 'on' === $form_values['newsman_checkoutnewsletter'] ) ? 'checked' : ''; ?>/>
									<p class="description"><?php echo esc_html__( 'Enable checkbox to subscribe to newsletter in checkout.', 'newsman' ); ?></p>
								</td>
							</tr>
							<tr style="display: <?php echo ( ! empty( $form_values['newsman_checkoutnewsletter'] ) && 'on' === $form_values['newsman_checkoutnewsletter'] ) ? 'table-row' : 'none'; ?>;">
								<th scope="row">
									<label class="nzm-label" for="newsman_checkoutnewslettermessage"><?php echo esc_html__( 'Newsletter Checkbox Label', 'newsman' ); ?></label>
								</th>
								<td>
									<input type="text" id="newsman_checkoutnewslettermessage"
										name="newsman_checkoutnewslettermessage"
										value="<?php echo ( ! empty( $form_values['newsman_checkoutnewslettermessage'] ) ) ? esc_attr( $form_values['newsman_checkoutnewslettermessage'] ) : 'Subscribe to our newsletter'; ?>"/>
								</td>
							</tr>
							<tr style="display: <?php echo ( ! empty( $form_values['newsman_checkoutnewsletter'] ) && 'on' === $form_values['newsman_checkoutnewsletter'] ) ? 'table-row' : 'none'; ?>;">
								<th scope="row">
									<label class="nzm-label" for="newsman_checkoutnewsletterdefault"><?php echo esc_html__( 'Is newsletter checkbox checked by default ?', 'newsman' ); ?></label>
								</th>
								<td>
									<input name="newsman_checkoutnewsletterdefault" type="checkbox"
										id="newsman_checkoutnewsletterdefault" <?php echo ( ! empty( $form_values['newsman_checkoutnewsletterdefault'] ) && 'on' === $form_values['newsman_checkoutnewsletterdefault'] ) ? 'checked' : ''; ?>/>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label class="nzm-label" for="newsman_checkoutsms"><?php echo esc_html__( 'Enable SMS, sync phone numbers to your SMS list', 'newsman' ); ?></label>
								</th>
								<td>
									<input name="newsman_checkoutsms" type="checkbox"
											id="newsman_checkoutsms" <?php echo ( ! empty( $form_values['newsman_checkoutsms'] ) && 'on' === $form_values['newsman_checkoutsms'] ) ? 'checked' : ''; ?>/>
									<p class="description"><?php echo esc_html__( 'Enable subscribe after checkout to SMS list with order billing telephone number.', 'newsman' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label class="nzm-label" for="newsman_checkout_order_status"><?php echo esc_html__( 'Enable Order Status Checkbox', 'newsman' ); ?></label>
								</th>
								<td>
									<input name="newsman_checkout_order_status" type="checkbox"
											id="newsman_checkout_order_status" <?php echo ( ! empty( $form_values['newsman_checkout_order_status'] ) && 'on' === $form_values['newsman_checkout_order_status'] ) ? 'checked' : ''; ?>/>
									<p class="description"><?php echo esc_html__( 'Enable checkbox to send SMS about order status in checkout.', 'newsman' ); ?></p>
								</td>
							</tr>
							<tr style="display: <?php echo ( ! empty( $form_values['newsman_checkout_order_status'] ) && 'on' === $form_values['newsman_checkout_order_status'] ) ? 'table-row' : 'none'; ?>;">
								<th scope="row">
									<label class="nzm-label" for="newsman_checkout_order_status_label"><?php echo esc_html__( 'Order Status Checkbox Label', 'newsman' ); ?></label>
								</th>
								<td>
									<input type="text" id="newsman_checkout_order_status_label"
											name="newsman_checkout_order_status_label"
											value="<?php echo ( ! empty( $form_values['newsman_checkout_order_status_label'] ) ) ? esc_attr( $form_values['newsman_checkout_order_status_label'] ) : 'I want to receive notifications about the status of my order on my phone (SMS messages)'; ?>"/>
								</td>
							</tr>
							<tr style="display: <?php echo ( ! empty( $form_values['newsman_checkout_order_status'] ) && 'on' === $form_values['newsman_checkout_order_status'] ) ? 'table-row' : 'none'; ?>;">
								<th scope="row">
									<label class="nzm-label" for="newsman_checkout_order_status_default"><?php echo esc_html__( 'Is order status checkbox checked by default ?', 'newsman' ); ?></label>
								</th>
								<td>
									<input name="newsman_checkout_order_status_default" type="checkbox"
											id="newsman_checkout_order_status_default" <?php echo ( ! empty( $form_values['newsman_checkout_order_status_default'] ) && 'on' === $form_values['newsman_checkout_order_status_default'] ) ? 'checked' : ''; ?>/>
								</td>
							</tr>
						</table>
						<h2><?php echo esc_html__( 'My Account Subscribe to Newsletter', 'newsman' ); ?></h2>
						<table class="form-table newsman-table newsman-tbl-fixed">
							<tr>
								<th scope="row">
									<label class="nzm-label" for="newsman_myaccountnewsletter"><?php echo esc_html__( 'Enable', 'newsman' ); ?></label>
								</th>
								<td>
									<input name="newsman_myaccountnewsletter" type="checkbox"
										id="newsman_myaccountnewsletter" <?php echo ( ! empty( $form_values['newsman_myaccountnewsletter'] ) && 'on' === $form_values['newsman_myaccountnewsletter'] ) ? 'checked' : ''; ?>/>
									<p class="description"><?php echo esc_html__( 'Enable page and checkbox to subscribe to newsletter in customers account.', 'newsman' ); ?></p>
								</td>
							</tr>
							<tr style="display: <?php echo ( ! empty( $form_values['newsman_myaccountnewsletter'] ) && 'on' === $form_values['newsman_myaccountnewsletter'] ) ? 'table-row' : 'none'; ?>;">
								<th scope="row">
									<label class="nzm-label" for="newsman_myaccountnewsletter_menu_label"><?php echo esc_html__( 'Page Menu Label', 'newsman' ); ?></label>
								</th>
								<td>
									<input class="nzm-small-input" type="text" id="newsman_myaccountnewsletter_menu_label"
											name="newsman_myaccountnewsletter_menu_label"
											value="<?php echo ( ! empty( $form_values['newsman_myaccountnewsletter_menu_label'] ) ) ? esc_attr( $form_values['newsman_myaccountnewsletter_menu_label'] ) : ''; ?>"/>
									<p class="description"><?php echo esc_html__( 'The label on the link on the left side menu in customer account.', 'newsman' ); ?></p>
								</td>
							</tr>
							<tr style="display: <?php echo ( ! empty( $form_values['newsman_myaccountnewsletter'] ) && 'on' === $form_values['newsman_myaccountnewsletter'] ) ? 'table-row' : 'none'; ?>;">
								<th scope="row">
									<label class="nzm-label" for="newsman_myaccountnewsletter_page_title"><?php echo esc_html__( 'Page Title', 'newsman' ); ?></label>
								</th>
								<td>
									<input class="nzm-small-input" type="text" id="newsman_myaccountnewsletter_page_title"
											name="newsman_myaccountnewsletter_page_title"
											value="<?php echo ( ! empty( $form_values['newsman_myaccountnewsletter_page_title'] ) ) ? esc_attr( $form_values['newsman_myaccountnewsletter_page_title'] ) : ''; ?>"/>
									<p class="description"><?php echo esc_html__( 'The title of subscribe to newsletter page in customer account.', 'newsman' ); ?></p>
								</td>
							</tr>
							<tr style="display: <?php echo ( ! empty( $form_values['newsman_myaccountnewsletter'] ) && 'on' === $form_values['newsman_myaccountnewsletter'] ) ? 'table-row' : 'none'; ?>;">
								<th scope="row">
									<label class="nzm-label" for="newsman_myaccountnewsletter_checkbox_label"><?php echo esc_html__( 'Checkbox Label', 'newsman' ); ?></label>
								</th>
								<td>
									<input class="nzm-small-input" type="text" id="newsman_myaccountnewsletter_checkbox_label"
											name="newsman_myaccountnewsletter_checkbox_label"
											value="<?php echo ( ! empty( $form_values['newsman_myaccountnewsletter_checkbox_label'] ) ) ? esc_attr( $form_values['newsman_myaccountnewsletter_checkbox_label'] ) : ''; ?>"/>
									<p class="description"><?php echo esc_html__( 'The label on subscribe to newsletter checkbox in customer account.', 'newsman' ); ?></p>
								</td>
							</tr>
						</table>
					<?php endif; ?>
					<?php if ( $this->is_elementor_exists() ) : ?>
						<?php $this->the_shown_section_input( 'elementor' ); ?>
					<h2><?php echo esc_html__( 'Elementor', 'newsman' ); ?></h2>
					<table class="form-table newsman-table newsman-tbl-fixed">
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_elementor_active"><?php echo esc_html__( 'Use Elementor Integration', 'newsman' ); ?></label>
							</th>
							<td>
								<input name="newsman_elementor_active" type="checkbox"
									id="newsman_elementor_active" <?php echo ( ! empty( $form_values['newsman_elementor_active'] ) && 'on' === $form_values['newsman_elementor_active'] ) ? 'checked' : ''; ?>/>
								<p class="description"><?php echo esc_html__( 'When enabled, the Newsman section appears on Elementor Pro Form widgets and Atomic Forms in the editor, and submissions push the email plus marked field values to the selected Newsman list. Disable to remove all Newsman editor controls and submission handling for Elementor.', 'newsman' ); ?></p>
							</td>
						</tr>
						<?php
						if ( $this->is_elementor_pro_exists() ) :
							$elementor_export_on = ( ! empty( $form_values['newsman_elementor_export_subscribers'] ) && 'on' === $form_values['newsman_elementor_export_subscribers'] );
							$elementor_forms     = $this->get_elementor_newsletter_forms();
							?>
							<tr>
								<th scope="row">
									<label class="nzm-label" for="newsman_elementor_export_subscribers"><?php echo esc_html__( 'Export Subscribers from Form Submissions', 'newsman' ); ?></label>
								</th>
								<td>
									<input name="newsman_elementor_export_subscribers" type="checkbox"
										id="newsman_elementor_export_subscribers" <?php echo $elementor_export_on ? 'checked' : ''; ?>/>
									<?php $this->the_shown_section_input( 'elementor_pro' ); ?>
									<p class="description"><?php echo esc_html__( 'When enabled, the Newsman subscriber.list API v1 endpoint pulls subscribers from Elementor Pro form submissions (wp_e_submissions) instead of from WordPress users / WooCommerce orders. Pick the source form below.', 'newsman' ); ?></p>
								</td>
							</tr>
							<tr style="display: <?php echo $elementor_export_on ? 'table-row' : 'none'; ?>;">
								<th scope="row">
									<label class="nzm-label" for="newsman_elementor_export_form_id"><?php echo esc_html__( 'Source Form', 'newsman' ); ?></label>
								</th>
								<td>
									<select name="newsman_elementor_export_form_id" id="newsman_elementor_export_form_id">
										<option value=""><?php echo esc_html__( '— select a form —', 'newsman' ); ?></option>
										<?php foreach ( $elementor_forms as $widget_id => $label ) : ?>
											<option value="<?php echo esc_attr( (string) $widget_id ); ?>" <?php selected( (string) $form_values['newsman_elementor_export_form_id'], (string) $widget_id ); ?>>
												<?php echo esc_html( (string) $label ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<?php if ( empty( $elementor_forms ) ) : ?>
										<p class="description"><em><?php echo esc_html__( 'No Elementor forms are marked as newsletter forms yet. Open a form in the editor and turn on both "Send to Newsman" and "Newsletter form" to make it available here.', 'newsman' ); ?></em></p>
									<?php else : ?>
										<p class="description"><?php echo esc_html__( 'Only one form per store is supported. The 8-char ID shown matches what appears in Elementor admin - Submissions - Form column.', 'newsman' ); ?></p>
									<?php endif; ?>
								</td>
							</tr>
						<?php endif; ?>
					</table>
					<?php endif; ?>
					<?php if ( $this->is_contact_form_7_exists() ) : ?>
						<?php $this->the_shown_section_input( 'contact_form_7' ); ?>
					<h2><?php echo esc_html__( 'Contact Form 7', 'newsman' ); ?></h2>
					<table class="form-table newsman-table newsman-tbl-fixed">
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_contact_form_7_active"><?php echo esc_html__( 'Use Contact Form 7 Integration', 'newsman' ); ?></label>
							</th>
							<td>
								<input name="newsman_contact_form_7_active" type="checkbox"
									id="newsman_contact_form_7_active" <?php echo ( ! empty( $form_values['newsman_contact_form_7_active'] ) && 'on' === $form_values['newsman_contact_form_7_active'] ) ? 'checked' : ''; ?>/>
								<p class="description"><?php echo esc_html__( 'When enabled, the Newsman tab appears on Contact Form 7 forms in the editor (per-form list selection, email field, and properties), and submissions push the email plus marked field values to the selected Newsman list. Disable to remove all Newsman editor controls and submission handling for Contact Form 7. Note: Contact Form 7 does not store form submissions in WordPress on its own — install the companion Flamingo plugin to persist submissions and enable the API v1 subscriber export from CF7 forms.', 'newsman' ); ?></p>
							</td>
						</tr>
						<?php
						if ( $this->is_flamingo_exists() ) :
							$cf7_export_on = ( ! empty( $form_values['newsman_contact_form_7_export_subscribers'] ) && 'on' === $form_values['newsman_contact_form_7_export_subscribers'] );
							$cf7_forms     = $this->get_cf7_newsletter_forms();
							?>
							<tr>
								<th scope="row">
									<label class="nzm-label" for="newsman_contact_form_7_export_subscribers"><?php echo esc_html__( 'Export Subscribers from Form Submissions', 'newsman' ); ?></label>
								</th>
								<td>
									<input name="newsman_contact_form_7_export_subscribers" type="checkbox"
										id="newsman_contact_form_7_export_subscribers" <?php echo $cf7_export_on ? 'checked' : ''; ?>/>
									<?php $this->the_shown_section_input( 'flamingo' ); ?>
									<p class="description"><?php echo esc_html__( 'When enabled, the Newsman subscriber.list API v1 endpoint pulls subscribers from Flamingo Inbound Messages of the selected Contact Form 7 form instead of from WordPress users / WooCommerce orders.', 'newsman' ); ?></p>
								</td>
							</tr>
							<tr style="display: <?php echo $cf7_export_on ? 'table-row' : 'none'; ?>;">
								<th scope="row">
									<label class="nzm-label" for="newsman_contact_form_7_export_form_id"><?php echo esc_html__( 'Source Form', 'newsman' ); ?></label>
								</th>
								<td>
									<select name="newsman_contact_form_7_export_form_id" id="newsman_contact_form_7_export_form_id">
										<option value=""><?php echo esc_html__( '— select a form —', 'newsman' ); ?></option>
										<?php foreach ( $cf7_forms as $cf7_post_id => $label ) : ?>
											<option value="<?php echo esc_attr( (string) $cf7_post_id ); ?>" <?php selected( (string) $form_values['newsman_contact_form_7_export_form_id'], (string) $cf7_post_id ); ?>>
												<?php echo esc_html( (string) $label ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<?php if ( empty( $cf7_forms ) ) : ?>
										<p class="description"><em><?php echo esc_html__( 'No Contact Form 7 forms are marked as newsletter forms yet. Open a CF7 form, go to the Newsman tab, and turn on both "Send to Newsman" and "Newsletter form" to make it available here.', 'newsman' ); ?></em></p>
									<?php else : ?>
										<p class="description"><?php echo esc_html__( 'Only one form per store is supported. Flamingo persists every submission of the selected form to the flamingo_inbound channel matching the form slug.', 'newsman' ); ?></p>
									<?php endif; ?>
								</td>
							</tr>
						<?php endif; ?>
					</table>
					<?php endif; ?>
					<?php if ( $this->is_wpforms_exists() ) : ?>
						<?php $this->the_shown_section_input( 'wpforms' ); ?>
					<h2><?php echo esc_html__( 'WPForms', 'newsman' ); ?></h2>
					<table class="form-table newsman-table newsman-tbl-fixed">
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_wpforms_active"><?php echo esc_html__( 'Use WPForms Integration', 'newsman' ); ?></label>
							</th>
							<td>
								<input name="newsman_wpforms_active" type="checkbox"
									id="newsman_wpforms_active" <?php echo ( ! empty( $form_values['newsman_wpforms_active'] ) && 'on' === $form_values['newsman_wpforms_active'] ) ? 'checked' : ''; ?>/>
								<p class="description"><?php echo esc_html__( 'When enabled, a Newsman section appears in the Settings panel of every WPForms form (per-form list selection, email field, and properties), and submissions push the email plus marked field values to the selected Newsman list. Disable to remove all Newsman builder controls and submission handling for WPForms.', 'newsman' ); ?></p>
							</td>
						</tr>
						<?php
						global $wpdb;
						$wpforms_export_on = ( ! empty( $form_values['newsman_wpforms_export_subscribers'] ) && 'on' === $form_values['newsman_wpforms_export_subscribers'] );
						$wpforms_forms     = $this->get_wpforms_newsletter_forms();
						// WPForms Lite does not create the entries tables; only Pro does. We still
						// render the row (per the chosen UX) but flag the empty-state.
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
						$wpforms_entries_table = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'wpforms_entries' ) );
						$wpforms_entries_exist = ! empty( $wpforms_entries_table );
						?>
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_wpforms_export_subscribers"><?php echo esc_html__( 'Export Subscribers from Form Submissions', 'newsman' ); ?></label>
							</th>
							<td>
								<input name="newsman_wpforms_export_subscribers" type="checkbox"
									id="newsman_wpforms_export_subscribers" <?php echo $wpforms_export_on ? 'checked' : ''; ?>/>
								<p class="description"><?php echo esc_html__( 'When enabled, the Newsman subscriber.list API v1 endpoint pulls subscribers from WPForms entries of the selected form instead of from WordPress users / WooCommerce orders.', 'newsman' ); ?></p>
								<?php if ( ! $wpforms_entries_exist ) : ?>
									<p class="description"><em><?php echo esc_html__( 'WPForms Lite does not store form entries — only WPForms Pro persists them to the database. Without entries, this export source will return no rows. Install or upgrade to WPForms Pro to use this feature.', 'newsman' ); ?></em></p>
								<?php endif; ?>
							</td>
						</tr>
						<tr style="display: <?php echo $wpforms_export_on ? 'table-row' : 'none'; ?>;">
							<th scope="row">
								<label class="nzm-label" for="newsman_wpforms_export_form_id"><?php echo esc_html__( 'Source Form', 'newsman' ); ?></label>
							</th>
							<td>
								<select name="newsman_wpforms_export_form_id" id="newsman_wpforms_export_form_id">
									<option value=""><?php echo esc_html__( '— select a form —', 'newsman' ); ?></option>
									<?php foreach ( $wpforms_forms as $wpforms_post_id => $label ) : ?>
										<option value="<?php echo esc_attr( (string) $wpforms_post_id ); ?>" <?php selected( (string) $form_values['newsman_wpforms_export_form_id'], (string) $wpforms_post_id ); ?>>
											<?php echo esc_html( (string) $label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<?php if ( empty( $wpforms_forms ) ) : ?>
									<p class="description"><em><?php echo esc_html__( 'No WPForms forms are marked as newsletter forms yet. Open a WPForms form, go to Settings - Newsman, and turn on both "Send to Newsman" and "Newsletter form" to make it available here.', 'newsman' ); ?></em></p>
								<?php else : ?>
									<p class="description"><?php echo esc_html__( 'Only one form per store is supported. WPForms persists every submission of the selected form to wp_wpforms_entries (Pro only).', 'newsman' ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
					</table>
					<?php endif; ?>
					<?php if ( $this->is_gravity_forms_exists() ) : ?>
						<?php $this->the_shown_section_input( 'gravity_forms' ); ?>
					<h2><?php echo esc_html__( 'Gravity Forms', 'newsman' ); ?></h2>
					<table class="form-table newsman-table newsman-tbl-fixed">
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_gravity_forms_active"><?php echo esc_html__( 'Use Gravity Forms Integration', 'newsman' ); ?></label>
							</th>
							<td>
								<input name="newsman_gravity_forms_active" type="checkbox"
									id="newsman_gravity_forms_active" <?php echo ( ! empty( $form_values['newsman_gravity_forms_active'] ) && 'on' === $form_values['newsman_gravity_forms_active'] ) ? 'checked' : ''; ?>/>
								<p class="description"><?php echo esc_html__( 'When enabled, a "Newsman" sub-page appears under each form\'s Form Settings menu (per-form list, segment, email field, and properties), and submissions push the email plus marked field values to the selected Newsman list. Disable to remove the sub-page and stop submission forwarding for Gravity Forms.', 'newsman' ); ?></p>
							</td>
						</tr>
						<?php
						$gravity_forms_export_on = ( ! empty( $form_values['newsman_gravity_forms_export_subscribers'] ) && 'on' === $form_values['newsman_gravity_forms_export_subscribers'] );
						$gravity_forms_forms     = $this->get_gravity_forms_newsletter_forms();
						?>
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_gravity_forms_export_subscribers"><?php echo esc_html__( 'Export Subscribers from Form Submissions', 'newsman' ); ?></label>
							</th>
							<td>
								<input name="newsman_gravity_forms_export_subscribers" type="checkbox"
									id="newsman_gravity_forms_export_subscribers" <?php echo $gravity_forms_export_on ? 'checked' : ''; ?>/>
								<p class="description"><?php echo esc_html__( 'When enabled, the Newsman subscriber.list API v1 endpoint pulls subscribers from Gravity Forms entries of the selected form instead of from WordPress users / WooCommerce orders.', 'newsman' ); ?></p>
							</td>
						</tr>
						<tr style="display: <?php echo $gravity_forms_export_on ? 'table-row' : 'none'; ?>;">
							<th scope="row">
								<label class="nzm-label" for="newsman_gravity_forms_export_form_id"><?php echo esc_html__( 'Source Form', 'newsman' ); ?></label>
							</th>
							<td>
								<select name="newsman_gravity_forms_export_form_id" id="newsman_gravity_forms_export_form_id">
									<option value=""><?php echo esc_html__( '— select a form —', 'newsman' ); ?></option>
									<?php foreach ( $gravity_forms_forms as $gravity_forms_form_id => $label ) : ?>
										<option value="<?php echo esc_attr( (string) $gravity_forms_form_id ); ?>" <?php selected( (string) $form_values['newsman_gravity_forms_export_form_id'], (string) $gravity_forms_form_id ); ?>>
											<?php echo esc_html( (string) $label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<?php if ( empty( $gravity_forms_forms ) ) : ?>
									<p class="description"><em><?php echo esc_html__( 'No Gravity Forms forms are marked as newsletter forms yet. Open a Gravity Forms form, go to Form Settings - Newsman, and turn on both "Send to Newsman" and "Newsletter form" to make it available here.', 'newsman' ); ?></em></p>
								<?php else : ?>
									<p class="description"><?php echo esc_html__( 'Only one form per store is supported. Gravity Forms persists every submission of the selected form to wp_gf_entry / wp_gf_entry_meta.', 'newsman' ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
					</table>
					<?php endif; ?>
					<h2>Developer</h2>
					<table class="form-table newsman-table newsman-tbl-fixed">
						<tr class="newsman_developerlogseverity">
							<th scope="row">
								<label class="nzm-label" for="newsman_developerlogseverity"><?php echo esc_html__( 'Logging level', 'newsman' ); ?></label>
							</th>
							<td>
								<?php
								// phpcs:ignore Squiz.PHP.CommentedOutCode.Found
								// @see WC_Log_Level::$level_to_severity
								?>
								<select class="nzm-small-select" name="newsman_developerlogseverity" id="">
									<option value="2000" <?php echo ( '2000' === $form_values['newsman_developerlogseverity'] ) ? "selected = ''" : ''; ?>>
										<?php echo esc_html__( 'No Logging', 'newsman' ); ?>
									</option>
									<option value="800" 
										<?php echo ( '800' === $form_values['newsman_developerlogseverity'] ) ? "selected = ''" : ''; ?>
									>
										<?php echo esc_html( __( 'Emergency', 'woocommerce' ) ); ?>
									</option>
									<option value="700" 
										<?php echo ( '700' === $form_values['newsman_developerlogseverity'] ) ? "selected = ''" : ''; ?>
									>
										<?php echo esc_html( __( 'Alert', 'woocommerce' ) ); ?>
									</option>
									<option value="600" 
										<?php echo ( '600' === $form_values['newsman_developerlogseverity'] ) ? "selected = ''" : ''; ?>
									>
										<?php echo esc_html( __( 'Critical', 'woocommerce' ) ); ?>
									</option>
									<option value="500" 
										<?php echo ( '500' === $form_values['newsman_developerlogseverity'] || empty( $form_values['newsman_developerlogseverity'] ) ) ? "selected = ''" : ''; ?>
									>
										<?php echo esc_html( __( 'Error', 'woocommerce' ) ); ?>
									</option>
									<option value="400" 
										<?php echo ( '400' === $form_values['newsman_developerlogseverity'] ) ? "selected = ''" : ''; ?>
									>
										<?php echo esc_html( __( 'Warning', 'woocommerce' ) ); ?>
									</option>
									<option value="300" 
										<?php echo ( '300' === $form_values['newsman_developerlogseverity'] ) ? "selected = ''" : ''; ?>
									>
										<?php echo esc_html( __( 'Notice', 'woocommerce' ) ); ?>
									</option>
									<option value="200" 
										<?php echo ( '200' === $form_values['newsman_developerlogseverity'] ) ? "selected = ''" : ''; ?>
									>
										<?php echo esc_html( __( 'Info', 'woocommerce' ) ); ?>
									</option>
									<option value="100" 
										<?php echo ( '100' === $form_values['newsman_developerlogseverity'] ) ? "selected = ''" : ''; ?>
									>
										<?php echo esc_html( __( 'Debug', 'woocommerce' ) ); ?>
									</option>
								</select>
								<?php if ( $this->is_woo_commerce_exists() ) : ?>
									<p class="description"><?php echo esc_html__( 'The log is in WooCommerce > Status > Logs, source newsman.', 'newsman' ); ?></p>
								<?php else : ?>
									<p class="description"><?php echo esc_html__( 'Without WooCommerce, the log is written to the PHP error log of the server, or to wp-content/debug.log when WP_DEBUG_LOG is enabled. Each line starts with [NewsMAN].', 'newsman' ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
						<tr style="display: <?php echo ( ! empty( $form_values['newsman_api'] ) && 'on' === $form_values['newsman_api'] ) ? 'table-row' : 'none'; ?>;">
							<th scope="row">
								<label class="nzm-label" for="newsman_developerapitimeout"><?php echo esc_html__( 'API Timeout', 'newsman' ); ?></label>
							</th>
							<td>
								<input class="nzm-small-input" type="number" step="1" id="newsman_developerapitimeout"
									name="newsman_developerapitimeout"
									value="<?php echo ( ! empty( $form_values['newsman_developerapitimeout'] ) ) ? esc_attr( $form_values['newsman_developerapitimeout'] ) : ''; ?>"
									placeholder="<?php echo esc_attr( $this->config->get_api_timeout() ); ?>"/>
							</td>
						</tr>
						<?php if ( $this->is_woo_commerce_exists() ) : ?>
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_developeractiveuserip"><?php echo esc_html__( 'Enable Test User IP', 'newsman' ); ?></label>
							</th>
							<td>
								<input name="newsman_developeractiveuserip" type="checkbox"
									id="newsman_developeractiveuserip" <?php echo ( ! empty( $form_values['newsman_developeractiveuserip'] ) && 'on' === $form_values['newsman_developeractiveuserip'] ) ? 'checked' : ''; ?>/>
								<?php $this->the_shown_section_input( 'developer_woocommerce' ); ?>
								<p class="description<?php echo ( ! empty( $form_values['newsman_developeractiveuserip'] ) ? ' nzm-description-error' : '' ); ?>"><?php echo esc_html__( 'Warning! Please do not use this IP address in production because it is used by API endpoint subscriber.saveSubscribe.', 'newsman' ); ?></p>
							</td>
						</tr>
						<tr style="display: <?php echo ( ! empty( $form_values['newsman_developeractiveuserip'] ) && 'on' === $form_values['newsman_developeractiveuserip'] ) ? 'table-row' : 'none'; ?>;">
							<th scope="row">
								<label class="nzm-label" for="newsman_developeruserip"><?php echo esc_html__( 'Test User IP address', 'newsman' ); ?></label>
							</th>
							<td>
								<input type="text" id="newsman_developeruserip"
									name="newsman_developeruserip"
									value="<?php echo ( ! empty( $form_values['newsman_developeruserip'] ) ) ? esc_attr( $form_values['newsman_developeruserip'] ) : ''; ?>"/>
								<p class="description">Valid user IP address.</p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label class="nzm-label" for="newsman_developerpluginlazypriority"><?php echo esc_html__( 'Plugin Loaded Priority', 'newsman' ); ?></label>
							</th>
							<td>
								<input class="nzm-small-input" type="text" id="newsman_developerpluginlazypriority"
									name="newsman_developerpluginlazypriority"
									value="<?php echo ( ! empty( $form_values['newsman_developerpluginlazypriority'] ) ) ? esc_attr( $form_values['newsman_developerpluginlazypriority'] ) : ''; ?>"/>
								<p class="description"><?php echo esc_html__( 'NewsMAN plugin Woo Commerce hooks are loaded with add_action plugins_loaded and priority set in this configuration. Default is 20.', 'newsman' ); ?></p>
							</td>
						</tr>
							<?php if ( $this->is_action_scheduler_exists() ) : ?>
							<tr>
								<th scope="row">
									<label class="nzm-label" for="newsman_developer_use_action_scheduler"><?php echo esc_html__( 'Use Action Scheduler', 'newsman' ); ?></label>
								</th>
								<td>
									<input name="newsman_developer_use_action_scheduler" type="checkbox"
										id="newsman_developer_use_action_scheduler" <?php echo ( ! empty( $form_values['newsman_developer_use_action_scheduler'] ) && 'on' === $form_values['newsman_developer_use_action_scheduler'] ) ? 'checked' : ''; ?>/>
									<?php $this->the_shown_section_input( 'action_scheduler' ); ?>
									<p class="description"><?php echo esc_html__( 'Use action scheduler plugin for some of NewsMAN API actions.', 'newsman' ); ?></p>
								</td>
							</tr>
							<tr style="display: <?php echo ( ! empty( $form_values['newsman_developer_use_action_scheduler'] ) && 'on' === $form_values['newsman_developer_use_action_scheduler'] ) ? 'table-row' : 'none'; ?>;">
								<th scope="row">
									<label class="nzm-label" for="newsman_developer_use_as_subscribe"><?php echo esc_html__( 'Use Action Scheduler for Subscribe', 'newsman' ); ?></label>
								</th>
								<td>
									<input name="newsman_developer_use_as_subscribe" type="checkbox"
										id="newsman_developer_use_as_subscribe" <?php echo ( ! empty( $form_values['newsman_developer_use_as_subscribe'] ) && 'on' === $form_values['newsman_developer_use_as_subscribe'] ) ? 'checked' : ''; ?>/>
									<p class="description"><?php echo esc_html__( 'On storefront use action scheduler for subscribe to email and SMS lists actions.', 'newsman' ); ?></p>
								</td>
							</tr>
							<tr style="display: <?php echo ( ! empty( $form_values['newsman_developer_use_action_scheduler'] ) && 'on' === $form_values['newsman_developer_use_action_scheduler'] ) ? 'table-row' : 'none'; ?>;">
								<th scope="row">
									<label class="nzm-label" for="newsman_developer_use_as_unsubscribe"><?php echo esc_html__( 'Use Action Scheduler for Unsubscribe', 'newsman' ); ?></label>
								</th>
								<td>
									<input name="newsman_developer_use_as_unsubscribe" type="checkbox"
										id="newsman_developer_use_as_unsubscribe" <?php echo ( ! empty( $form_values['newsman_developer_use_as_unsubscribe'] ) && 'on' === $form_values['newsman_developer_use_as_unsubscribe'] ) ? 'checked' : ''; ?>/>
									<p class="description"><?php echo esc_html__( 'On storefront use action scheduler for unsubscribe from email lists action.', 'newsman' ); ?></p>
								</td>
							</tr>
							<?php endif; ?>
						<?php endif; ?>
					</table>
					<div style="padding-top: 5px;">
						<input type="submit" value="<?php echo esc_attr__( 'Save Changes', 'newsman' ); ?>" class="button button-primary"/>
					</div>
				</form>
			</div>
		</section>
	</div>
</div>
