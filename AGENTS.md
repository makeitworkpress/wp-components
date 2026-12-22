# AGENTS.md

Guidance for developers and AI agents working on WP Components. Read README.md first for the public usage.

## What this library is
A WordPress library (not a plugin) that is bundled inside themes and plugins. Every component (atom or molecule) is rendered by one PHP template and can be used both:
* through PHP: `Build::atom()`, `Build::molecule()`, `wpc_atom()`, `wpc_molecule()`
* as a dynamic Gutenberg block `wpc/{name}`, which uses `render_callback` and the same PHP template.

Because the library is copied into many themes, **backwards compatibility with the released 1.x API (`master` branch) is the most important constraint**. See "Backwards compatibility contract" below.

## Layout

```
src/
  Boot.php        Configuration, constants, assets, starts Ajax and Blocks
  Build.php       Public render API (atom, molecule, render_block), component loading, BC helpers
  Blocks.php      Registers block categories and a block per component
  Ajax.php        Ajax actions (public_rate, public_search)
  Props.php       Property helpers: camelCase conversion, attributes, defaults, sanitization
  Schema.php      Collects the structured data of components and prints it as one JSON-LD graph in wp_footer
  includes/functions.php   Global helper functions (wpc_atom, wpc_molecule, wpc_attributes, wpc_multi_parse)
  assets/         Shared TypeScript (scripts/, editor/ for block UI) and LESS, version.php (generated)
  components/
    Component.php                     Abstract base class
    atoms/{name}/{Class}.php          Schema and preparation logic
    atoms/{name}/template.php         Template; receives $atom and $attributes
    atoms/{name}/edit.tsx             Block editor UI (blocks are only registered for classes with $block)
    atoms/{name}/scripts.ts           Front-end module (optional)
    atoms/{name}/styles.less          Styles (optional)
    molecules/{name}/...              Same, template receives $molecule
public/           Compiled output (committed): wpc-scripts.min.js, wpc-styles.min.css, blocks/, vendor/
build.mjs         esbuild + less build
```

### Naming rules
* Component names are lowercase kebab-case (`archive-title`), validated with `^[a-z0-9]+(-[a-z0-9]+)*$` before anything is loaded.
* The class is the PascalCase name (`ArchiveTitle`) in `MakeitWorkPress\WP_Components\Components\Atoms` or `...\Molecules`.
* Names that are reserved words in PHP get the type as suffix: `list` → `ListAtom`, `string` → `StringAtom` (`Build::RESERVED_NAMES`).
* Component classes are not autoloadable by PSR-4 (folder names are kebab-case); `Build::load_component()` requires them.

## Rendering pipeline
`Build::atom|molecule()` → `Build::render()` → `new {Class}($type, $props)` → `Component::parse_properties()`:

1. `Props::convert_camels()` – legacy camelCase → snake_case (snake_case wins when both are given).
2. `static::convert_legacy_properties()` – component specific legacy conversion (e.g. nested props in posts).
3. Sanitization, **only when rendering a block** (`Build::is_sanitizing()`).
4. `Props::set_default_properties()` – common property classes (align, background, grid, ...).
5. Filter `components_{type}_properties` (`$props, $name`).
6. Merge with defaults from `$atts` + `runtime_defaults()`; deep merge, or shallow (`wp_parse_args`) when `$merge_deep = false`.
7. `prepare_attributes()` – component specific logic.
8. `render()` includes the template with `${type}` (array of props, `attributes` still an array) and `$attributes` (rendered string).

### Component class conventions
* `public static $block` – block metadata. Leave it out for PHP-only components (`callback`, `string`).
* `public static $requires_post = true` – for blocks that display data of the current post (`author`, `date`). These blocks only render with a post context: singular pages, `Build::in_loop()` (which includes the post template of the query loop block, tracked in `Blocks`) or editor previews. The `postId` block context is not reliable for this, because WordPress also sets it from the global post outside loops.
* `public static $atts` – JSON-schema-like property definition, used for defaults, block attributes and sanitization. Each key needs a `type` and a `default`. Multiple types are allowed (`["string", "boolean"]`).
* Internal schema keys, stripped before `register_block_type()` by `Props::clean_schema()`:
  * `"url" => true` – sanitized with `esc_url_raw` (keeps `''` and the special value `'post'`).
  * `"rich" => true` – sanitized with `wp_kses_post` instead of `sanitize_text_field`.
  * `"delegate" => true` – nested component properties, sanitized by the nested component.
