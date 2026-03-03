<?php
/**
 * Cart totals - Custom Layout with Cross-sells Carousel and Coupon
 *
 * @package BirdieChaser Theme
 */

defined( 'ABSPATH' ) || exit;

// Get cross-sells
$cross_sells = array_filter( array_map( 'wc_get_product', WC()->cart->get_cross_sells() ), 'wc_products_array_filter_visible' );
?>

<?php if ( $cross_sells ) : ?>
<div class="cross-sells bc-carousel-section">
	<h2><?php echo esc_html( apply_filters( 'woocommerce_product_cross_sells_products_heading', __( 'You almost forgot...', 'woocommerce' ) ) ); ?></h2>

	<div class="bc-cross-sells-carousel">
		<button class="bc-carousel-nav bc-carousel-prev" aria-label="Previous product"></button>
		
		<div class="bc-carousel-track-wrapper">
			<ul class="products columns-1 bc-carousel-track">
				<?php foreach ( $cross_sells as $cross_sell ) : ?>
					<?php
					$post_object = get_post( $cross_sell->get_id() );
					setup_postdata( $GLOBALS['post'] =& $post_object );
					wc_get_template_part( 'content', 'product' );
					?>
				<?php endforeach; ?>
			</ul>
		</div>
		
		<button class="bc-carousel-nav bc-carousel-next" aria-label="Next product"></button>
	</div>
	
	<div class="bc-carousel-dots"></div>
</div>

<script>
(function() {
	document.addEventListener('DOMContentLoaded', function() {
		var track = document.querySelector('.bc-carousel-track');
		if (!track) return;
		
		var items = track.querySelectorAll('li.product');
		var prevBtn = document.querySelector('.bc-carousel-prev');
		var nextBtn = document.querySelector('.bc-carousel-next');
		var dotsContainer = document.querySelector('.bc-carousel-dots');
		var currentIndex = 0;
		var totalItems = items.length;
		
		if (totalItems === 0) return;
		
		// Create dots
		for (var i = 0; i < totalItems; i++) {
			var dot = document.createElement('button');
			dot.className = 'bc-carousel-dot' + (i === 0 ? ' active' : '');
			dot.setAttribute('aria-label', 'Go to product ' + (i + 1));
			dot.setAttribute('data-index', i);
			dotsContainer.appendChild(dot);
		}
		
		var dots = dotsContainer.querySelectorAll('.bc-carousel-dot');
		
		function updateCarousel() {
			track.style.transform = 'translateX(-' + (currentIndex * 100) + '%)';
			for (var i = 0; i < dots.length; i++) {
				dots[i].classList.toggle('active', i === currentIndex);
			}
			prevBtn.style.opacity = currentIndex === 0 ? '0.4' : '1';
			nextBtn.style.opacity = currentIndex === totalItems - 1 ? '0.4' : '1';
		}
		
		dotsContainer.addEventListener('click', function(e) {
			if (e.target.classList.contains('bc-carousel-dot')) {
				currentIndex = parseInt(e.target.getAttribute('data-index'));
				updateCarousel();
			}
		});
		
		prevBtn.addEventListener('click', function() {
			if (currentIndex > 0) { currentIndex--; updateCarousel(); }
		});
		
		nextBtn.addEventListener('click', function() {
			if (currentIndex < totalItems - 1) { currentIndex++; updateCarousel(); }
		});
		
		// Touch/swipe
		var touchStartX = 0;
		track.addEventListener('touchstart', function(e) {
			touchStartX = e.changedTouches[0].screenX;
		}, { passive: true });
		
		track.addEventListener('touchend', function(e) {
			var diff = touchStartX - e.changedTouches[0].screenX;
			if (Math.abs(diff) > 50) {
				if (diff > 0 && currentIndex < totalItems - 1) currentIndex++;
				else if (diff < 0 && currentIndex > 0) currentIndex--;
				updateCarousel();
			}
		}, { passive: true });
		
		updateCarousel();
	});
})();
</script>
<?php wp_reset_postdata(); ?>
<?php endif; ?>

