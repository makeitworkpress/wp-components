<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays one or more WordPress sidebars
 */
class Sidebar extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "widgets" => ["label" => "Widgets", "selector" => '.widget', "supports" => self::PART_BOX],
        "titles" => ["label" => "Widget Titles", "selector" => '.widget-title, .widgettitle, .widget h2', "supports" => self::PART_TEXT],
        "links" => ["label" => "Links", "selector" => 'a:not(.wp-element-button)', "supports" => ["color"]],
        "links-hover" => ["label" => "Links (hover)", "selector" => 'a:not(.wp-element-button):hover', "supports" => ["color"]],
    ];
    public static $block = [
        "name" => "wpc/sidebar",
        "title" => "Sidebar",
        "description" => "Displays a WordPress sidebar with widgets.",
        "category" => "wpc-atoms",
        "icon" => "columns",
        "keywords" => ["sidebar", "widgets", "aside"],
    ];

    public static $atts = [
        "sidebars" => ["type" => "array", "default" => [], "items" => ["type" => "string"]], // The sidebar ids
    ];

    protected function prepare_attributes(array $atom): array
    {
        $this->extract_microdata($atom);

        return $atom;
    }
}