* `protected static function runtime_defaults(): array` – defaults that need WordPress at runtime (translations, `get_the_ID()`, `$wp_query`). They only apply when the key is missing, as in 1.x.
* `protected static $merge_deep = false` – for components that used `wp_parse_args` in 1.x. Changing this changes how nested arrays merge, so don't.
* `default_attributes($props, $attributes, $enabled)` – set HTML attributes only if not given, and remove them when disabled.
* `public static $supports` – the block supports (colors with gradients, background image, typography, spacing, border). `Blocks` passes the classes and styles of `WP_Block_Supports::apply_block_supports()` to `Build::render_block()`, which adds them to the `attributes` of the component. Link colors (elements) and background images are added by the render filters of WordPress to the first html element, which is the main element of the component.
* `public static $parts` – the parts that can be styled in the block editor, as key => `['label', 'selector', 'supports']`. Selectors are relative to the main element; a selector starting with `&` applies to the main element itself (`&:hover`). Supports are groups of `Parts::SUPPORTS` (`PART_TEXT`, `PART_BOX`, `PART_BUTTON`, `PART_STATE`). `get_block_settings()` adds the `styles` attribute, `Blocks` localizes the parts as `window.wpcParts[blockName]`, `BlockWrapper` renders the Part Styles panel (`PartStyles.tsx`) and `Build::render_block()` adds the class and css of `Parts::get()` (inline `<style>` in REST previews). Labels are translated by `get_parts()`. Parts may have `variables` (style => custom property on the main element) and `properties` (style => other css property), validated by `Parts::normalize()`. `Parts::init()` (from `Boot`) registers the `wpc-part-styles` script (`src/assets/scripts/editor/part-styles.ts`, exposing `window.wpcEditor.PartStyles`) and the `wpc-editor-ui` styles, which the Waterfall Reviews and Events plugins use for their blocks: keep `Parts::get()`, `Parts::output()`, `Parts::normalize()`, the script handle and the global backwards compatible. Keep selectors in sync with the template; add parts for hover or active states after the base part, so they take precedence.
* `public static $inner_blocks = true` – for blocks with inner blocks (header, footer, section). The rendered inner blocks are passed by `Blocks` as the `inner_blocks` property (never from attributes) and echoed where the atoms are displayed. The `edit.tsx` exports `save` (`saveInnerBlocks`) and uses `InnerBlocksArea`.

### Structured data
* Components describe structured data as JSON-LD through `Schema`, never with microdata. `extract_microdata($props)` removes `itemprop`, `itemscope` and `itemtype` from the attributes and returns them, so values that developers passed (such as `itemprop` `dateModified` on a date, or `itemtype` Person on a logo) can still be used.
* Data of a post is added with `Schema::post($post, $properties)`, only when `Schema::is_post_context($post)` (the main post on singular pages, or the post within a loop) and the `schema` property is enabled. The posts molecule describes its posts as an `ItemList` and disables `schema` for the atoms within the posts.
* Other nodes use a stable `@id`, such as `Schema::publisher_id()` or `Schema::current_url() . "#breadcrumb"`, so they are merged instead of duplicated.
* Use `WP_COMPONENTS_LANGUAGE` as text domain.

