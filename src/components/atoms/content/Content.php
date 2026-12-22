<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays post content or excerpt
 */
class Content extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "links" => ["label" => "Links", "selector" => 'a:not(.wp-element-button)', "supports" => ["color"]],
        "links-hover" => ["label" => "Links (hover)", "selector" => 'a:not(.wp-element-button):hover', "supports" => ["color"]],
        "headings" => ["label" => "Headings", "selector" => 'h1, h2, h3, h4, h5, h6', "supports" => self::PART_TEXT],
    ];
    public static $block = [
        "name" => "wpc/content",
        "title" => "Content",
        "description" => "Displays post content or excerpt.",
        "category" => "wpc-atoms",
        "icon" => "text",
        "keywords" => ["content", "text", "excerpt", "post"],
    ];

    /**
     * The ids of the posts whose content is currently being rendered. Prevents endless recursion when
     * the content block is placed inside the content it renders.
     *
     * @var array<int, bool>
     */
    public static $rendering = [];

    public static $atts = [
        "content" => ["type" => "string", "default" => "", "rich" => true], // Allows developers to set their own string of content
        "schema" => ["type" => "boolean", "default" => true], // Deprecated: the content is not part of the structured data (JSON-LD)
        "type" => ["type" => "string", "default" => "content", "enum" => ["content", "excerpt"]],
    ];

    protected function prepare_attributes(array $atom): array
    {
        $this->extract_microdata($atom);

        return $atom;
    }
}