<div class="cart_totals <?php echo ( WC()->customer->has_calculated_shipping() ) ? 'calculated_shipping' : ''; ?>">

	<?php do_action( 'woocommerce_before_cart_totals' ); ?>

	<h2><?php esc_html_e( 'Cart totals', 'woocommerce' ); ?></h2>

	<table cellspacing="0" class="shop_table shop_table_responsive">

		<tr class="cart-subtotal">
			<th><?php esc_html_e( 'Subtotal', 'woocommerce' ); ?></th>
			<td data-title="<?php esc_attr_e( 'Subtotal', 'woocommerce' ); ?>"><?php wc_cart_totals_subtotal_html(); ?></td>
		</tr>

		<?php foreach ( WC()->cart->get_coupons() as $code => $coupon ) : ?>
			<tr class="cart-discount coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
				<th><?php wc_cart_totals_coupon_label( $coupon ); ?></th>
				<td data-title="<?php echo esc_attr( wc_cart_totals_coupon_label( $coupon, false ) ); ?>"><?php wc_cart_totals_coupon_html( $coupon ); ?></td>
			</tr>
		<?php endforeach; ?>

		<?php if ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) : ?>
			<?php do_action( 'woocommerce_cart_totals_before_shipping' ); ?>
			<?php wc_cart_totals_shipping_html(); ?>
			<?php do_action( 'woocommerce_cart_totals_after_shipping' ); ?>
		<?php elseif ( WC()->cart->needs_shipping() && 'yes' === get_option( 'woocommerce_enable_shipping_calc' ) ) : ?>
			<tr class="shipping">
				<th><?php esc_html_e( 'Shipping', 'woocommerce' ); ?></th>
				<td data-title="<?php esc_attr_e( 'Shipping', 'woocommerce' ); ?>"><?php woocommerce_shipping_calculator(); ?></td>
			</tr>
		<?php endif; ?>

		<?php foreach ( WC()->cart->get_fees() as $fee ) : ?>
			<tr class="fee">
				<th><?php echo esc_html( $fee->name ); ?></th>
				<td data-title="<?php echo esc_attr( $fee->name ); ?>"><?php wc_cart_totals_fee_html( $fee ); ?></td>
			</tr>
		<?php endforeach; ?>

		<?php
		if ( wc_tax_enabled() && ! WC()->cart->display_prices_including_tax() ) {
			$taxable_address = WC()->customer->get_taxable_address();
			$estimated_text  = '';
			if ( WC()->customer->is_customer_outside_base() && ! WC()->customer->has_calculated_shipping() ) {
				$estimated_text = sprintf( ' <small>' . esc_html__( '(estimated for %s)', 'woocommerce' ) . '</small>', WC()->countries->estimated_for_prefix( $taxable_address[0] ) . WC()->countries->countries[ $taxable_address[0] ] );
			}
			if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) {
				foreach ( WC()->cart->get_tax_totals() as $code => $tax ) {
					?>
					<tr class="tax-rate tax-rate-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
						<th><?php echo esc_html( $tax->label ) . $estimated_text; ?></th>
						<td data-title="<?php echo esc_attr( $tax->label ); ?>"><?php echo wp_kses_post( $tax->formatted_amount ); ?></td>
					</tr>
					<?php
				}
			} else {
				?>
				<tr class="tax-total">
					<th><?php echo esc_html( WC()->countries->tax_or_vat() ) . $estimated_text; ?></th>
					<td data-title="<?php echo esc_attr( WC()->countries->tax_or_vat() ); ?>"><?php wc_cart_totals_taxes_total_html(); ?></td>
				</tr>
				<?php
			}
		}
		?>

		<?php do_action( 'woocommerce_cart_totals_before_order_total' ); ?>

		<tr class="order-total">
			<th><?php esc_html_e( 'Total', 'woocommerce' ); ?></th>
			<td data-title="<?php esc_attr_e( 'Total', 'woocommerce' ); ?>"><?php wc_cart_totals_order_total_html(); ?></td>
		</tr>

		<?php do_action( 'woocommerce_cart_totals_after_order_total' ); ?>

	</table>

	<div class="wc-proceed-to-checkout">
		<?php if ( wc_coupons_enabled() ) : ?>
		<div class="cart-totals-coupon">
			<input type="text" name="coupon_code" class="input-text" id="cart_totals_coupon_code" value="" placeholder="<?php esc_attr_e( 'Coupon code', 'woocommerce' ); ?>" />
			<button type="button" class="button" name="apply_coupon" onclick="applyCartCoupon()"><?php esc_html_e( 'Apply', 'woocommerce' ); ?></button>
		</div>
		<script>
		function applyCartCoupon() {
			var couponCode = document.getElementById('cart_totals_coupon_code').value;
			if (couponCode) {
				var couponForm = document.querySelector('.woocommerce-cart-form .coupon');
				if (couponForm) {
					var couponInput = couponForm.querySelector('#coupon_code');
					if (couponInput) {
						couponInput.value = couponCode;
						couponForm.querySelector('button[name="apply_coupon"]').click();
					}
				} else {
					window.location.href = '<?php echo esc_url( wc_get_cart_url() ); ?>?apply_coupon=' + encodeURIComponent(couponCode);
				}
			}
		}
		</script>
		<?php endif; ?>
		
		<?php do_action( 'woocommerce_proceed_to_checkout' ); ?>
	</div>

	<?php do_action( 'woocommerce_after_cart_totals' ); ?>

</div>