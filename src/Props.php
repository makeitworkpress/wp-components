<?php
/**
 * Utilities for preparing component properties: legacy key conversion, default classes,
 * multidimensional argument parsing, schema based sanitization and HTML attribute rendering.
 *
 * The public static methods are part of the public API (also exposed through Build for backwards compatibility).
 */
namespace MakeitWorkPress\WP_Components;

defined("ABSPATH") or die("Go eat veggies!");

class Props
{
    /**
     * Properties that generate a class (or inline style) on the main element of every component.
     * Keep in sync with Component::$base_atts and BaseAttributesPanel.tsx.
     */
    public const COMMON_PROPERTIES = [
        "align",
        "animation",
        "appear",
        "background",
        "border",
        "boxshadow",
        "color",
        "display",
        "float",
        "grid",
        "height",
        "hover",
        "overlay",
        "parallax",
        "position",
        "rounded",
        "video",
        "width",
    ];

    /**
     * Keys that are always replaced (never deep merged) by multi_parse_args, because they contain lists of nested components.
     */
    public const OVERWRITE_KEYS = [
        "atoms",
        "content_atoms",
        "footer_atoms",
        "header_atoms",
        "image",
        "socket_atoms",
        "top_atoms",
    ];

    /**
     * Keys inside an attribute schema that are only used internally and are stripped before registering blocks.
     */
    public const INTERNAL_SCHEMA_KEYS = ["rich", "delegate", "url"];

    /**
     * HTML attributes that may be set through block (post content) properties. Event handlers and other attributes are removed.
     * aria-* and data-* attributes are always allowed. Filterable through components_block_allowed_attributes.
     * Schema.org microdata attributes (itemprop, itemscope, itemtype, itemid, itemref) are allowed.
     */
    public const BLOCK_ALLOWED_ATTRIBUTES = [
        "class",
        "data",
        "dir",
        "download",
        "href",
        "id",
        "itemid",
        "itemprop",
        "itemref",
        "itemscope",
        "itemtype",
        "lang",
        "rel",
        "role",
        "style",
        "tabindex",
        "target",
        "title",
    ];

    /**
     * Converts legacy camelCase property keys to snake_case (e.g. iconAfter => icon_after).
     *
     * @param array $properties The properties for a component
     * @param array $converts   Optional explicit map of old => new keys. If omitted, all lowerCamelCase keys are converted.
     *
     * @return array The properties with snake_case keys
     */
    public static function convert_camels($properties, $converts = [])
    {
        if (!is_array($properties)) {
            return $properties;
        }

        // Explicit conversions, the legacy (v1) behaviour of Build::convert_camels
        if ($converts) {
            foreach ($converts as $old => $new) {
                if (isset($properties[$old]) && $properties[$old]) {
                    $properties[$new] = $properties[$old];
                    unset($properties[$old]);
                }
            }
            return $properties;
        }

        foreach (array_keys($properties) as $key) {
            if (!is_string($key) || !preg_match("/^[a-z]+[a-zA-Z0-9]*[A-Z]/", $key)) {
                continue;
            }

            $snake_key = strtolower(preg_replace("/(?<=[a-z0-9])[A-Z]/", '_$0', $key));

            // An explicitly set snake_case key wins over its legacy camelCase variant
            if (!array_key_exists($snake_key, $properties)) {
                $properties[$snake_key] = $properties[$key];
            }
            unset($properties[$key]);
        }

        return $properties;
    }

    /**
     * Makes a value available under both keys if only one of them is set. Used for renamed networks, such as twitter and x.
     *
     * @param array  $values The values
     * @param string $old    The old key
     * @param string $new    The new key
     *
     * @return array The values, available under both keys
     */
    public static function alias_keys(array $values, string $old, string $new): array
    {
        if (isset($values[$old]) && !isset($values[$new])) {
            $values[$new] = $values[$old];
        } elseif (isset($values[$new]) && !isset($values[$old])) {
            $values[$old] = $values[$new];
        }

        return $values;
    }

