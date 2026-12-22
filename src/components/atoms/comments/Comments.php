<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Build;
use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a comments section
 */
class Comments extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "title" => ["label" => "Title", "selector" => '.atom-comments-title', "supports" => self::PART_TEXT],
        "comments" => ["label" => "Comments", "selector" => '.comment-body', "supports" => self::PART_BOX],
        "authors" => ["label" => "Authors", "selector" => '.comment-author', "supports" => self::PART_TEXT],
        "meta" => ["label" => "Date", "selector" => '.comment-metadata, .comment-metadata a', "supports" => self::PART_TEXT],
        "text" => ["label" => "Text", "selector" => '.comment-content', "supports" => self::PART_TEXT],
        "reply" => ["label" => "Reply Buttons", "selector" => '.reply a', "supports" => self::PART_BUTTON],
        "form-title" => ["label" => "Form Title", "selector" => '.comment-reply-title', "supports" => self::PART_TEXT],
        "form-labels" => ["label" => "Form Labels", "selector" => '.comment-form label', "supports" => self::PART_TEXT],
        "form-fields" => ["label" => "Form Fields", "selector" => '.comment-form input:not([type="submit"]):not([type="checkbox"]), .comment-form textarea', "supports" => self::PART_BUTTON],
        "submit" => ["label" => "Submit Button", "selector" => '.comment-form [type="submit"]', "supports" => self::PART_BUTTON],
        "submit-hover" => ["label" => "Submit Button (hover)", "selector" => '.comment-form [type="submit"]:hover', "supports" => self::PART_STATE],
    ];
    public static $block = [
        "name" => "wpc/comments",
        "title" => "Comments",
        "description" => "Displays a comments section for posts.",
        "category" => "wpc-atoms",
        "icon" => "admin-comments",
        "keywords" => ["comments", "discussion", "replies"],
    ];

    public static $atts = [
        "closed_text" => ["type" => "string", "default" => ""], // The text if comments are closed
        "form" => ["type" => ["boolean", "string"], "default" => true], // Shows the comment form. Also accepts a custom form string
        "pagination" => ["type" => "boolean", "default" => true],
        "seperate" => ["type" => "boolean", "default" => false], // If comments should be seperated by type
        "template" => ["type" => "string", "default" => ""], // Loads a custom comments template, relative to the theme folder
        "title" => ["type" => "string", "default" => ""],
    ];

    protected static function runtime_defaults(): array
    {
        return [
            "closed_text" => __("Comments are closed.", WP_COMPONENTS_LANGUAGE),
            "title" => sprintf(
                _n("One Response to %2\$s", "%1\$s Responses to %2\$s", get_comments_number(), WP_COMPONENTS_LANGUAGE),
                number_format_i18n(get_comments_number()),
                get_the_title(),
            ),
        ];
    }

    protected function prepare_attributes(array $atom): array
    {
        // Block properties are untrusted: only allow a php file inside the theme folder as custom template
        if (Build::is_sanitizing() && $atom["template"]) {
            $template = "/" . ltrim(wp_normalize_path((string) $atom["template"]), "/");
            $atom["template"] = !str_contains($template, "..") && str_ends_with($template, ".php") && validate_file($template) === 0 ? $template : "";
        }

        return $this->default_attributes($atom, ["id" => "comments"]);
    }
}
