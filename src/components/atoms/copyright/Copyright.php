<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a copyright notice
 */
class Copyright extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "year" => ["label" => "Year", "selector" => '.atom-copyright-year', "supports" => self::PART_TEXT],
        "holder" => ["label" => "Name", "selector" => '.atom-copyright-holder', "supports" => self::PART_TEXT],
        "links" => ["label" => "Links", "selector" => 'a', "supports" => ["color"]],
    ];
    protected static $merge_deep = false;

    public static $block = [
        "name" => "wpc/copyright",
        "title" => "Copyright",
        "description" => "Displays a copyright notice.",
        "category" => "wpc-atoms",
        "icon" => "shield",
        "keywords" => ["copyright", "footer", "legal"],
    ];

    public static $atts = [
        "copyright" => ["type" => "string", "default" => "©"],
        "date" => ["type" => "string", "default" => ""], // Defaults to the current year
        "itemtype" => ["type" => "string", "default" => "http://schema.org/Organization"], // Deprecated: microdata is no longer used, see Schema
        "name" => ["type" => "string", "default" => ""],
    ];

    protected static function runtime_defaults(): array
    {
        return ["date" => date("Y")];
    }
}
