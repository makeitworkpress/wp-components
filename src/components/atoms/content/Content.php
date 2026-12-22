<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays post content or excerpt
 */
class Content extends Component
{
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
