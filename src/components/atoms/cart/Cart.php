<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a WooCommerce shopping cart
 */
class Cart extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "icon" => ["label" => "Icon", "selector" => '.atom-cart-icon', "supports" => self::PART_TEXT],
        "count" => ["label" => "Count", "selector" => '.atom-cart-count', "supports" => self::PART_BUTTON],
        "content" => ["label" => "Cart Content", "selector" => '.atom-cart-content', "supports" => self::PART_BOX],
    ];
    protected static $merge_deep = false;

    public static $block = [
        "name" => "wpc/cart",
        "title" => "Cart",
        "description" => "Displays a WooCommerce shopping cart.",
        "category" => "wpc-atoms",
        "icon" => "cart",
        "keywords" => ["cart", "woocommerce", "shop"],
    ];

    public static $atts = [
        "cart" => ["type" => "boolean", "default" => true], // Whether to show the cart content or not
        "collapse" => ["type" => "boolean", "default" => true], // If we collapse, the cart is hidden by default
        "icon" => ["type" => "boolean", "default" => true], // Shows a cart icon. Needed if we have collapsed our cart
    ];

    protected function prepare_attributes(array $atom): array
    {
        if ($atom["collapse"]) {
            $atom["attributes"]["class"] .= " atom-cart-collapsed";
        }

        return $atom;
    }
}
