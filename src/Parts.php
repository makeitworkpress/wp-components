<?php
/**
 * Styles for the parts of blocks, such as the links of a menu, the title of the posts in a list or the active tab of the tabs.
 *
 * The parts of a component are defined by Component::$parts, as key => ['label', 'selector', 'supports']. The selector is relative
 * to the main element of the component, and a selector starting with & applies to the main element itself, such as &:hover.
 * The supports of a part are the groups of styles that can be set:
 * - color: the text color
 * - background: a background color or gradient
 * - typography: font family, size, weight and style, line height, letter spacing, letter case, decoration and alignment
 * - border: border color and radius
 * - spacing: padding and margin
 *
 * A part can map a style to a css custom property with 'variables', such as for scripts that read their colors from custom
 * properties. These properties are set on the main element. With 'properties', a style is set as another css property, such as
 * the color of a range slider as accent-color.
 *
 * Plugins can use the same system for their own blocks: normalize their parts with Parts::normalize(), output the css of
 * Parts::get() with Parts::output() and add the class to the block. In the editor, add the parts to window.wpcParts[blockName]
 * and render window.wpcEditor.PartStyles (script handle wpc-part-styles) within the block.
 *
 * The styles are stored in the styles attribute of a block as part => [style => value], set in the block editor with the
 * Part Styles panel. They are output as css rules for a class that is unique for these styles, which are printed in the head
 * (block themes) or the footer. Previews in the block editor get the css inline.
 */
namespace MakeitWorkPress\WP_Components;

defined("ABSPATH") or die("Go eat veggies!");

class Parts
{
    /**
     * The styles, as style => css property
     */
    public const PROPERTIES = [
        "color" => "color",
        "background" => "background",
        "fontFamily" => "font-family",
        "fontSize" => "font-size",
        "fontStyle" => "font-style",
        "fontWeight" => "font-weight",
        "lineHeight" => "line-height",
        "letterSpacing" => "letter-spacing",
        "textTransform" => "text-transform",
        "textDecoration" => "text-decoration",
        "textAlign" => "text-align",
        "borderColor" => "border-color",
        "borderRadius" => "border-radius",
        "padding" => "padding",
        "margin" => "margin",
    ];

    /**
     * The styles of each group of supports
     */
    public const SUPPORTS = [
        "color" => ["color"],
        "background" => ["background"],
        "typography" => ["fontFamily", "fontSize", "fontStyle", "fontWeight", "lineHeight", "letterSpacing", "textTransform", "textDecoration", "textAlign"],
        "border" => ["borderColor", "borderRadius"],
        "spacing" => ["padding", "margin"],
    ];

    /**
     * The css of the blocks on the page that has not been printed yet
     *
     * @var string[]
     */
    private static $styles = [];

    /**
     * Whether printing the styles is hooked
     *
     * @var bool
     */
    private static $hooked = false;

    /**
     * Registers the script of the Part Styles panel for blocks of plugins and themes, and the styles of the panel
     */
    public static function init(): void
    {
        add_action("init", [__CLASS__, "register_editor_script"]);
        add_action("enqueue_block_editor_assets", [__CLASS__, "enqueue_editor_styles"]);
    }

    /**
     * Registers the script that exposes the Part Styles panel as window.wpcEditor.PartStyles
     */
    public static function register_editor_script(): void
    {
        wp_register_script(
            "wpc-part-styles",
            WP_COMPONENTS_ASSETS . "wpc-part-styles.min.js",
            ["wp-block-editor", "wp-components", "wp-data", "wp-element", "wp-i18n"],
            WP_COMPONENTS_VERSION,
            true,
        );
    }