### Templates
* Loops of posts rendered by components call `Build::set_loop(true)` before and `Build::set_loop(false)` after the loop, and restore the global `$post` afterwards. `Build::in_loop()` is true within these loops and the main WordPress loop.
* Start with `defined("ABSPATH") or die(...)` and `if (!$atom[...]) return;` checks.
* `echo $attributes` is already escaped. Escape everything else on output (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`). Props from PHP are not sanitized.
* Keep the 1.x markup and class names (`atom-{name}`, `molecule-{name}`, `components-*`). Themes style against them.

## Backwards compatibility contract
Don't rename, remove or change the meaning of the following without a major version and a note in README "Upgrading":

* PHP API: `Build::atom()`, `Build::molecule()` (echo by default, return a string with `$render = false`), `Build::attributes()`, `Build::multi_parse_args()`, `Build::multiParseArgs()`, `Build::set_default_properties()`, `Build::convert_camels()`.
* Functions: `wpc_atom()`, `wpc_molecule()`, `wpc_attributes()` (returns a string), `wpc_multi_parse()`.
* `Boot` configuration keys (`animate`, `css`, `fontawesome`, `hover`, `js`, `language`, `maps`, `scrollreveal`, `tinyslider`; new: `blocks`).
* Constants: `WP_COMPONENTS_ASSETS`, `WP_COMPONENTS_PATH`, `WP_COMPONENTS_LANGUAGE` (new: `WP_COMPONENTS_VERSION`). They are only defined when not defined yet, so themes can override them.
* Handles: `wpc-js`, `wpc-css`, `tinyslider-js`, `tinyslider-css`, `scrollreveal-js`, `google-maps-js`, `wpc-font-awesome`, `wpc-animate-css`, `wpc-hover-css` (new: `maplibre-css`). Localized object `wpc` with `ajaxUrl`, `restUrl`, `debug`, `nonce` (new: `vendor` with the urls of libraries loaded on demand).
* tiny-slider, ScrollReveal and MapLibre are only loaded where they are used. Keep it that way: register in `Boot`, enqueue from the template or `Props`, and keep `'always'` working for `tinyslider` and `scrollreveal`.
* Map `type` defaults to `google`. MapLibre (`public/vendor/maplibre`, copied by `build.mjs` from `node_modules/maplibre-gl`) is an ES module imported by the map script; its worker is loaded relative to the module, so keep both files side by side. Google Maps clustering uses `@googlemaps/markerclusterer`, bundled by `build.mjs` to `public/vendor/js/markerclusterer.min.mjs` and imported only for clustered Google maps.
* Ajax actions `public_rate`, `public_search`, nonce action `cucumber`, meta keys `components_rating`, `components_rating_count`.
* All filters and actions listed in README "Hooks", including their arguments.
* Property names, their defaults and the legacy camelCase names. Deprecated `post-header` / `post-footer` molecules.
* Template variables `$atom` / `$molecule` (with `attributes` as array) and the rendered markup/classes.
* Ajax actions are listed in `Ajax::ACTIONS`; actions starting with `public_` are also registered for logged-out users. Add a new action to that list explicitly.

Intentional 2.0 changes are listed in README "Upgrading from 1.x". Add to that list when you make another one.

## Trust model and security rules
* **PHP API = trusted developer input.** It is not sanitized (as in 1.x). Templates must still escape on output.
* **Block path = untrusted (post content, editable by contributors).** `Build::render_block()` enables sanitization against `$atts`, including nested components. Any new property needs a correct schema (`url`, `rich`, enum) or it is sanitized with `sanitize_text_field`.
* For components with parts, the `styles` attribute (Part Styles) is not passed to the component; its values are validated by `Parts::sanitize()` (strict color and gradient patterns, `safecss_filter_attr` for other values) and the selectors come from the component class. Components with parts can't have a property named `styles`.
* `attributes` keys are restricted to `[a-zA-Z0-9_\-:.]` and values are escaped with `esc_attr` by `Props::attributes()`.
* In the block path, every `attributes` array (also nested, e.g. `post_properties.attributes`) passes `Props::sanitize_html_attributes()`: an allowlist (`Props::BLOCK_ALLOWED_ATTRIBUTES` + `aria-*`/`data-*`, filter `components_block_allowed_attributes`) that keeps microdata attributes (`itemprop`, `itemscope`, `itemtype`, `itemid`, `itemref`) for custom markup, sanitizes `href` with `esc_url_raw` and `style` with `safecss_filter_attr`.
* Properties that reach files, queries, meta or scripts need extra validation in `prepare_attributes()` when `Build::is_sanitizing()`, as done for comments `template`, meta `key`/`id`, map `id`/`styles`, menu `args` and posts `query`/`query_args`.
* Give properties that are printed as html tag names (or other fixed options) an `enum`: the sanitizer replaces values outside the enum with the default.
* Components without `$block` (`callback`, `string`) are PHP-only: `Build` refuses to render them while sanitizing, also when nested. Content that WordPress renders itself within a component, such as the content of a post (`content`) or widgets (`sidebar`, `footer`), is rendered with `Build::render_trusted()`, so the components that plugins render there with the PHP API keep working when the component is a block. Render nested components with `Build::nested($item, 'atom'|'molecule')`, which skips items that are not formatted properly.
* Escape on output in templates: `esc_attr` for attribute values and classes, `esc_url` for links (add protocols such as `whatsapp` explicitly), `tag_escape` for tag names, `wp_kses_post` for short texts that may contain inline HTML. Leave HTML generated by WordPress and `rich` content properties as they are.
* Inline script data is printed as `window[<json key>] = <json>` with `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`.
* Never pass request data (`$_GET`, `$_POST`) to output without `wp_unslash` + sanitizing + escaping.
* Ajax handlers: verify the nonce, check capabilities where relevant and validate every input.
* `Build::error()` only outputs messages when `WP_DEBUG` is on; it always fires `components_error`.

## Block editor
* `build.mjs` creates a virtual entry per component with an `edit.tsx`, which calls `wp.blocks.registerBlockType("wpc/{name}", { edit, save })` unless it is already registered. `save` is the `save` export of the `edit.tsx` (for inner blocks), or `() => null`. Output: `public/blocks/wpc-{name}-edit.min.js`.
* WordPress packages and React are externals (`window.wp.*`, `window.React`); script dependencies are declared in `Blocks.php`.
* Shared editor UI lives in `src/assets/scripts/editor` (`BaseAttributesPanel`, `BlockWrapper`, `Preview`, `InnerBlocksArea`, `ColorControls`, `PartStyles`). Use `Preview` instead of `ServerSideRender`: it shows a placeholder when a block has nothing to display, such as post blocks in the templates of the site editor. Use `exclude` on `BaseAttributesPanel` when a component redefines a base attribute (e.g. boolean `grid` in list and section).
* Attribute names and types in `edit.tsx` must match `$atts` in PHP, or block validation/REST schema checks fail.

## Front-end scripts
* `src/assets/scripts/scripts.ts` initializes every module in `modules.ts` on `DOMContentLoaded`; an exception in one module is caught and logged so others keep working.
* Modules must handle missing elements (return early), since components may be absent or rendered without optional parts.
* Globals (`wpc`, `google`, `tns`) are typed in `src/assets/scripts/types/globals.d.ts`.

## Build and checks
```bash
npm ci            # requires Node.js 20 or higher
npm run build                                   # also regenerates src/assets/version.php
npm run typecheck
find src -name '*.php' -exec php -l {} \;       # PHP 8.0+ syntax
```
Commit the `public/` output together with the source changes.

## Testing
There is no automated test suite in the repository. Changes were verified with an external harness that boots WordPress core functions and:
* renders every component with representative props through PHP and diffs the output (attribute-order-insensitive) against the `master` branch;
* registers all blocks, validates schema defaults with `rest_validate_value_from_schema`, renders every block with defaults and checks sanitization of hostile input (attribute allowlist incl. microdata, map/posts/slider scripts, query args, comments template, meta, ajax rating/search limits, template escaping);
* statically compares each `edit.tsx` (attribute names, TypeScript types, defaults, select options, nested keys, control value types) with the registered PHP schema;
* renders the theme's `components.php` usage page end to end.

When changing a component, at least render it through `wpc_atom`/`wpc_molecule` and as block (`Build::render_block`) with `WP_DEBUG` on and check for notices, and compare the markup with the previous version.

## Requirements
PHP 8.0+ (uses PHP 8 functions such as `str_contains`; only linted and tested on PHP 8.2), WordPress 6.3+ (block API version 3).