    /**
     * Adds the default classes and styles for the common properties to the attributes of a component.
     *
     * @param   string  $component  The molecule or atom name
     * @param   array   $properties The custom properties defined by the developer
     * @param   string  $type       Whether we load an atom or an molecule
     *
     * @return  array   $properties The properties including the generated attributes
     */
    public static function set_default_properties(string $component, array $properties, string $type = "atom"): array
    {
        if (!isset($properties["attributes"]) || !is_array($properties["attributes"])) {
            $properties["attributes"] = [];
        }

        // Define our most basic property - the class
        $properties["attributes"]["class"] = !empty($properties["attributes"]["class"])
            ? $type . " " . $properties["attributes"]["class"]
            : $type;
        $properties["attributes"]["class"] .= " " . $type . "-" . $component;

        foreach (self::COMMON_PROPERTIES as $class) {
            if (!isset($properties[$class]) || !$properties[$class]) {
                continue;
            }

            $value = $properties[$class];

            // Advanced animations using animate.css (should be enabled in the configurations during instance boot as well)
            if ($class == "animation" && is_string($value) && !in_array($value, ["fadein", "fadeindown", "slideinleft", "slideinright"])) {
                $properties["attributes"]["class"] .= " animate__animated animate__" . $value;
                continue;
            }

            // Backgrounds
            if ($class == "background" && is_string($value) && preg_match("/hsl|http|https|rgb|linear-gradient|#/", $value)) {
                if (preg_match("/http|https/", $value)) {
                    $properties["attributes"]["class"] .= " components-image-background";
                    $properties["attributes"]["style"]["background-image"] = "url(" . $value . ")";
                } else {
                    $properties["attributes"]["style"]["background"] = $value;
                }
                continue;
            }

            // Borders
            if ($class == "border" && is_string($value) && preg_match("/hsl|linear-gradient|rgb|#/", $value)) {
                if (strpos($value, "linear-gradient") === 0) {
                    $properties["attributes"]["style"]["border"] = "2px solid transparent";
                    $properties["attributes"]["style"]["border-image"] = $value;
                    $properties["attributes"]["style"]["border-image-slice"] = 1;
                } else {
                    $properties["attributes"]["style"]["border"] = "2px solid " . $value;
                }
                continue;
            }

            // Box Shadow
            if ($class == "boxshadow") {
                if (is_array($value)) {
                    // Custom shadows using CSS attr()
                    $properties["attributes"]["class"] .= " components-custom-boxshadow";
                    foreach (["x", "y", "blur", "spread", "color", "type"] as $key) {
                        if (isset($value[$key])) {
                            $properties["attributes"]["data"][$key] = $value[$key];
                        }
                    }
                } elseif (is_string($value)) {
                    // Predefined shadows
                    $properties["attributes"]["class"] .= " components-" . $value . "-boxshadow";
                }
                continue;
            }

            // Color
            if ($class == "color" && is_string($value) && preg_match("/hsl|rgb|#/", $value)) {
                $properties["attributes"]["style"]["color"] = $value;
                continue;
            }

            // Grid arrays are handled by the components themselves
            if ($class == "grid" && is_array($value)) {
                continue;
            }

            // Height and Width
            if (($class == "height" || $class == "width") && is_string($value) && preg_match("/ch|em|ex|in|mm|pc|pt|px|rem|vh|vw|%/", $value)) {
                $properties["attributes"]["style"]["min-" . $class] = $value;
                continue;
            }

            // Advanced hover settings using hover.css (should be enabled in the configurations during instance boot as well)
            if ($class == "hover") {
                $properties["attributes"]["class"] .= " hvr-" . $value;
                continue;
            }

            // Overlay
            if ($class == "overlay") {
                if (is_array($value)) {
                    // Custom overlays using CSS attr()
                    $properties["attributes"]["class"] .= " components-overlay components-custom-overlay";
                    foreach (["color", "opacity"] as $key) {
                        if (isset($value[$key])) {
                            $properties["attributes"]["data"][$key] = $value[$key];
                        }
                    }
                } elseif (is_string($value)) {
                    // Predefined overlays
                    $properties["attributes"]["class"] .= " components-overlay components-" . $value . "-overlay";
                }
                continue;
            }

            if ($class == "video") {
                $properties["attributes"]["class"] .= " components-video-background";
                continue;
            }

            // Set our definite class for other properties
            if (is_bool($value)) {
                $properties["attributes"]["class"] .= " components-" . $class;
            } elseif (is_scalar($value)) {
                $properties["attributes"]["class"] .= " components-" . $value . "-" . $class;
            }
        }

        // Components that appear on scroll need ScrollReveal, which is only loaded when needed
        if (!empty($properties["appear"]) && apply_filters("components_scrollreveal_script", true) && function_exists("wp_script_is")) {
            if (wp_script_is("scrollreveal-js", "registered") && !wp_script_is("scrollreveal-js")) {
                wp_enqueue_script("scrollreveal-js");
            }
        }

        return $properties;
    }

