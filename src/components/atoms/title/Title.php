<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;
use MakeitWorkPress\WP_Components\Schema;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a title component
 */
class Title extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "link" => ["label" => "Link", "selector" => 'a', "supports" => ["color"]],
        "link-hover" => ["label" => "Link (hover)", "selector" => 'a:hover', "supports" => ["color"]],
    ];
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
        "schema" => ["type" => "boolean", "default" => true], // Adds the title as headline to the structured data (JSON-LD) of the post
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
        $this->extract_microdata($atom);

        // Only the title of the post itself is its headline, not a custom title
        $title = Schema::text($atom["title"]);

        if ($atom["schema"] && $title && Schema::is_post_context() && $title === Schema::text(get_the_title())) {
            Schema::post(null, ["headline" => $title]);
        }

        return $atom;
    }
}
