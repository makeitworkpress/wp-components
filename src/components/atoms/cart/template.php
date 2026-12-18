<?php
/**
 * Cart component template
 */
if (!class_exists('WooCommerce') || !function_exists('WC')) {
    return;
}

// The cart is not loaded in all requests, such as REST API requests for block editor previews
$cart = WC()->cart;
?>

<div <?php echo $attributes; ?>>
    <?php if ($atom["icon"]) {
        $count = $cart ? $cart->get_cart_contents_count() : 0;
    ?>
        <a class="atom-cart-icon" href="<?php echo esc_url(wc_get_cart_url()); ?>">
            <i class="fas fa-shopping-cart"></i>
            <?php if ($count > 0) { ?>
                <span class="atom-cart-count"><?php echo intval($count); ?></span>
            <?php } ?>
        </a>
    <?php }

    if ($atom["cart"] && $cart) {
        ob_start();
        woocommerce_mini_cart();
        $miniCart = ob_get_clean();
    ?>
        <div class="atom-cart-content">
            <div class="widget_shopping_cart_content"><?php echo $miniCart; ?></div>
        </div>
    <?php } ?>
</div>
