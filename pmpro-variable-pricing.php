<?php
/**
 * Plugin Name: Paid Memberships Pro - Variable Pricing Add On
 * Plugin URI: https://www.paidmembershipspro.com/add-ons/variable-pricing-add-on/
 * Description: Allow customers to set their own price when checking out for your membership levels.
 * Version: 1.0.5
 * Author: Paid Memberships Pro
 * Author URI: https://www.paidmembershipspro.com
 * Text Domain: pmpro-variable-pricing
 * Domain Path: /languages
 */

/*
	The Plan
	- Override level cost text on checkout to show text field to set price.
	- Use that price when checking out.
	- Price overrides the initial payment and any billing amount for the level.
	- Leaves trial, billing cycle, and expiration stuff alone.
	- Add "min price" and "max price" fields to edit level page.
	- Set price is the "suggested price"
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PMPROVP_VERSION', '1.0.5' );

/*
	Load plugin textdomain.
*/
function pmprovp_load_textdomain() {
	load_plugin_textdomain( 'pmpro-variable-pricing', false, plugin_basename( dirname( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'pmprovp_load_textdomain' );

/**
 * Get settings for a specified level.
 */
function pmprovp_get_settings( $level_id ) {
	$defaults = array(
		'variable_pricing' => 0,
		'min_price'        => '',
		'max_price'        => '',
		'suggested_price'  => '',
	);

	$existing_settings = empty( $level_id ) ? array() : get_option( "pmprovp_{$level_id}", array() );

	return array_merge( $defaults, $existing_settings );
}

/*
	Min Price and Max Price Fields on the edit levels page
*/
// fields on edit page
function pmprovp_pmpro_membership_level_after_other_settings() {
	global $pmpro_currency_symbol;
	$level_id = isset( $_REQUEST['edit'] ) ? intval( $_REQUEST['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only; selects which level's settings to display on the edit level page.
	if ( $level_id > 0 ) {
		$vpfields         = pmprovp_get_settings( $level_id );
		$variable_pricing = $vpfields['variable_pricing'];
		$min_price        = $vpfields['min_price'];
		$max_price        = $vpfields['max_price'];
		$suggested_price  = $vpfields['suggested_price'];
	} else {
		$variable_pricing = 0;
		$min_price        = '';
		$max_price        = '';
		$suggested_price  = '';
	}
	if ( ! empty( $variable_pricing ) ) {
		$section_visibility = 'visible';
		$section_activated  = 'true';
	} else {
		$section_visibility = 'hidden';
		$section_activated  = 'false';
	}
	?>
	<div id="pmpro-variable-pricing" class="pmpro_section" data-visibility="<?php echo esc_attr( $section_visibility ); ?>" data-activated="<?php echo esc_attr( $section_activated ); ?>">
		<div class="pmpro_section_toggle">
			<button class="pmpro_section-toggle-button" type="button" aria-expanded="<?php echo $section_visibility === 'hidden' ? 'false' : 'true'; ?>">
				<span class="dashicons dashicons-arrow-<?php echo $section_visibility === 'hidden' ? 'down' : 'up'; ?>-alt2"></span>
				<?php esc_html_e( 'Variable Pricing Settings', 'pmpro-variable-pricing' ); ?>
			</button>
		</div>
		<div class="pmpro_section_inside" <?php echo $section_visibility === 'hidden' ? 'style="display: none"' : ''; ?>>
			<p>
				<?php esc_html_e( 'If variable pricing is enabled, users will be able to set their own price at checkout. That price will override any initial payment and billing amount values you set on this level. You can set the minimum, maximum, and suggested price for this level.', 'pmpro-variable-pricing' ); ?>
				<?php
					$variable_pricing_link = '<a title="' . esc_attr__( 'Paid Memberships Pro - Variable Pricing Add On Documentation', 'pmpro-variable-pricing' ) . '" target="_blank" rel="nofollow noopener" href="https://www.paidmembershipspro.com/add-ons/variable-pricing-add-on/?utm_source=plugin&utm_medium=pmpro-variable-pricing&utm_campaign=add-ons">' . esc_html__( 'Variable Pricing', 'pmpro-variable-pricing' ) . '</a>';
					// translators: %s: Link to Variable Pricing doc.
					printf( esc_html__('Learn more about %s.', 'pmpro-variable-pricing' ), $variable_pricing_link ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			</p>
			<table>
				<tbody class="form-table">
					<tr>
						<th scope="row" valign="top"><label for="pmprovp_variable_pricing"><?php esc_html_e( 'Enable', 'pmpro-variable-pricing' ); ?></label></th>
						<td>
							<input type="checkbox" name="variable_pricing" id="pmprovp_variable_pricing" value="1" <?php checked( $variable_pricing, '1' ); ?> /> <label for="pmprovp_variable_pricing"><?php esc_html_e( 'Enable Variable Pricing', 'pmpro-variable-pricing' ); ?></label>
						</td>
					</tr>
					<tr class="pmprovp_setting">
						<th scope="row" valign="top"><label for="pmprovp_min_price"><?php esc_html_e( 'Min Price', 'pmpro-variable-pricing' ); ?></label></th>
						<td>
							<?php echo esc_html( $pmpro_currency_symbol ); ?> <input type="text" name="min_price" id="pmprovp_min_price" value="<?php echo esc_attr( $min_price ); ?>" class="regular-text" />
						</td>
					</tr>
					<tr class="pmprovp_setting">
						<th scope="row" valign="top"><label for="pmprovp_max_price"><?php esc_html_e( 'Max Price', 'pmpro-variable-pricing' ); ?></label></th>
						<td>
							<?php echo esc_html( $pmpro_currency_symbol ); ?> <input type="text" name="max_price" id="pmprovp_max_price" value="<?php echo esc_attr( $max_price ); ?>" class="regular-text" />
							<p class="description"><?php esc_html_e( 'Leave this blank to allow any maximum amount.', 'pmpro-variable-pricing' ); ?></p>
						</td>
					</tr>
					<tr class="pmprovp_setting">
						<th scope="row" valign="top"><label for="pmprovp_suggested_price"><?php esc_html_e( 'Suggested Price', 'pmpro-variable-pricing' ); ?></label></th>
						<td>
							<?php echo esc_html( $pmpro_currency_symbol ); ?> <input type="text" name="suggested_price" id="pmprovp_suggested_price" value="<?php echo esc_attr( $suggested_price ); ?>" class="regular-text" />
							<p class="description"><?php esc_html_e( 'You may leave this blank.', 'pmpro-variable-pricing' ); ?></p>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
	<script>
		jQuery(document).ready(function(){
			function pmprovp_toggleSettings() {
				var pmprovp_enabled = jQuery('#pmprovp_variable_pricing:checked').val();

				if(typeof pmprovp_enabled == 'undefined') {
					//disabled
					jQuery('tr.pmprovp_setting').hide();
				} else {
					//enabled
					jQuery('tr.pmprovp_setting').show();
				}
			}

			jQuery('#pmprovp_variable_pricing').change(function(){pmprovp_toggleSettings()});

			pmprovp_toggleSettings();
		});
	</script>
	<?php
}
add_action( 'pmpro_membership_level_before_content_settings', 'pmprovp_pmpro_membership_level_after_other_settings', 1 );

// save level cost text when the level is saved/added
function pmprovp_pmpro_save_membership_level( $level_id ) {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce and capability are verified by PMPro core before pmpro_save_membership_level fires (adminpages/membershiplevels.php).
	$variable_pricing = isset( $_REQUEST['variable_pricing'] ) ? intval( $_REQUEST['variable_pricing'] ) : 0;
	$min_price        = isset( $_REQUEST['min_price'] ) ? preg_replace( '/[^0-9.]/', '', sanitize_text_field( wp_unslash( $_REQUEST['min_price'] ) ) ) : '';
	$max_price        = isset( $_REQUEST['max_price'] ) ? preg_replace( '/[^0-9.]/', '', sanitize_text_field( wp_unslash( $_REQUEST['max_price'] ) ) ) : '';
	$suggested_price  = isset( $_REQUEST['suggested_price'] ) ? preg_replace( '/[^0-9.]/', '', sanitize_text_field( wp_unslash( $_REQUEST['suggested_price'] ) ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	update_option(
		'pmprovp_' . $level_id, array(
			'variable_pricing' => $variable_pricing,
			'min_price'        => $min_price,
			'max_price'        => $max_price,
			'suggested_price'  => $suggested_price,
		)
	);
}
add_action( 'pmpro_save_membership_level', 'pmprovp_pmpro_save_membership_level' );

/*
	Show form at checkout.
*/
// override level cost text on checkout page and show the variable price on other level displays
function pmprovp_pmpro_level_cost_text( $text, $level, $tags = true ) {
	global $pmpro_pages, $pmpro_review;

	// Bail if this level does not use variable pricing.
	if ( empty( $level->id ) ) {
		return $text;
	}
	$vpfields = pmprovp_get_settings( $level->id );
	if ( empty( $vpfields ) || empty( $vpfields['variable_pricing'] ) ) {
		return $text;
	}

	// Hide the cost text on the checkout page.
	if ( ! empty( $pmpro_pages['checkout'] ) && is_page( $pmpro_pages['checkout'] ) && ! did_action( 'pmpro_after_checkout' ) ) {
		// Bail if we are in the review step.
		if ( $pmpro_review ) {
			return $text;
		}

		return '';
	}

	// Hide the cost text when a discount code is applied at checkout, like on the checkout page.
	// The member's entered price overrides the code's price, so the code's cost text would be wrong.
	$is_applydiscountcode = isset( $_REQUEST['action'] ) && 'applydiscountcode' === $_REQUEST['action']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check matching core's services.php routing.
	if ( $is_applydiscountcode ) {
		return '';
	}

	// Show the variable price on front-end level displays like the levels page and Level Price block.
	// Skip a member's level (which has a startdate) so emails, the account page, and level history show the price they pay.
	if ( is_admin() || isset( $level->startdate ) ) {
		return $text;
	}

	// Keep core's text when it describes terms the variable price text leaves out: a billing limit, a trial, tax, or a subscription delay.
	if (
		! empty( $level->billing_limit )
		|| ! empty( $level->trial_limit )
		|| ( get_option( 'pmpro_tax_state' ) && get_option( 'pmpro_tax_rate' ) )
		|| ( function_exists( 'pmpro_get_subscription_delay' ) && pmpro_get_subscription_delay( $level->id, ! empty( $level->code_id ) ? $level->code_id : null ) )
	) {
		return $text;
	}

	$text = pmprovp_get_price_text_description( $level );
	if ( ! $tags ) {
		$text = wp_strip_all_tags( str_replace( '<br />', ' ', $text ) );
	}

	return $text;
}
add_filter( 'pmpro_level_cost_text', 'pmprovp_pmpro_level_cost_text', 10, 3 );


/**
 * Display Variable Price details column on Membership Levels Settings Page
 *
 */
function pmprovp_pmpro_membership_levels_table_extra_cols_header( $level ) {
	?>
	<th><?php esc_html_e( 'Variable Pricing', 'pmpro-variable-pricing' ); ?></th>
	<?php
}
add_action( 'pmpro_membership_levels_table_extra_cols_header', 'pmprovp_pmpro_membership_levels_table_extra_cols_header' );

/**
 * Get the variable price description for a level, such as the price range and suggested price.
 *
 * @param object $level The level object.
 * @return string The description, or an empty string if the level does not use variable pricing.
 */
function pmprovp_get_price_text_description( $level ) {
	// get variable pricing info
	$vpfields = pmprovp_get_settings( $level->id );

	// No variable pricing? Return an empty string.
	if ( empty( $vpfields ) || empty( $vpfields['variable_pricing'] ) ) {
		return '';
	}

	// Get the variable pricing data from the level.
	$min_price       = $vpfields['min_price'];
	$max_price       = $vpfields['max_price'];
	$suggested_price = $vpfields['suggested_price'];

	// Setup price text description based on price ranges.
	if ( ! empty( $max_price ) && ! empty( $min_price ) ) {
		if ( empty( $level->billing_amount ) || $level->billing_amount <= 0 ) {
			$price_text_description = sprintf(
				// translators: %1$s - min price, %2$s - max price
				__( 'Between %1$s and %2$s.', 'pmpro-variable-pricing' ),
				esc_html( pmpro_formatPrice( $vpfields['min_price'] ) ),
				esc_html( pmpro_formatPrice( $vpfields['max_price'] ) )
			);
		} elseif ( $level->cycle_number == 1 ) {
			$price_text_description = sprintf(
				// translators: %1$s - min price, %2$s - max price, %3$s - billing period
				__( 'Between %1$s and %2$s per %3$s.', 'pmpro-variable-pricing' ),
				esc_html( pmpro_formatPrice( $vpfields['min_price'] ) ),
				esc_html( pmpro_formatPrice( $vpfields['max_price'] ) ),
				esc_html( pmpro_translate_billing_period( $level->cycle_period, $level->cycle_number ) )
			);
		} else {
			$price_text_description = sprintf(
				// translators: %1$s - min price, %2$s - max price, %3$d - cycle number, %4$s - billing period
				__( 'Between %1$s and %2$s every %3$d %4$s.', 'pmpro-variable-pricing' ),
				esc_html( pmpro_formatPrice( $vpfields['min_price'] ) ),
				esc_html( pmpro_formatPrice( $vpfields['max_price'] ) ),
				esc_html( $level->cycle_number ),
				esc_html( pmpro_translate_billing_period( $level->cycle_period, $level->cycle_number ) )
			);
		}
	} elseif( ! empty( $min_price ) && empty( $max_price ) ) {
		if ( empty( $level->billing_amount ) || $level->billing_amount <= 0 ) {
			$price_text_description = sprintf(
				// translators: %s - min price
				__( 'Minimum price of %s or higher.', 'pmpro-variable-pricing' ),
				esc_html( pmpro_formatPrice( $vpfields['min_price'] ) )
			);
		} elseif ( $level->cycle_number == 1 ) {
			$price_text_description = sprintf(
				// translators: %1$s - min price, %2$s - billing period
				__( 'Minimum price of %1$s per %2$s.', 'pmpro-variable-pricing' ),
				esc_html( pmpro_formatPrice( $vpfields['min_price'] ) ),
				esc_html( pmpro_translate_billing_period( $level->cycle_period, $level->cycle_number ) )
			);
		} else {
			$price_text_description = sprintf(
				// translators: %1$s - min price, %2$d - cycle number, %3$s - billing period
				__( 'Minimum price of %1$s every %2$d %3$s.', 'pmpro-variable-pricing' ),
				esc_html( pmpro_formatPrice( $vpfields['min_price'] ) ),
				esc_html( $level->cycle_number ),
				esc_html( pmpro_translate_billing_period( $level->cycle_period, $level->cycle_number ) )
			);
		}
	} elseif( ! empty( $max_price ) && empty( $min_price ) ) {
		if ( empty( $level->billing_amount ) || $level->billing_amount <= 0 ) {
			$price_text_description = sprintf(
				// translators: %s - max price
				__( 'Maximum price of %s or lower.', 'pmpro-variable-pricing' ),
				esc_html( pmpro_formatPrice( $vpfields['max_price'] ) )
			);
		} elseif ( $level->cycle_number == 1 ) {
			$price_text_description = sprintf(
				// translators: %1$s - max price, %2$s - billing period
				__( 'Maximum price of %1$s per %2$s.', 'pmpro-variable-pricing' ),
				esc_html( pmpro_formatPrice( $vpfields['max_price'] ) ),
				esc_html( pmpro_translate_billing_period( $level->cycle_period, $level->cycle_number ) )
			);
		} else {
			$price_text_description = sprintf(
				// translators: %1$s - max price, %2$d - cycle number, %3$s - billing period
				__( 'Maximum price of %1$s every %2$d %3$s.', 'pmpro-variable-pricing' ),
				esc_html( pmpro_formatPrice( $vpfields['max_price'] ) ),
				esc_html( $level->cycle_number ),
				esc_html( pmpro_translate_billing_period( $level->cycle_period, $level->cycle_number ) )
			);
		}
	} else {
		if ( empty( $level->billing_amount ) || $level->billing_amount <= 0 ) {
			$price_text_description = __( 'Any.', 'pmpro-variable-pricing' );
		} elseif ( $level->cycle_number == 1 ) {
			$price_text_description = sprintf(
				// translators: %s - billing period
				__( 'Any price per %s.', 'pmpro-variable-pricing' ),
				esc_html( pmpro_translate_billing_period( $level->cycle_period, $level->cycle_number ) )
			);
		} else {
			$price_text_description = sprintf(
				// translators: %1$d - cycle number, %2$s - billing period
				__( 'Any price every %1$d %2$s.', 'pmpro-variable-pricing' ),
				esc_html( $level->cycle_number ),
				esc_html( pmpro_translate_billing_period( $level->cycle_period, $level->cycle_number ) )
			);
		}
	}

	// Show suggested price if specified.
	if ( ! empty( $suggested_price ) ) {
		$price_text_description .= '<br />';
		if ( empty( $level->billing_amount) || $level->billing_amount <= 0 ) {
			$price_text_description .= sprintf(
				// translators: %s - suggested price
				__( 'Suggested Price: %s.', 'pmpro-variable-pricing' ),
				esc_html( pmpro_formatPrice( $vpfields['suggested_price'] ) )
			);
		} elseif ( $level->cycle_number == 1 ) {
			$price_text_description .= sprintf(
				// translators: %1$s - suggested price, %2$s - billing period
				__( 'Suggested Price: %1$s per %2$s.', 'pmpro-variable-pricing' ),
				esc_html( pmpro_formatPrice( $vpfields['suggested_price'] ) ),
				esc_html( pmpro_translate_billing_period( $level->cycle_period, $level->cycle_number ) )
			);
		} else {
			$price_text_description .= sprintf(
				// translators: %1$s - suggested price, %2$d - cycle number, %3$s - billing period
				__( 'Suggested Price: %1$s every %2$d %3$s.', 'pmpro-variable-pricing' ),
				esc_html( pmpro_formatPrice( $vpfields['suggested_price'] ) ),
				esc_html( $level->cycle_number ),
				esc_html( pmpro_translate_billing_period( $level->cycle_period, $level->cycle_number ) )
			);
		}
	}

	return $price_text_description;
}

/**
 * Display Variable Price level details on Membership Levels Settings Page
 *
 */
function pmprovp_pmpro_membership_levels_table_extra_cols_body( $level ) {
	$price_text_description = pmprovp_get_price_text_description( $level );
	?>
	<td>
		<?php
		// No variable pricing? Show "--".
		if ( empty( $price_text_description ) ) {
			echo '--';
		} else {
			// Display the price text and suggested price in the row.
			echo wp_kses_post( $price_text_description );
		}
		?>
	</td>
	<?php
}
add_action( 'pmpro_membership_levels_table_extra_cols_body', 'pmprovp_pmpro_membership_levels_table_extra_cols_body' );

// show form
function pmprovp_pmpro_checkout_after_level_cost() {
	global $pmpro_level, $gateway, $pmpro_review, $pmpro_currencies, $pmpro_currency, $pmpro_currency_symbol;

	// Return if we are in the review step.
	if ( $pmpro_review ) {
		return;
	}

	// get variable pricing info
	$vpfields = pmprovp_get_settings( $pmpro_level->id );

	// no variable pricing? just return
	if ( empty( $vpfields ) || empty( $vpfields['variable_pricing'] ) ) {
		return;
	}

	// okay, now we're showing the form
	$min_price       = $vpfields['min_price'];
	$max_price       = $vpfields['max_price'];
	$suggested_price = $vpfields['suggested_price'];


	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only; the value is cast with floatval and escaped on output.
	if ( isset( $_REQUEST['price'] ) ) {
		$price = preg_replace( '[^0-9\.]', '', floatval( $_REQUEST['price'] ) );
	} else {
		$price = $suggested_price;
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	// setup price text description based on price ranges
	if ( ! empty( $max_price ) && ! empty( $min_price ) ) {
		$price_text_description = sprintf(
			__( 'Enter a price between %1$s and %2$s.', 'pmpro-variable-pricing' ),
			esc_html( pmpro_formatPrice( $vpfields['min_price'] ) ),
			esc_html( pmpro_formatPrice( $vpfields['max_price'] ) )
		);
	} elseif( ! empty( $min_price ) && empty( $max_price ) ) {
		$price_text_description = sprintf(
			__( 'Enter a minimum price of %s or higher.', 'pmpro-variable-pricing' ),
			esc_html( pmpro_formatPrice( $vpfields['min_price'] ) )
		);
	} elseif( ! empty( $max_price ) && empty( $min_price ) ) {
		$price_text_description = sprintf(
			__( 'Enter a price of %s or lower.', 'pmpro-variable-pricing' ),
			esc_html( pmpro_formatPrice( $vpfields['max_price'] ) )
		);
	} else {
		$price_text_description = __( 'Enter a price for your membership', 'pmpro-variable-pricing' );
	}

	/**
	 * @filter pmpropvp_checkout_price_description - Filter to modify the variable price description text
	 * @param string $price_text_description
	 */
	$price_text_description = apply_filters( 'pmpropvp_checkout_price_description', $price_text_description );
		
	if ( empty( $pmpro_currencies[$pmpro_currency]['position'] ) || $pmpro_currencies[$pmpro_currency]['position'] == 'left' ) {
		$price_text = sprintf(
			__( 'Your Price (%s)', 'pmpro-variable-pricing' ),
			esc_html( $pmpro_currency_symbol )
		);
	} else {
		$price_text = __( 'Your Price', 'pmpro-variable-pricing' );
	}
	
	/**
	 * @filter pmprovp_checkout_price_input_label - Filter to modify the label for the Variable Price input box on the checkout page
	 * @param string $price_text
	 */
	$price_text = apply_filters( 'pmprovp_checkout_price_input_label', $price_text );

?>
	<fieldset id="pmprovp_fields" class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_fieldset', 'pmprovp_fields' ) ); ?>">
		<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_card' ) ); ?>">
			<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_card_content' ) ); ?>">
				<legend class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_legend' ) ); ?>">
					<h2 class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_heading pmpro_font-large' ) ); ?>"><?php esc_html_e( 'Membership Pricing', 'pmpro-variable-pricing' ); ?></h2>
				</legend>
				<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_fields' ) ); ?>">
					<div id="pmprovp-price-description" class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_fields-description', 'pmprovp-price-description' ) ) ?>">
						<?php echo esc_html( $price_text_description ); ?>
					</div>
					<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_field pmpro_form_field-text pmpro_form_field-price pmpro_form_field-required', 'pmpro_form_field-price' ) ) ?>">
						<label for="price" class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_label' ) ); ?>">
							<?php echo esc_html( $price_text ); ?>
							<span class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_asterisk' ) ); ?>"> <abbr title="<?php esc_attr_e( 'Required Field' ,'pmpro-variable-pricing' ); ?>">*</abbr></span>
						</label>
						<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmprovp_field-price' ) ); ?>">
							<input type="text" id="price" name="price" aria-describedby="pmprovp-price-description" size="20" required class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_input pmpro_form_input-text pmpro_form_input-price pmpro_form_input-required pmpro_alter_price', 'pmpro_form_input-price' ) ); ?>" style="align-self: start" value="<?php echo esc_attr( $price ); ?>" />
							<?php
							// Show recurring period if applicable.
							if ( ! empty( $pmpro_level->billing_amount ) && $pmpro_level->billing_amount > 0 ) {
								if  ( 1 == $pmpro_level->cycle_number ) {
									// translators: %s - period.
									echo esc_html( sprintf( __( 'per %s', 'pmpro-variable-pricing' ), pmpro_translate_billing_period( $pmpro_level->cycle_period, $pmpro_level->cycle_number ) ) );
								} else {
									// translators: %1$d - number, %2$s - period.
									echo esc_html( sprintf( __( 'every %1$d %2$s', 'pmpro-variable-pricing' ), $pmpro_level->cycle_number, pmpro_translate_billing_period( $pmpro_level->cycle_period, $pmpro_level->cycle_number ) ) );
								}
							}
							?>
						</div> <!-- end pmprovp_field-price -->
					</div> <!-- end pmpro_form_field -->
				</div> <!-- end pmpro_form_fields -->
			</div> <!-- end pmpro_card_content -->
		</div> <!-- end pmpro_card -->
	</fieldset>
<?php
}
add_action( 'pmpro_checkout_boxes', 'pmprovp_pmpro_checkout_after_level_cost', 5 );

// set price
function pmprovp_pmpro_checkout_level( $level ) {
	// Get variable pricing info.
	$vpfields = pmprovp_get_settings( $level->id );

	// Make sure level has variable pricing.
	if ( empty( $vpfields ) || empty( $vpfields['variable_pricing'] ) ) {
		return $level;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Value cast with floatval and validated against min/max in pmprovp_pmpro_registration_checks().
	if ( isset( $_REQUEST['price'] ) ) {
		$price = preg_replace( '[^0-9\.\,]', '', floatval( $_REQUEST['price'] ) );
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ( isset( $price ) ) {
		$level->initial_payment = $price;

		if ( $level->billing_amount > 0 ) {
			$level->billing_amount = $price;
		}
	}

	return $level;
}
add_filter( 'pmpro_checkout_level', 'pmprovp_pmpro_checkout_level', 9 ); // Priority 9 so price Add Ons at 10, like Proration, see the chosen price.

/**
 * Check if price is between min and max value.
 * If no max value is set, set it to unlimited.
 */
function pmprovp_pmpro_registration_checks( $continue ) {
	// only bother if we are continuing already
	if ( $continue ) {
		global $pmpro_msg, $pmpro_msgt;

		// get values
		$level    = pmpro_getLevelAtCheckout();
		$level_id = empty( $level->id ) ? null : intval( $level->id );
		$vpfields = pmprovp_get_settings( $level_id );

		// Bail if the Variable Pricing is not set for this level.
		if( empty( $vpfields['variable_pricing'] ) ){
			return $continue;
		}

		// Get the price. If no price was submitted (e.g. a form without the price field), check the level's saved price, which is what will be charged.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Value cast with floatval; this function enforces the min/max price.
		if ( isset( $_REQUEST['price'] ) ) {
			$price = preg_replace( '[^0-9\.]', '', floatval( $_REQUEST['price'] ) );
		} else {
			$saved_level = pmpro_getLevel( $level_id );
			$price       = empty( $saved_level->initial_payment ) ? 0 : $saved_level->initial_payment;
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		// check that the price falls between the min and max
		if ( (float) $price < (float) $vpfields['min_price'] ) {
			$pmpro_msg  = sprintf(
				// translators: %s - formatted price.
				__( 'The lowest accepted price is %s. Please enter a new amount.', 'pmpro-variable-pricing' ),
				esc_html( pmpro_formatPrice( $vpfields['min_price'] ) )
			);
			$pmpro_msgt = 'pmpro_error';
			$continue   = false;
		} elseif ( ! empty( $vpfields['max_price'] ) && ( (float) $price > (float) $vpfields['max_price'] ) ) {
			$pmpro_msg  = sprintf(
				// translators: %s - formatted price.
				__( 'The highest accepted price is %s. Please enter a new amount.', 'pmpro-variable-pricing' ),
				esc_html( pmpro_formatPrice( $vpfields['max_price'] ) )
			);
			$pmpro_msgt = 'pmpro_error';
			$continue   = false;
		}

		// all good!
	}

	return $continue;
}
add_filter( 'pmpro_registration_checks', 'pmprovp_pmpro_registration_checks' );

// save fields in session for PayPal Express/etc
function pmprovp_pmpro_paypalexpress_session_vars() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Value cast with floatval before it is stored in the session.
	if ( ! empty( $_REQUEST['price'] ) ) {
		$_SESSION['price'] = floatval( $_REQUEST['price'] );
	} else {
		$_SESSION['price'] = '';
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
}
add_action( 'pmpro_paypalexpress_session_vars', 'pmprovp_pmpro_paypalexpress_session_vars' );
add_action( 'pmpro_before_send_to_twocheckout', 'pmprovp_pmpro_paypalexpress_session_vars', 10, 2 );

// Load fields from session if available.
function pmprovp_init_load_session_vars() {
	if(function_exists('pmpro_start_session')) {
		pmpro_start_session();
	}

	if ( empty( $_REQUEST['price'] ) && ! empty( $_SESSION['price'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only checks whether a price was submitted before restoring it from the session.
		$_REQUEST['price'] = floatval( $_SESSION['price'] );
	}
}
add_action( 'pmpro_checkout_preheader_before_get_level_at_checkout', 'pmprovp_init_load_session_vars', 5 );

/**
 * Register and set variables for JavaScript
 */
function pmprovp_load_scripts() {

	global $gateway, $pmpro_level;

	if ( empty( $pmpro_level ) ) {
		return;
	}

	// get variable pricing info
	$vpfields = pmprovp_get_settings( $pmpro_level->id );

	// no variable pricing? just return
	if ( empty( $vpfields ) || empty( $vpfields['variable_pricing'] ) ) {
		return;
	}

	// Bail if PMPro is not loaded.
	if ( ! function_exists( 'pmpro_getGateway' ) ) {
		return;
	}

	if ( empty( $gateway ) ) {
		$gateway = get_option( 'pmpro_gateway' );
	}

	wp_register_script( 'pmprovp', plugins_url( 'javascript/pmpro-variable-pricing.js', __FILE__ ), array( 'jquery' ), PMPROVP_VERSION, true );

	wp_localize_script(
		'pmprovp', 'pmprovp', array(
			'settings'        => array(
				'gateway'         => pmpro_getGateway(),
				'gateway_billing' => ( in_array( $gateway, array( 'paypalexpress', 'twocheckout' ) ) !== false ) ? 'false' : 'true',
			),
			'pricing_billing' => ! pmpro_isLevelFree( $pmpro_level ) ? 'true' : 'false',
			'vp_data' => wp_json_encode( $vpfields )
		)
	);
}
add_action( 'wp_enqueue_scripts', 'pmprovp_load_scripts', 5 );

/**
 * Split register/localize and enqueue operation to simplify unhooking JS from plugin if needed
 */
function pmprovp_enqueue_scripts() {

	global $pmpro_level;

	if ( empty( $pmpro_level ) ) {
		return;
	}

	// get variable pricing info
	$vpfields = pmprovp_get_settings( $pmpro_level->id );

	// no variable pricing? just return
	if ( empty( $vpfields ) || empty( $vpfields['variable_pricing'] ) ) {
		return;
	}

	wp_enqueue_script( 'pmprovp' );
}
add_action( 'wp_enqueue_scripts', 'pmprovp_enqueue_scripts', 15 );

/*
Function to add links to the plugin row meta
*/
function pmprovp_plugin_row_meta( $links, $file ) {
	if ( strpos( $file, 'pmpro-variable-pricing.php' ) !== false ) {
		$new_links = array(
			'<a href="' . esc_url( 'https://www.paidmembershipspro.com/add-ons/variable-pricing-add-on/' ) . '" title="' . esc_attr__( 'View Documentation', 'pmpro-variable-pricing' ) . '">' . esc_html__( 'Docs', 'pmpro-variable-pricing' ) . '</a>',
			'<a href="' . esc_url( 'https://www.paidmembershipspro.com/support/' ) . '" title="' . esc_attr__( 'Visit Customer Support Forum', 'pmpro-variable-pricing' ). '">' . esc_html__( 'Support', 'pmpro-variable-pricing' ) . '</a>',
		);
		$links     = array_merge( $links, $new_links );
	}
	return $links;
}
add_filter( 'plugin_row_meta', 'pmprovp_plugin_row_meta', 10, 2 );