    /**
     * Turns an array of HTML attributes into an escaped string for use in the components.
     *
     * - 'data' accepts an array and is rendered as data-* attributes. Arrays/objects are JSON encoded, scalars are rendered as is (false as an empty string).
     * - 'style' accepts an array of css property => value.
     * - Empty values (except 0 and '0') are skipped.
     *
     * @param   array   $attributes The array with attributes
     *
     * @return  string  $output     The attributes as a string, prefixed with a space
     */
    public static function attributes(array $attributes = []): string
    {
        $output = "";

        foreach ($attributes as $key => $attribute) {
            // Skip empty attributes
            if (self::is_empty_attribute($attribute)) {
                continue;
            }

            if ($key === "data" && is_array($attribute)) {
                foreach ($attribute as $data => $value) {
                    // Empty data values are rendered, as scripts may depend on their existence. Only null is skipped.
                    if ($value === null) {
                        continue;
                    }
                    $value = is_array($value) || is_object($value) ? wp_json_encode($value) : self::scalar_to_string($value);
                    $output .= " data-" . self::attribute_name((string) $data) . '="' . esc_attr($value) . '"';
                }
            } elseif ($key === "style" && is_array($attribute)) {
                $style = "";
                foreach ($attribute as $property => $value) {
                    if (self::is_empty_attribute($value) || !is_scalar($value)) {
                        continue;
                    }
                    $style .= self::attribute_name((string) $property) . ":" . self::scalar_to_string($value) . ";";
                }

                // Only if we style properties we add our inline styling
                if ($style) {
                    $output .= ' style="' . esc_attr($style) . '"';
                }
            } elseif (is_scalar($attribute)) {
                $name = self::attribute_name((string) $key);
                if (!$name) {
                    continue;
                }
                $output .= " " . $name . '="' . esc_attr(self::scalar_to_string($attribute)) . '"';
            }
        }

        return $output;
    }

    /**
     * This function exists for backwards compatibility for multiParseArgs, may they be used externally
     *
     * @param array $args       The arguments to parse
     * @param array $default    The default arguments
     *
     * @return array $array     The merged array
     */
    public static function multiParseArgs(array $args, array $default): array
    {
        return self::multi_parse_args($args, $default);
    }

    /**
     * Allows us to parse arguments in a multidimensional array.
     * Lists of nested components (see OVERWRITE_KEYS) are always replaced by the arguments instead of merged.
     *
     * @param array $args       The arguments to parse
     * @param array $default    The default arguments
     *
     * @return array $array     The merged array
     */
    public static function multi_parse_args(array $args, array $default): array
    {
        $array = [];

        foreach ([$default, $args] as $elements) {
            foreach ($elements as $key => $element) {
                if (is_integer($key)) {
                    $array[] = $element;
                } elseif (in_array($key, self::OVERWRITE_KEYS, true)) {
                    $array[$key] = $element;
                } elseif (isset($array[$key]) && is_array($array[$key]) && !empty($array[$key]) && is_array($element)) {
                    $array[$key] = self::multi_parse_args($element, $array[$key]);
                } else {
                    $array[$key] = $element;
                }
            }
        }

        return $array;
    }

