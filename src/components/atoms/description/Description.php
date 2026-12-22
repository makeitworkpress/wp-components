<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;
use MakeitWorkPress\WP_Components\Schema;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a description/subtitle
 */
class Description extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "links" => ["label" => "Links", "selector" => 'a', "supports" => ["color"]],
    ];
    public static $block = [
        "name" => "wpc/description",
        "title" => "Description",
        "description" => "Displays a description or subtitle, or the description of the current archive.",
        "category" => "wpc-atoms",
        "icon" => "editor-paragraph",
        "keywords" => ["description", "subtitle", "text"],
    ];

    public static $atts = [
        "archive" => ["type" => "boolean", "default" => true], // Uses the description of the current archive if no description is set
        "description" => ["type" => "string", "default" => "", "rich" => true], // Defaults to the description of the current archive, such as a category or author
        "schema" => ["type" => "boolean", "default" => true], // Adds the description to the structured data (JSON-LD) of the post on singular pages
        "tag" => ["type" => "string", "default" => "p", "enum" => ["p", "span", "div"]],
    ];

    protected function prepare_attributes(array $atom): array
    {
        $this->extract_microdata($atom);

        // On singular pages, a description describes the post, such as a subtitle. Archive descriptions are not part of a post.
        if ($atom["schema"] && $atom["description"] && is_singular() && Schema::is_post_context()) {
            Schema::post(null, ["description" => Schema::text($atom["description"])]);
        }

        return $atom;
    }
}
