<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a post type indicator
 */
class Type extends Component
{
    protected static $merge_deep = false;

    public static $block = [
        "name" => "wpc/type",
        "title" => "Type",
        "description" => "Displays the post type label.",
        "category" => "wpc-atoms",
        "icon" => "admin-post",
        "keywords" => ["type", "post type", "label"],
    ];

    public static $atts = [
        "name" => ["type" => "string", "default" => ""], // The displayed name. Defaults to the singular name of the post type
        "type" => ["type" => "string", "default" => ""], // The post type. Defaults to the type of the current post
    ];

    protected static function runtime_defaults(): array
    {
        return ["type" => get_post_type()];
    }

    protected function prepare_attributes(array $atom): array
    {
        if (!$atom["name"] && $atom["type"]) {
            $object = get_post_type_object($atom["type"]);
            $atom["name"] = $object ? $object->labels->singular_name : "";
        }

        return $atom;
    }
}