    /**
     * Adds the styles for the interface of the Part Styles panel in the block editor
     */
    public static function enqueue_editor_styles(): void
    {
        wp_register_style("wpc-editor-ui", false, [], WP_COMPONENTS_VERSION);
        wp_enqueue_style("wpc-editor-ui");
        wp_add_inline_style(
            "wpc-editor-ui",
            ".wpc-part-item{grid-column:1/-1}.wpc-part-item .components-dropdown{display:block;width:100%}" .
                ".wpc-part-toggle.components-button{width:100%;gap:8px;justify-content:flex-start;box-shadow:inset 0 0 0 1px #ddd}" .
                ".wpc-part-swatch{flex-shrink:0;width:20px;height:20px;border-radius:50%;box-shadow:inset 0 0 0 1px rgba(0,0,0,.2)}" .
                ".wpc-part-label{flex:1;text-align:left}" .
                ".wpc-part-count{min-width:18px;padding:0 5px;border-radius:9px;background:#1e1e1e;color:#fff;font-size:11px;line-height:18px;text-align:center}" .
                ".wpc-part-controls{display:grid;gap:16px;width:260px}",
        );
    }

    /**
     * Normalizes the definitions of parts: removes parts without a selector or variables, unknown supports, and variables and
     * properties with invalid names
     *
     * @param array $parts The parts, as key => ['label', 'selector', 'supports', 'variables', 'properties']
     *
     * @return array The normalized parts
     */
    public static function normalize(array $parts): array
    {
        $normalized = [];

        foreach ($parts as $key => $part) {
            if (!is_array($part)) {
                continue;
            }

            $item = [
                "label" => (string) ($part["label"] ?? $key),
                "selector" => (string) ($part["selector"] ?? ""),
                "supports" => array_values(array_intersect((array) ($part["supports"] ?? []), array_keys(self::SUPPORTS))),
            ];

            foreach (["variables" => '/^--[a-z0-9-]+$/', "properties" => '/^[a-z-]+$/'] as $type => $pattern) {
                $map = array_filter((array) ($part[$type] ?? []), function ($name, $style) use ($pattern) {
                    return isset(self::PROPERTIES[$style]) && is_string($name) && preg_match($pattern, $name);
                }, ARRAY_FILTER_USE_BOTH);

                if ($map) {
                    $item[$type] = $map;
                }
            }

            if ($item["selector"] !== "" || !empty($item["variables"])) {
                $normalized[$key] = $item;
            }
        }

        return $normalized;
    }

    /**
     * Returns the class and css for the styles of the parts of a block
     *
     * @param array $parts  The parts of the component, see Component::get_parts()
     * @param mixed $styles The styles of the block, as part => [style => value]
     *
     * @return array The class (empty if there are no styles) and the css
     */
    public static function get(array $parts, $styles): array
    {
        $result = ["class" => "", "css" => ""];

        if (!$parts || !is_array($styles) || !$styles) {
            return $result;
        }

        $rules = [];

        foreach (self::normalize($parts) as $key => $part) {
            if (empty($styles[$key]) || !is_array($styles[$key])) {
                continue;
            }

            $allowed = [];

            foreach ((array) ($part["supports"] ?? []) as $support) {
                $allowed = array_merge($allowed, self::SUPPORTS[$support] ?? []);
            }

            $declarations = [];
            $variables = [];

            foreach ($styles[$key] as $style => $value) {
                if (!in_array($style, $allowed, true) || !isset(self::PROPERTIES[$style])) {
                    continue;
                }

                $value = self::sanitize(self::PROPERTIES[$style], $value);

                if ($value === "") {
                    continue;
                }

                // Styles that are mapped to a custom property, which is set on the main element, or to another css property
                if (isset($part["variables"][$style])) {
                    // Custom properties are read by scripts as colors, which can't be gradients
                    if (stripos($value, "gradient(") === false) {
                        $variables[$part["variables"][$style]] = $value;
                    }
                } else {
                    $declarations[$part["properties"][$style] ?? self::PROPERTIES[$style]] = $value;
                }
            }

            if ($declarations && $part["selector"] !== "") {
                $rules[] = ["selector" => $part["selector"], "declarations" => $declarations];
            }

            if ($variables) {
                $rules[] = ["selector" => "&", "declarations" => $variables];
            }
        }

        if (!$rules) {
            return $result;
        }

        // The class is unique for the styles, and is doubled in selectors so the styles of parts take precedence over the default styles
        $class = "wpc-parts-" . substr(md5((string) wp_json_encode($styles)), 0, 10);
        $scope = "." . $class . "." . $class;
        $css = "";

        foreach ($rules as $rule) {
            $selectors = array_filter(array_map("trim", explode(",", $rule["selector"])));
            $selectors = array_map(function ($selector) use ($scope) {
                return strpos($selector, "&") === 0 ? $scope . substr($selector, 1) : $scope . " " . $selector;
            }, $selectors);

            $declarations = "";

            foreach ($rule["declarations"] as $property => $value) {
                $declarations .= $property . ":" . $value . ";";
            }

            $css .= implode(",", $selectors) . "{" . $declarations . "}";
        }

        $result["class"] = $class;
        $result["css"] = $css;

        return $result;
    }

