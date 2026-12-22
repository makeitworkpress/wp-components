<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;
use MakeitWorkPress\WP_Components\Schema;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays the date for a post
 */
class Date extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "icon" => ["label" => "Icon", "selector" => 'i', "supports" => self::PART_TEXT],
    ];
    public static $block = [
        "name" => "wpc/date",
        "title" => "Date",
        "description" => "Displays the date for a post.",
        "category" => "wpc-atoms",
        "icon" => "calendar",
        "keywords" => ["date", "time", "published"],
    ];

    public static $requires_post = true;

    public static $atts = [
        "date" => ["type" => "string", "default" => ""], // Defaults to the date of the current post
        "icon" => ["type" => "string", "default" => ""],
        "schema" => ["type" => "boolean", "default" => true], // Adds the date to the structured data (JSON-LD) of the post
    ];

    protected static function runtime_defaults(): array
    {
        return ["date" => get_the_date()];
    }

    protected function prepare_attributes(array $atom): array
    {
        $atom = $this->default_attributes($atom, ["datetime" => get_the_date("c")]);
        $microdata = $this->extract_microdata($atom);

        // A date with the (former microdata) itemprop dateModified describes the modified date
        if ($atom["schema"] && Schema::is_post_context()) {
            $property = isset($microdata["itemprop"]) && $microdata["itemprop"] === "dateModified" ? "dateModified" : "datePublished";
            Schema::post(null, [$property => (string) $atom["attributes"]["datetime"]]);
        }

        return $atom;
    }
}
