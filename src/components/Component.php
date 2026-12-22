<?php
/**
 * Contains the class abstraction for our components (atoms and molecules)
 *
 * Each component lives in its own folder: src/components/{atoms|molecules}/{name}/
 * - {ClassName}.php  The component class extending this class. Defines the block settings and attribute schema.
 * - template.php     The template, which receives $atom or $molecule (the properties) and $attributes (the rendered html attributes).
 * - edit.tsx         Optional block editor interface. Compiled to public/blocks/wpc-{name}-edit.min.js.
 * - scripts.ts       Optional front-end script, bundled through src/assets/scripts/scripts.ts.
 * - styles.less      Optional styles, bundled through src/assets/styles/styles.less.
 */
namespace MakeitWorkPress\WP_Components\Components;

use MakeitWorkPress\WP_Components\Build;
use MakeitWorkPress\WP_Components\Parts;
use MakeitWorkPress\WP_Components\Props;
use ReflectionClass;

defined("ABSPATH") or die("Go eat veggies!");

abstract class Component
{
    /**
     * Contains the general settings for the block, such as name, title, description, category, icon and keywords.
     * If empty, the component is not registered as a block.
     * @access public
     */
    public static $block = [];

    /**
     * Whether the block displays data of the current post, and is only rendered within singular pages or loops of posts.
     * Only applies to blocks; components rendered with the PHP API always render.
     * @access public
     */
    public static $requires_post = false;

    /**
     * Whether the block supports inner blocks, such as the header, footer and section. The rendered inner blocks are available
     * in the template as the inner_blocks property, and are displayed where the atoms of the component are displayed.
     * @access public
     */
    public static $inner_blocks = false;

    /**
     * Groups of styles for parts of the component, see $parts
     */
    public const PART_TEXT = ["color", "typography", "spacing"];
    public const PART_BOX = ["background", "border", "spacing"];
    public const PART_BUTTON = ["color", "background", "typography", "border", "spacing"];
    public const PART_STATE = ["color", "background", "border"];

    /**
     * The parts of the component that can be styled in the block editor, such as the links of a menu or the title of posts.
     * Defined as key => ['label' => '', 'selector' => '', 'supports' => []]. The selector is relative to the main element of the
     * component, or applies to the main element itself if it starts with &, such as &:hover. The supports are the groups of
     * styles that can be set, being color, background, typography, border and spacing (see the PART_ constants and Parts).
     * The styles are stored in the styles attribute of the block.
     * @access public
     */
    public static $parts = [];

    /**
     * The block supports of WordPress, such as colors (with gradients), a background image, typography, spacing and borders.
     * These are the settings of the block editor and the global styles of the site editor. They are applied to the main element
     * of the component by Blocks, together with the generated class (wp-block-wpc-{name}) and additional css classes.
     * Components can change these, for example to disable a support that does not apply.
     * @access public
     */
    public static $supports = [
        "html" => false,
        "color" => [
            "background" => true,
            "gradients" => true,
            "link" => true,
            "text" => true,
        ],
        "background" => [
            "backgroundImage" => true,
            "backgroundSize" => true,
        ],
        "typography" => [
            "fontSize" => true,
            "lineHeight" => true,
            "__experimentalFontFamily" => true,
            "__experimentalFontStyle" => true,
            "__experimentalFontWeight" => true,
            "__experimentalLetterSpacing" => true,
            "__experimentalTextDecoration" => true,
            "__experimentalTextTransform" => true,
        ],
        "spacing" => [
            "margin" => true,
            "padding" => true,
        ],
        "__experimentalBorder" => [
            "color" => true,
            "radius" => true,
            "style" => true,
            "width" => true,
        ],
    ];

    /**
     * Contains the component-specific attributes, defined in child classes.
     * Uses the register_block_type attributes format: ['key' => ['type' => 'string', 'default' => '']].
     * Additional (internal) schema keys, stripped before block registration:
     * 'rich' => true (string allows safe html), 'url' => true (string is an url), 'delegate' => true (sanitized by a nested component).
     * @access public
     */
    public static $atts = [];

