<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a site logo
 */
class Logo extends Component
{
    public static $block = [
        "name" => "wpc/logo",
        "title" => "Logo",
        "description" => "Displays the site logo or title.",
        "category" => "wpc-atoms",
        "icon" => "format-image",
        "keywords" => ["logo", "brand", "site"],
    ];

    /**
     * Logo variations accept an attachment id or an array with src, width and height
     */
    private const IMAGE_SCHEMA = [
        "type" => ["integer", "object"],
        "default" => ["src" => "", "height" => "", "width" => ""],
        "properties" => [
            "src" => ["type" => "string", "url" => true],
            "height" => ["type" => ["integer", "string"]],
            "width" => ["type" => ["integer", "string"]],
        ],
    ];

    public static $atts = [
        "alt" => ["type" => "string", "default" => ""],
        "default" => ["type" => ["integer", "object"], "default" => 0], // The default logo. Defaults to the custom logo of the theme
        "default_transparent" => self::IMAGE_SCHEMA, // The logo for transparent headers
        "mobile" => self::IMAGE_SCHEMA, // The logo for mobile display
        "mobile_transparent" => self::IMAGE_SCHEMA,
        "mode" => ["type" => "string", "default" => "logo", "enum" => ["logo", "title"]], // Displays the site logo or the site title
        "schema" => ["type" => "boolean", "default" => true],
        "size" => ["type" => "string", "default" => "medium"],
        "tablet" => self::IMAGE_SCHEMA, // The logo for tablet display
        "tablet_transparent" => self::IMAGE_SCHEMA,
        "title" => ["type" => "string", "default" => ""],
        "url" => ["type" => "string", "default" => "", "url" => true],
    ];

    protected static function runtime_defaults(): array
    {
        return [
            "alt" => __("Logo", WP_COMPONENTS_LANGUAGE),
            "default" => get_theme_mod("custom_logo"),
            "title" => esc_attr(get_bloginfo("name")),
            "url" => esc_url(get_bloginfo("url")),
        ];
    }

    protected function prepare_attributes(array $atom): array
    {
        $atom = $this->default_attributes($atom, ["href" => esc_url(home_url("/"))]);

        return $this->default_attributes($atom, [
            "itemscope" => "itemscope",
            "itemtype" => "http://schema.org/Organization",
        ], (bool) $atom["schema"]);
    }
}
