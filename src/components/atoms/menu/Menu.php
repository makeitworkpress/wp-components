<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a WordPress navigation menu
 */
class Menu extends Component
{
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

    protected function prepare_attributes(array $atom): array
    {
        $atom = $this->default_attributes($atom, [
            "itemtype" => "http://schema.org/SiteNavigationElement",
            "itemscope" => "itemscope",
        ]);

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
}