    /**
     * Sanitizes properties based on the type defined in the block attribute schema.
     * Properties that are not defined in the schema are left untouched.
     *
     * Supported types (matching WordPress register_block_type, including arrays of types):
     * - string:  sanitize_text_field, wp_kses_post if the schema has 'rich' => true, or esc_url_raw if 'url' => true ('post' is kept)
     * - integer: intval
     * - number:  floatval
     * - boolean: cast to bool
     * - array:   recursive sanitization of the items if 'items' is defined
     * - object:  recursive sanitization of the values. If 'delegate' => true, the value is left for a nested component to sanitize.
     * - enum:    values that are not one of the options of the enum are replaced by the default
     *
     * @param array $properties     The properties to sanitize
     * @param array $atts           The block attribute definitions with type info
     *
     * @return array $properties    The sanitized properties
     */
    public static function sanitize_properties(array $properties, array $atts): array
    {
        foreach ($properties as $key => $value) {
            if (!isset($atts[$key]) || !isset($atts[$key]["type"])) {
                continue;
            }

            $properties[$key] = self::sanitize_value($value, $atts[$key]);

            if ($key === "attributes" && is_array($properties[$key])) {
                $properties[$key] = self::sanitize_html_attributes($properties[$key]);
            }
        }

        return $properties;
    }

    /**
     * Filters a comma separated list of post types from the request, keeping only existing public post types
     *
     * @param string $types The requested post types, such as post,page
     *
     * @return string The valid post types, comma separated
     */
    public static function public_post_types(string $types): string
    {
        $public = get_post_types(["public" => true]);
        $types = array_filter(array_map("sanitize_key", explode(",", $types)), function ($type) use ($public) {
            return in_array($type, $public, true);
        });

        return implode(",", array_unique($types));
    }

    /**
     * Sanitizes HTML attributes that come from untrusted input (block properties).
     * Only allowed attributes are kept, URLs are sanitized and inline styles are filtered by safecss_filter_attr.
     *
     * @param array $attributes The HTML attributes, as used in the attributes property
     *
     * @return array The sanitized attributes
     */
    public static function sanitize_html_attributes(array $attributes): array
    {
        $allowed = (array) apply_filters("components_block_allowed_attributes", self::BLOCK_ALLOWED_ATTRIBUTES);
        $sanitized = [];

        foreach ($attributes as $key => $value) {
            $key = strtolower((string) $key);
            $is_prefixed = str_starts_with($key, "aria-") || str_starts_with($key, "data-");

            if ((!in_array($key, $allowed, true) && !$is_prefixed) || self::attribute_name($key) !== $key) {
                continue;
            }

            if ($key === "data") {
                if (!is_array($value)) {
                    continue;
                }
                $data = [];
                foreach ($value as $name => $item) {
                    if (self::attribute_name((string) $name) !== (string) $name) {
                        continue;
                    }
                    $data[$name] = is_array($item) ? self::sanitize_value($item, ["type" => "object"]) : (is_string($item) ? sanitize_text_field($item) : $item);
                }
                $sanitized[$key] = $data;
            } elseif ($key === "style") {
                if (is_array($value)) {
                    $styles = [];
                    foreach ($value as $property => $item) {
                        if (is_scalar($item) && safecss_filter_attr($property . ":" . $item) !== "") {
                            $styles[$property] = $item;
                        }
                    }
                    $sanitized[$key] = $styles;
                } elseif (is_string($value)) {
                    $sanitized[$key] = safecss_filter_attr($value);
                }
            } elseif ($key === "href") {
                if (is_string($value)) {
                    $sanitized[$key] = in_array($value, ["", "post", "#"], true) || str_starts_with($value, "#") ? sanitize_text_field($value) : esc_url_raw($value);
                }
            } elseif (is_scalar($value) || $value === null) {
                $sanitized[$key] = is_string($value) ? sanitize_text_field($value) : $value;
            }
        }

        return $sanitized;
    }

    /**
     * Removes internal keys from an attribute schema, so it can be registered as block attributes.
     *
     * @param array $atts The attribute definitions
     *
     * @return array The cleaned attribute definitions
     */
    public static function clean_schema(array $atts): array
    {
        foreach ($atts as $key => $value) {
            if (in_array($key, self::INTERNAL_SCHEMA_KEYS, true) && !is_array($value)) {
                unset($atts[$key]);
            } elseif (is_array($value)) {
                $atts[$key] = self::clean_schema($value);
            }
        }

        return $atts;
    }

