<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Represents a button
 */
class Button extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "hover" => ["label" => "Button (hover)", "selector" => '&:hover', "supports" => self::PART_STATE],
        "label" => ["label" => "Label", "selector" => '.atom-button-label', "supports" => self::PART_TEXT],
        "icon" => ["label" => "Icon", "selector" => 'i', "supports" => self::PART_TEXT],
    ];
    public static $block = [
        "name" => "wpc/button",
        "title" => "Button",
        "description" => "A button component with optional icons and link.",
        "category" => "wpc-atoms",
        "icon" => "button",
        "keywords" => ["button", "link", "cta"],
    ];

    public static $atts = [
        "attributes" => [
            "type" => "object",
            "default" => [
                "href" => "post", // Use 'post' to link to the current post
                "target" => "_self",
            ],
            "properties" => [
                "href" => ["type" => "string", "url" => true],
                "target" => ["type" => "string"],
            ],
        ],
        "icon_after" => ["type" => "string", "default" => ""], // Icon after the label
        "icon_before" => ["type" => "string", "default" => ""], // Icon before the label
        "icon_visible" => ["type" => "string", "default" => "standard", "enum" => ["standard", "hover"]], // When the icon becomes visible
        "label" => ["type" => "string", "default" => ""], // The button label
        "size" => ["type" => "string", "default" => "", "enum" => ["", "none", "small", "medium", "large"]], // If none, displays a button without background, border and padding.
    ];

    protected function prepare_attributes(array $atom): array
    {
        // Icon visibility, but only if an icon is defined
        if ($atom["icon_visible"] && ($atom["icon_after"] || $atom["icon_before"])) {
            $atom["attributes"]["class"] .= " atom-button-" . $atom["icon_visible"];
        }

        // Default background
        if (!isset($atom["background"])) {
            $atom["attributes"]["class"] .= " components-light-background";
        }

        // Adjusted class for the size
        if ($atom["size"]) {
            $atom["attributes"]["class"] .= " atom-button-" . $atom["size"];
        }

        // If we are still using the link attribute
        if (isset($atom["link"])) {
            $atom["attributes"]["href"] = $atom["link"];
        }

        // Custom link to a post
        if (isset($atom["attributes"]["href"]) && $atom["attributes"]["href"] == "post") {
            $atom["attributes"]["href"] = esc_url(get_permalink());
        }

        return $atom;
    }
}
