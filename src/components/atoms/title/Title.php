<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a title component
 */
class Title extends Component
{
    public static $block = [
        "name" => "wpc/title",
        "title" => "Title",
        "description" => "A title/heading component with optional link.",
        "category" => "wpc-atoms",
        "icon" => "heading",
        "keywords" => ["title", "heading", "h1", "h2"],
    ];

    public static $atts = [
        "link" => ["type" => "string", "default" => "", "url" => true], // Custom link or 'post' to link to the post directly
        "schema" => ["type" => "boolean", "default" => true], // If microdata is rendered or not
        "tag" => ["type" => "string", "default" => "h1", "enum" => ["h1", "h2", "h3", "h4", "h5", "h6"]],
        "title" => ["type" => "string", "default" => "", "rich" => true], // Defaults to the title of the current post
    ];

    protected static function runtime_defaults(): array
    {
        return ["title" => get_the_title()];
    }

    protected function prepare_attributes(array $atom): array
    {
        $atom["link"] = $atom["link"] == "post" ? esc_url(get_permalink()) : esc_url($atom["link"]);

        return $this->default_attributes($atom, ["itemprop" => "name"], (bool) $atom["schema"]);
    }
}
