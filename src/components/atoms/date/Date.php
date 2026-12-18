<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays the date for a post
 */
class Date extends Component
{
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
        "schema" => ["type" => "boolean", "default" => true], // If microdata is rendered or not
    ];

    protected static function runtime_defaults(): array
    {
        return ["date" => get_the_date()];
    }

    protected function prepare_attributes(array $atom): array
    {
        $atom = $this->default_attributes($atom, ["datetime" => get_the_date("c")]);

        return $this->default_attributes($atom, ["itemprop" => "datePublished"], (bool) $atom["schema"]);
    }
}