    /**
     * Contains the base attributes shared by every component. See Props::COMMON_PROPERTIES.
     * @access protected
     */
    protected static $base_atts = [
        "align" => ["type" => "string", "default" => ""],
        "animation" => ["type" => "string", "default" => ""],
        "appear" => ["type" => "string", "default" => ""],
        "background" => ["type" => "string", "default" => ""],
        "border" => ["type" => "string", "default" => ""],
        "boxshadow" => ["type" => ["string", "object"], "default" => ""],
        "color" => ["type" => "string", "default" => ""],
        "display" => ["type" => "string", "default" => ""],
        "float" => ["type" => "string", "default" => ""],
        "grid" => ["type" => ["string", "boolean", "array"], "default" => ""],
        "height" => ["type" => "string", "default" => ""],
        "hover" => ["type" => "string", "default" => ""],
        "overlay" => ["type" => ["string", "object"], "default" => ""],
        "parallax" => ["type" => ["boolean", "string"], "default" => ""], // Boolean first, as WordPress uses the first type that matches. Block previews send booleans as text.
        "position" => ["type" => "string", "default" => ""],
        "rounded" => ["type" => ["string", "boolean"], "default" => ""],
        "video" => ["type" => "string", "default" => "", "url" => true],
        "width" => ["type" => "string", "default" => ""],
        "attributes" => [
            "type" => "object",
            "default" => ["class" => ""],
            "properties" => [
                "class" => ["type" => "string"],
            ],
        ],
    ];

    /**
     * Whether properties are merged deeply with the defaults (Props::multi_parse_args) or shallowly (wp_parse_args).
     * Components that used wp_parse_args in version 1 keep doing so for backwards compatibility.
     * @access protected
     */
    protected static $merge_deep = true;

    /**
     * Contains the component name (the folder name), e.g. "archive-title"
     * @access protected
     */
    protected $component = "";

    /**
     * Contains the custom properties, used in the template
     * @access protected
     */
    protected $props = [];

    /**
     * Contains the path to the template
     * @access protected
     */
    protected $template = "";

    /**
     * Contains the type of component, either atom or molecule
     * @access protected
     */
    protected $type = "";

    /**
     * Set up our component
     *
     * @param string    $type   The type of component, either atom or molecule
     * @param array     $props  The custom properties for the component
     */
    final public function __construct(string $type, array $props = [])
    {
        $this->type = $type;
        $this->component = static::get_name();
        $this->template = (string) apply_filters(
            "components_" . $type . "_path",
            WP_COMPONENTS_PATH . "components/" . $type . "s/" . $this->component . "/template.php",
            $this->component,
        );
        $this->props = $this->parse_properties($props);
    }

    /**
     * Returns the name of the component, which equals the name of the folder of the component class
     *
     * @return string The component name, e.g. archive-title
     */
    public static function get_name(): string
    {
        return basename(dirname((string) (new ReflectionClass(static::class))->getFileName()));
    }

    /**
     * Returns the settings for registering the component as a block with register_block_type.
     *
     * @return array The block settings, including the attributes. Empty if the component is not a block.
     */
    public static function get_block_settings(): array
    {
        if (empty(static::$block)) {
            return [];
        }

        $settings = static::$block;
        $settings["attributes"] = Props::clean_schema(static::get_component_atts());
        $settings["supports"] = array_replace_recursive(static::$supports, $settings["supports"] ?? []);

        // The styles of the parts of the block, as part => style => value
        if (static::get_parts() && !isset($settings["attributes"]["styles"])) {
            $settings["attributes"]["styles"] = ["type" => "object", "default" => []];
        }

        return $settings;
    }

    /**
     * Returns the parts of the component that can be styled in the block editor, with translated labels
     *
     * @return array The parts, as key => ['label' => '', 'selector' => '', 'supports' => []]
     */
    public static function get_parts(): array
    {
        $parts = [];

        foreach (static::$parts as $key => $part) {
            if (!is_array($part) || empty($part["selector"])) {
                continue;
            }

            $parts[$key] = [
                "label" => __($part["label"] ?? $key, WP_COMPONENTS_LANGUAGE),
                "selector" => (string) $part["selector"],
                "supports" => array_values(array_intersect((array) ($part["supports"] ?? []), array_keys(Parts::SUPPORTS))),
            ];
        }

        return $parts;
    }

    /**
     * Returns the full set of attributes (base + child). Child attributes replace base attributes with the same key,
     * except for 'attributes' (the html attributes), whose definitions are merged.
     *
     * @return array The merged attributes in WordPress register_block_type format
     */
    public static function get_component_atts(): array
    {
        $atts = self::$base_atts;

        foreach (static::$atts as $key => $attribute) {
            $atts[$key] = $key === "attributes" && isset($atts[$key])
                ? Props::multi_parse_args($attribute, $atts[$key])
                : $attribute;
        }

        return $atts;
    }

    /**
     * Returns the default property values of the component: the static defaults from $atts, overwritten by the runtime defaults.
     *
     * @return array The default properties
     */
    public static function get_default_properties(): array
    {
        $defaults = [];

        foreach (static::$atts as $key => $attribute) {
            if (array_key_exists("default", $attribute)) {
                $defaults[$key] = $attribute["default"];
            }
        }

        foreach (static::runtime_defaults() as $key => $value) {
            $defaults[$key] = $value;
        }

        return $defaults;
    }