    /**
     * Adds the css of a block to the styles of the page, or returns it as style element for previews in the block editor
     *
     * @param string $css The css, as returned by get()
     *
     * @return string The style element for previews in the block editor, or an empty string
     */
    public static function output(string $css): string
    {
        if (!$css) {
            return "";
        }

        // Block previews are rendered through the REST API, without the styles of the page
        if (Build::is_rest_request() || wp_doing_ajax()) {
            return "<style>" . wp_strip_all_tags($css) . "</style>";
        }

        // Each set of styles is added once, as blocks with the same styles share their class
        if (!in_array($css, self::$styles, true)) {
            self::$styles[] = $css;
        }

        if (!self::$hooked) {
            self::$hooked = true;

            // Block themes render blocks before the head, other themes in the body, after which the styles are printed in the footer
            add_action("wp_enqueue_scripts", [__CLASS__, "print_styles"], 20);
            add_action("wp_footer", [__CLASS__, "print_styles"], 20);
        }

        return "";
    }

    /**
     * Prints the styles of the blocks: enqueued in the head, or printed directly in the footer
     */
    public static function print_styles(): void
    {
        if (!self::$styles) {
            return;
        }

        $handle = "wpc-part-styles-" . (did_action("wp_head") ? "footer" : "head");

        wp_register_style($handle, false, [], null);
        wp_add_inline_style($handle, wp_strip_all_tags(implode("", self::$styles)));

        if (did_action("wp_head")) {
            wp_print_styles($handle);
        } else {
            wp_enqueue_style($handle);
        }

        self::$styles = [];
    }

    /**
     * Sanitizes the value of a style, which comes from the block editor, such as a color, gradient, font size or preset variable
     *
     * @param string $property The css property
     * @param mixed  $value    The value
     *
     * @return string The value, or an empty string if it is not valid
     */
    public static function sanitize(string $property, $value): string
    {
        if (!is_scalar($value)) {
            return "";
        }

        $value = trim((string) $value);

        if ($value === "" || strlen($value) > 300 || preg_match('/[;{}<>\\\\]|url\s*\(|expression\s*\(|@import|\/\*/i', $value)) {
            return "";
        }

        // Colors and gradients have a strict format, as safecss_filter_attr() does not accept all color functions, such as rgb()
        if (in_array($property, ["color", "background", "border-color"], true)) {
            $color = '#[0-9a-f]{3,8}|[a-z]+|var\(--[a-z0-9-]+\)|(?:rgba?|hsla?)\([0-9a-z.,%\s\/+-]+\)';
            $gradient = '(?:repeating-)?(?:linear|radial|conic)-gradient\([0-9a-z#.,%()\s\/+-]+\)';
            $pattern = $property === "background" ? "/^(?:" . $color . "|" . $gradient . ")$/i" : "/^(?:" . $color . ")$/i";

            return preg_match($pattern, $value) ? $value : "";
        }

        return safecss_filter_attr($property . ":" . $value) === "" ? "" : $value;
    }
}
