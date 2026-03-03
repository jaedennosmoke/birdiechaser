<?php
/**
 * Checkout Form - Custom Layout
 *
 * @package BirdieChaser Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check if cart is empty
if ( ! WC()->cart || WC()->cart->is_empty() ) {
	wc_get_template( 'cart/cart-empty.php' );
	return;
}

do_action( 'woocommerce_before_checkout_form', $checkout );

// If checkout registration is disabled and not logged in, show notice
if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) );
	return;
}
?>

<div class="return-to-cart-link">
	<a href="<?php echo esc_url( wc_get_cart_url() ); ?>">← Return to Cart</a>
</div>

<h1 class="checkout-title">Checkout</h1>

<form name="checkout" method="post" class="checkout woocommerce-checkout" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data">

	<div class="checkout-columns">
		
		<!-- LEFT COLUMN: Express Checkout + Customer Details + Payment -->
		<div class="checkout-left-column">
			
			<!-- Express Checkout Section -->
			<div class="express-checkout-section">
				<h3>Express Checkout</h3>
				<div class="express-checkout-buttons">
					<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>
				</div>
				<div class="express-checkout-divider">
					<span>Or continue below</span>
				</div>
			</div>
			
			<?php if ( $checkout->get_checkout_fields() ) : ?>
				
				<div id="customer_details">
					<div class="col-1">
						<?php do_action( 'woocommerce_checkout_billing' ); ?>
					</div>

					<div class="col-2">
						<?php do_action( 'woocommerce_checkout_shipping' ); ?>
					</div>
				</div>

				<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>
			<?php endif; ?>
			
			<!-- Payment Section -->
			<div class="checkout-payment-section">
				<h3 id="payment_heading"><?php esc_html_e( 'Payment method', 'woocommerce' ); ?></h3>
				<?php woocommerce_checkout_payment(); ?>
			</div>

		</div>
		
		<!-- RIGHT COLUMN: Order Summary Only -->
		<div class="checkout-right-column">
			<div class="order-summary-card">
				<h3><?php esc_html_e( 'Order summary', 'woocommerce' ); ?></h3>
				
				<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>

				<div id="order_review" class="woocommerce-checkout-review-order">
					<?php wc_get_template( 'checkout/review-order.php' ); ?>
				</div>

				<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
			</div>
		</div>
		
	</div>

</form>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>