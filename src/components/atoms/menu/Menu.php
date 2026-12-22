<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Build;
use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a WordPress navigation menu
 */
class Menu extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "items" => ["label" => "Menu Items", "selector" => '.menu > li > a', "supports" => self::PART_BUTTON],
        "items-hover" => ["label" => "Menu Items (hover)", "selector" => '.menu > li > a:hover', "supports" => self::PART_STATE],
        "items-active" => ["label" => "Current Menu Item", "selector" => '.menu > .current-menu-item > a, .menu > .current-menu-ancestor > a', "supports" => self::PART_STATE],
        "submenus" => ["label" => "Submenus", "selector" => '.sub-menu', "supports" => self::PART_BOX],
        "submenu-items" => ["label" => "Submenu Items", "selector" => '.sub-menu a', "supports" => self::PART_BUTTON],
        "submenu-items-hover" => ["label" => "Submenu Items (hover)", "selector" => '.sub-menu a:hover', "supports" => self::PART_STATE],
        "hamburger" => ["label" => "Hamburger Lines", "selector" => '.atom-menu-hamburger span', "supports" => ["background"]],
    ];
    public static $block = [
        "name" => "wpc/menu",
        "title" => "Menu",
        "description" => "Displays a WordPress navigation menu.",
        "category" => "wpc-atoms",
        "icon" => "menu",
        "keywords" => ["menu", "navigation", "nav"],
    ];

    public static $atts = [
        "args" => ["type" => "object", "default" => []], // The wp_nav_menu arguments
        "collapse" => ["type" => "boolean", "default" => false], // Collapses to the mobile menu by default, expandable by clicking
        "dropdown" => ["type" => "boolean", "default" => true], // Set to false to remove dropdowns
        "hamburger" => ["type" => ["string", "boolean"], "default" => "mobile"], // Accepts mobile (767px), tablet (1080px), always or false (never)
        "indicator" => ["type" => "boolean", "default" => true], // Shows an indicator if a menu item has a submenu
        "menu" => ["type" => "string", "default" => "", "rich" => true], // A rendered menu, overriding the args
        "view" => ["type" => "string", "default" => "default", "enum" => ["default", "dark", "fixed", "left", "right"]],
    ];

    /**
     * The wp_nav_menu arguments that blocks may use. Arguments such as walker, fallback_cb and items_wrap
     * accept class names, callbacks or formats and are only available through PHP.
     */
    public const BLOCK_ARGS = [
        "after",
        "before",
        "container",
        "container_aria_label",
        "container_class",
        "container_id",
        "depth",
        "item_spacing",
        "link_after",
        "link_before",
        "menu",
        "menu_class",
        "menu_id",
        "theme_location",
    ];

    protected function prepare_attributes(array $atom): array
    {
        if (Build::is_sanitizing()) {
            $atom["args"] = self::sanitize_block_args(is_array($atom["args"]) ? $atom["args"] : []);
        }

        // Navigation is not described as structured data, as search engines don't use it
        $this->extract_microdata($atom);

        if ($atom["collapse"]) {
            $atom["attributes"]["class"] .= " atom-menu-collapse";
        }

        if (!$atom["dropdown"]) {
            $atom["attributes"]["class"] .= " atom-menu-plain";
        }

        if ($atom["hamburger"] && !in_array($atom["view"], ["fixed", "left", "right"])) {
            $atom["attributes"]["class"] .= " atom-menu-" . $atom["hamburger"] . "-hamburger";
        }

        if ($atom["indicator"]) {
            $atom["attributes"]["class"] .= " atom-menu-indicator";
        }

        if ($atom["view"]) {
            $atom["attributes"]["class"] .= " atom-menu-" . $atom["view"];
        }

        return $atom;
    }

    /**
     * Restricts the wp_nav_menu arguments of a block to safe, scalar arguments
     *
     * @param array $args The wp_nav_menu arguments
     *
     * @return array The allowed arguments
     */
    public static function sanitize_block_args(array $args): array
    {
        $args = array_filter(array_intersect_key($args, array_flip(self::BLOCK_ARGS)), "is_scalar");

        if (isset($args["container"]) && !in_array($args["container"], ["div", "nav", ""], true)) {
            $args["container"] = $args["container"] ? "div" : false;
        }

        if (isset($args["depth"])) {
            $args["depth"] = max(0, (int) $args["depth"]);
        }

        if (isset($args["item_spacing"]) && !in_array($args["item_spacing"], ["preserve", "discard"], true)) {
            unset($args["item_spacing"]);
        }

        if (isset($args["theme_location"])) {
            $args["theme_location"] = sanitize_key($args["theme_location"]);
        }

        foreach (["after", "before", "link_after", "link_before"] as $key) {
            if (isset($args[$key])) {
                $args[$key] = wp_kses_post((string) $args[$key]);
            }
        }

        return $args;
    }
}