    /**
     * Sanitizes a single value based on its block attribute schema
     *
     * @param mixed  $value     The value to sanitize
     * @param array  $att       The full attribute definition (may contain 'rich', 'delegate', 'properties', 'items')
     *
     * @return mixed            The sanitized value
     */
    private static function sanitize_value($value, array $att = [])
    {
        // Delegated values are sanitized by the nested component when it renders. Components that are not available as block can't render in blocks.
        if (!empty($att["delegate"])) {
            return is_array($value) ? $value : [];
        }

        $value = self::sanitize_type($value, $att);

        // Values with a fixed set of options (such as html tags) must be one of these options
        if (isset($att["enum"]) && is_array($att["enum"]) && !in_array($value, $att["enum"], true)) {
            return isset($att["default"]) && in_array($att["default"], $att["enum"], true) ? $att["default"] : reset($att["enum"]);
        }

        return $value;
    }

    /**
     * Sanitizes a single value based on the type in its block attribute schema
     *
     * @param mixed  $value     The value to sanitize
     * @param array  $att       The full attribute definition
     *
     * @return mixed            The sanitized value
     */
    private static function sanitize_type($value, array $att = [])
    {
        $type = $att["type"] ?? "";

        // Multiple allowed types: use the type that matches the given value
        if (is_array($type)) {
            $type = self::match_type($value, $type);
        }

        switch ($type) {
            case "string":
                if (!is_scalar($value)) {
                    return "";
                }
                if (!empty($att["url"])) {
                    return in_array($value, ["", "post"], true) ? $value : esc_url_raw((string) $value);
                }
                return !empty($att["rich"]) ? wp_kses_post((string) $value) : sanitize_text_field((string) $value);

            case "integer":
                return is_scalar($value) ? intval($value) : 0;

            case "number":
                return is_scalar($value) ? floatval($value) : 0;

            case "boolean":
                return (bool) $value;

            case "array":
                if (!is_array($value)) {
                    return [];
                }
                if (isset($att["items"]["type"])) {
                    foreach ($value as $i => $item) {
                        $value[$i] = self::sanitize_value($item, $att["items"]);
                    }
                } else {
                    $value = self::sanitize_value($value, ["type" => "object"]);
                }
                return $value;

            case "object":
                if (!is_array($value)) {
                    return [];
                }
                foreach ($value as $k => $v) {
                    // HTML attributes, also when nested (such as post_properties), are restricted to an allowlist
                    if ($k === "attributes" && is_array($v)) {
                        $value[$k] = self::sanitize_html_attributes(
                            isset($att["properties"][$k]["type"]) ? self::sanitize_value($v, $att["properties"][$k]) : $v,
                        );
                    } elseif (isset($att["properties"][$k]["type"])) {
                        $value[$k] = self::sanitize_value($v, $att["properties"][$k]);
                    } elseif (is_string($v)) {
                        $value[$k] = sanitize_text_field($v);
                    } elseif (is_array($v)) {
                        $value[$k] = self::sanitize_value($v, ["type" => "object"]);
                    }
                }
                return $value;

            case "null":
                return null;

            default:
                return is_string($value) ? sanitize_text_field($value) : $value;
        }
    }

    /**
     * Returns the json schema type from a list of types that matches the given value
     *
     * @param mixed $value The value
     * @param array $types The allowed types
     *
     * @return string The matching type, or the first type if none matches
     */
    private static function match_type($value, array $types): string
    {
        $checks = [
            "array" => is_array($value) && ($value === [] || array_keys($value) === range(0, count($value) - 1)),
            "object" => is_array($value),
            "boolean" => is_bool($value),
            "integer" => is_int($value),
            "number" => is_int($value) || is_float($value),
            "string" => is_string($value),
            "null" => $value === null,
        ];

        foreach ($types as $type) {
            if (!empty($checks[$type])) {
                return $type;
            }
        }

        return (string) reset($types);
    }

    /**
     * Whether an attribute value should be skipped. Keeps 0 and "0".
     *
     * @param mixed $value The value
     */
    private static function is_empty_attribute($value): bool
    {
        return $value === null || $value === false || $value === "" || $value === [];
    }

    /**
     * Converts a scalar to a string (true becomes "1", as in previous versions)
     *
     * @param mixed $value The value
     */
    private static function scalar_to_string($value): string
    {
        return (string) $value;
    }

    /**
     * Restricts html attribute names to safe characters (letters, numbers, dashes, underscores, colons and dots).
     *
     * @param string $name The attribute name
     */
    private static function attribute_name(string $name): string
    {
        return preg_replace("/[^a-zA-Z0-9_\-:.]/", "", $name);
    }
}