    /**
     * Defaults that can only be determined at render time, such as translated strings or values from the current post.
     * These are only applied when a property is not given, just as in version 1 of the components.
     *
     * @return array The runtime defaults, keyed by property
     */
    protected static function runtime_defaults(): array
    {
        return [];
    }

    /**
     * Allows components to convert legacy (nested) properties before they are parsed.
     * Top-level camelCase keys are already converted to snake_case.
     *
     * @param array $props The properties
     *
     * @return array The converted properties
     */
    protected static function convert_legacy_properties(array $props): array
    {
        return $props;
    }

    /**
     * Parses input props against the attribute definitions and defaults, and adds the generated classes and attributes.
     *
     * Order of execution (kept equal to version 1 where possible):
     * 1. Legacy camelCase keys are converted
     * 2. In a block (untrusted) render context, properties are sanitized according to the schema
     * 3. Common properties are converted to classes/styles (Props::set_default_properties)
     * 4. The components_{type}_properties filter is applied
     * 5. Properties are merged with the defaults
     * 6. The component specific preparation is executed (prepare_attributes)
     *
     * @param array $props The properties as given
     *
     * @return array The parsed properties
     */
    private function parse_properties(array $props): array
    {
        $props = Props::convert_camels($props);
        $props = static::convert_legacy_properties($props);

        if (Build::is_sanitizing()) {
            $props = Props::sanitize_properties($props, static::get_component_atts());
        }

        $props = Props::set_default_properties($this->component, $props, $this->type);
        $props = apply_filters("components_" . $this->type . "_properties", $props, $this->component);

        $defaults = static::get_default_properties();
        $props = static::$merge_deep ? Props::multi_parse_args($props, $defaults) : wp_parse_args($props, $defaults);

        return $this->prepare_attributes($props);
    }

    /**
     * Prepares the component specific properties and the attributes for the main html tag of the component
     *
     * @param array $props The properties of the component
     *
     * @return array The prepared properties
     */
    protected function prepare_attributes(array $props): array
    {
        return $props;
    }

    /**
     * Removes the schema.org microdata attributes (itemprop, itemscope and itemtype) from the main element.
     * Components describe their data as JSON-LD instead, see Schema. The removed attributes are returned, so components can
     * still use what a developer passed as microdata, such as the itemtype of a logo or the itemprop dateModified of a date.
     *
     * @param array $props The properties of the component, passed by reference
     *
     * @return array The removed attributes, as name => value
     */
    protected function extract_microdata(array &$props): array
    {
        $microdata = [];

        foreach (["itemprop", "itemscope", "itemtype"] as $name) {
            if (isset($props["attributes"][$name])) {
                $microdata[$name] = $props["attributes"][$name];
                unset($props["attributes"][$name]);
            }
        }

        return $microdata;
    }

    /**
     * Adds default html attributes to the main element, without overwriting attributes given by the developer.
     * If $enabled is false, the attributes are removed instead, such as schema microdata when schema is disabled.
     * This mirrors the behaviour of version 1, where these attributes were part of the defaults.
     *
     * @param array $props      The properties of the component
     * @param array $attributes The default attributes, as name => value
     * @param bool  $enabled    Whether the attributes should be added or removed
     *
     * @return array The properties with the updated attributes
     */
    protected function default_attributes(array $props, array $attributes, bool $enabled = true): array
    {
        foreach ($attributes as $name => $value) {
            if (!$enabled) {
                unset($props["attributes"][$name]);
            } elseif (!isset($props["attributes"][$name]) || $props["attributes"][$name] === "") {
                $props["attributes"][$name] = $value;
            }
        }

        return $props;
    }

    /**
     * Returns the parsed properties
     *
     * @return array The properties
     */
    public function get_properties(): array
    {
        return $this->props;
    }

    /**
     * Renders a component
     *
     * @param boolean   $render     If false, the output is returned instead of echoed
     *
     * @return string|void          The output, if render is false
     */
    public function render(bool $render = true)
    {
        if (!file_exists($this->template)) {
            Build::error(
                sprintf(
                    __("The given template for the molecule or atom called %s does not exist.", WP_COMPONENTS_LANGUAGE),
                    $this->component,
                ),
            );
            return $render ? null : "";
        }

        if (!$render) {
            ob_start();
        }

        $this->include_template();

        if (!$render) {
            return (string) ob_get_clean();
        }
    }

    /**
     * Includes the template in an isolated scope. The template receives:
     * - $atom or $molecule: the parsed properties (with $atom['attributes'] still being an array)
     * - $attributes: the rendered (escaped) html attributes for the main element
     */
    private function include_template(): void
    {
        ${$this->type} = $this->props;
        $attributes = Props::attributes(isset($this->props["attributes"]) && is_array($this->props["attributes"]) ? $this->props["attributes"] : []);

        require $this->template;
    }
}
