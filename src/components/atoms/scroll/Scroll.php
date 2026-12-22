<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a scroll button
 */
class Scroll extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "icon" => ["label" => "Icon", "selector" => 'i', "supports" => self::PART_TEXT],
    ];
    protected static $merge_deep = false;

    public static $block = [
        "name" => "wpc/scroll",
        "title" => "Scroll",
        "description" => "Displays a scroll-down or scroll-to-top button.",
        "category" => "wpc-atoms",
        "icon" => "arrow-down",
        "keywords" => ["scroll", "top", "down", "arrow"],
    ];

    public static $atts = [
        "icon" => ["type" => "string", "default" => ""],
        "top" => ["type" => "boolean", "default" => false], // Makes it a scroll to top atom
    ];

    protected function prepare_attributes(array $atom): array
    {
        if ($atom["top"]) {
            $atom["attributes"]["class"] .= " atom-scroll-top";

            if (!$atom["icon"]) {
                $atom["icon"] = "fas fa-angle-up";
            }
        }

        if ($atom["icon"]) {
            $atom["attributes"]["class"] .= " atom-scroll-hasicon";
        }

        return $atom;
    }
}
