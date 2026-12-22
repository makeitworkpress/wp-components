<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;
use MakeitWorkPress\WP_Components\Build;
use MakeitWorkPress\WP_Components\Schema;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a site logo
 */
class Logo extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "title" => ["label" => "Title", "selector" => '.atom-logo-title', "supports" => self::PART_TEXT],
        "image" => ["label" => "Image", "selector" => 'img', "supports" => self::PART_BOX],
    ];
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
        "schema" => ["type" => "boolean", "default" => true], // Describes the organization (or person) of the site with its logo in the structured data (JSON-LD)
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
        $microdata = $this->extract_microdata($atom);

        // Without a logo, such as the default of the block attribute, the custom logo of the site is used
        if (empty($atom["default"]) || (is_array($atom["default"]) && empty($atom["default"]["src"]))) {
            $custom_logo = get_theme_mod("custom_logo");
            $atom["default"] = is_numeric($custom_logo) && $custom_logo ? (int) $custom_logo : $atom["default"];
        }

        // A logo block of a site without a logo shows the site title, so it still links to the homepage
        if (Build::is_sanitizing() && $atom["mode"] === "logo" && !self::get_image_url($atom["default"])) {
            $atom["mode"] = "title";
        }

        if ($atom["schema"]) {
            // A person can be passed as (former microdata) itemtype, otherwise the site represents an organization
            $type = isset($microdata["itemtype"]) && preg_match("#schema\.org/Person$#", (string) $microdata["itemtype"]) ? "Person" : "Organization";
            $type = apply_filters("components_schema_publisher_type", $type) === "Person" ? "Person" : "Organization";

            Schema::add([
                "@id" => Schema::publisher_id(),
                "@type" => $type,
                "name" => Schema::text($atom["title"]),
                "url" => (string) $atom["url"],
                $type === "Person" ? "image" : "logo" => self::get_image_url($atom["default"]),
            ]);
        }

        return $atom;
    }

    /**
     * Returns the url of a logo, which is an attachment id or an array with a src
     *
     * @param mixed $logo The logo
     *
     * @return string The url, or an empty string if there is no logo
     */
    private static function get_image_url($logo): string
    {
        if (is_numeric($logo) && $logo) {
            return (string) wp_get_attachment_image_url((int) $logo, "full");
        }

        return is_array($logo) && !empty($logo["src"]) ? (string) $logo["src"] : "";
    }
}
