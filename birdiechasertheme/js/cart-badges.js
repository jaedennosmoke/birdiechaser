/**
 * BirdieChaser Cart Quantity Badges
 * 
 * Adds quantity badges to cart thumbnails on mobile
 * Loaded conditionally on cart page only
 * 
 * @package BirdieChaser
 * @since 2.0.0
 */

(function($) {
    'use strict';
    
    /**
     * Add quantity badges to cart item thumbnails
     * Shows the quantity overlaid on the product image (mobile only)
     */
    function addQtyBadges() {
        // Remove existing badges first
        $('.bc-qty-badge').remove();
        
        // Loop through each cart row
        $('table.cart tbody tr').each(function() {
            var $row = $(this);
            var $thumbnail = $row.find('.product-thumbnail');
            var $qtyInput = $row.find('.product-quantity input.qty');
            
            if ($thumbnail.length && $qtyInput.length) {
                var qty = $qtyInput.val();
                $thumbnail.css('position', 'relative');
                $thumbnail.append('<span class="bc-qty-badge">' + qty + '</span>');
            }
        });
    }
    
    // Initialize when DOM is ready
    $(document).ready(function() {
        // Run on page load
        addQtyBadges();
        
        // Update when quantity changes
        $(document).on('change', 'input.qty', function() {
            addQtyBadges();
        });
        
        // Update after cart updates via AJAX
        $(document.body).on('updated_cart_totals', function() {
            addQtyBadges();
        });
    });
    
})(jQuery);