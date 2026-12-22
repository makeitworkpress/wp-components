# wp-components
Many frameworks use a modular approach for designing applications. While developing WordPress websites, we found out we're writing similar code a lot of times, even with existing frameworks and themes. That's why we developed WP Components, a set of common components with minimal styling but many functionalities.

WP Components contains common components that may be used in WordPress development. This helps to speed up development greatly, because the components don't have to be redeveloped. It is aimed at WordPress Developers.

The components are separated in two types, namely atoms which are single components and molecules which consist of multiple atoms.
* An atom is for example a set of **sharing buttons**, a **title**, a **button**, a **search field**, **breadcrumbs** and so forth.
* A molecule is for example a **site header**, a **grid of posts**, a **slider**, a **section** within an article, and so forth.

Every component can be used in two ways:
1. As a **PHP function** in your templates (`wpc_atom()`, `wpc_molecule()` or the `Build` class), exactly as in version 1.
2. As a **Gutenberg block** (`wpc/{component}`), rendered on the server by the same PHP template.

WP Components is maintained by [Make it WorkPress](https://makeitwork.press/scripts/wp-components/).

&nbsp;
## Installation

Include the library through Composer (PSR-4 autoloading of `MakeitWorkPress\WP_Components\` to `src/`) or through your own autoloader. You can read more about autoloading in [the readme of wp-autoload](https://github.com/makeitworkpress/wp-autoload).

Component classes live in `src/components/{type}s/{name}/` and are loaded by `Build` itself, so your autoloader only needs to resolve the classes directly in `src/` (`Boot`, `Build`, `Blocks`, `Ajax`, `Props`).

The compiled assets in `public/` are committed, so no build step is needed to use the library.

&nbsp;
## Usage

### Booting Components
Before building components, boot the library. This enqueues the styles and scripts, registers the ajax actions and the blocks.

```php
$components = new MakeitWorkPress\WP_Components\Boot();
```

You can pass configurations to change what is loaded:

```php
$components = new MakeitWorkPress\WP_Components\Boot( ['css' => false, 'js' => false] );
```

| Key            | Default           | Description |
| -------------- | ----------------- | ----------- |
| `animate`      | `false`           | Loads animate.css (`wpc-animate-css`) |
| `blocks`       | `true`            | Registers all components as Gutenberg blocks (new in 2.0) |
| `css`          | `true`            | Loads the component styles (`wpc-css`) |
| `fontawesome`  | `true`            | Loads Font Awesome (`wpc-font-awesome`) |
| `hover`        | `false`           | Loads hover.css (`wpc-hover-css`) |
| `js`           | `true`            | Loads the component scripts (`wpc-js`) and localizes the `wpc` object |
| `language`     | `'wp-components'` | Text domain, available as `WP_COMPONENTS_LANGUAGE` |
| `maps`         | `''`              | Google Maps API key. Registers `google-maps-js` when set. Maps of the `maplibre` type don't need a key |
| `schema`       | `true`            | Outputs the structured data of components as JSON-LD (new in 2.0). See [Structured data](#structured-data) |
| `scrollreveal` | `true`            | Loads ScrollReveal (`scrollreveal-js`) only on pages with components that use `appear`. `'always'` loads it on every page, `false` never |
| `tinyslider`   | `true`            | Loads tiny-slider (`tinyslider-js`, `tinyslider-css`) only on pages with a slider. `'always'` loads it on every page, `false` never |

Disabling `js` breaks interactive components such as the header, menu, modal, rate, search, share, slider and tabs.

### Maps
The map atom uses Google Maps by default. Set `type` to `maplibre` (or `openstreetmap`) to use [MapLibre GL JS](https://maplibre.org) with free [OpenFreeMap](https://openfreemap.org) tiles based on OpenStreetMap data: open source, no API key, no registration and no cookies. The same properties work for both types:

```php
wpc_atom('map', [
    'type'    => 'maplibre',          // google (default), maplibre, openstreetmap or osm
    'center'  => ['lat' => '52.090736', 'lng' => '5.121420'],
    'zoom'    => 12,                  // Google Maps zoom levels, converted for MapLibre
    'fit'     => true,                // Fits the map to the markers
    'cluster' => true,                // Clusters markers. Or ['radius' => 50, 'max_zoom' => 14] (max_zoom in MapLibre zoom levels)
    'styles'  => 'positron',          // maplibre: liberty (default), bright, positron, dark, fiord, a style url or style JSON
    'markers' => [
        ['lat' => '52.09', 'lng' => '5.12', 'title' => 'Office'],        // Default marker
        ['address' => 'Domplein 1, Utrecht', 'icon' => 'https://example.com/marker.png'], // Custom marker
    ],
]);
```

* For Google Maps, `styles` is the Google styles JSON, as before. Google styles are ignored by MapLibre maps, which then use the `liberty` style.
* MapLibre is self hosted in `public/vendor/maplibre` and only loaded on pages with a MapLibre map. Change its url with `components_maplibre_url`.
* Google Maps markers are clustered with the official [MarkerClusterer](https://github.com/googlemaps/js-markerclusterer), which is self hosted in `public/vendor/js` and only loaded for Google maps with `cluster`. Change its url with `components_markerclusterer_url`. The clusterer is available as `window[id].clusterer`.
* Markers with only an address are geocoded on the server with [Nominatim](https://nominatim.org) and cached for 30 days. Nominatim allows one request per second, so at most 5 new addresses are geocoded per page load (`components_map_geocode_limit`). For many addresses, add `lat` and `lng`, or use your own geocoder with `components_map_geocode`.
* The map instance is available as `window[id].map` and, for MapLibre, the markers as `window[id].markers`.

### Rendering an atom
To render an atom, use the Build class with the name of the atom, its properties and whether it should be echoed (default) or returned as a string.

```php
MakeitWorkPress\WP_Components\Build::atom( string $name, array $properties = [], bool $render = true );
```

For example, rendering an image atom where the attachment ID of the image is 71:

```php
MakeitWorkPress\WP_Components\Build::atom( 'image', ['image' => 71] );

// Or the shorter function
wpc_atom( 'image', ['image' => 71] );
```

### Rendering a molecule

```php
MakeitWorkPress\WP_Components\Build::molecule( string $name, array $properties = [], bool $render = true );

MakeitWorkPress\WP_Components\Build::molecule( 'header', ['fixed' => true, 'transparent' => true] );
wpc_molecule( 'header', ['fixed' => true, 'transparent' => true] );
```

### Available components

| Atoms | |
| ----- | - |
| `archive-title`, `author`, `breadcrumbs`, `button`, `callback`, `cart`, `comments`, `content`, `copyright`, `date`, `description`, `image`, `list`, `logo`, `map`, `menu`, `meta`, `modal`, `pagination`, `rate`, `scroll`, `search`, `share`, `sidebar`, `social`, `string`, `tabs`, `termlist`, `terms`, `title`, `type`, `video` | |

| Molecules | |
| --------- | - |
| `footer`, `header`, `posts`, `section`, `slider` | |

`post-header` and `post-footer` are deprecated and are rendered as a `section` with the matching `custom_action` and tag. `callback` and `string` are PHP-only and have no block.

### Properties
Each component has its own properties and a set of common properties, such as `align`, `attributes`, `background`, `border`, `color`, `float`, `grid`, `height`, `parallax`, `rounded`, `video` and `width`. These are explained in [the wiki](https://github.com/makeitworkpress/wp-components/wiki/Common-Properties).

* Properties are written in `snake_case`. Legacy `camelCase` properties (such as `postProperties` or `blogSchema`) are still converted automatically.
* The `attributes` property contains the HTML attributes of the main element. `class`, `itemprop`, `itemscope`, `itemtype`, `id` and `data` are supported. Data attributes are passed as `['data' => ['id' => 'value']]`.
* Properties passed through PHP are **not sanitized**. They are treated as developer input, just like in version 1. Escape any user input you pass yourself.

### Context-dependent components
Some components display data of the current page, post or query:

* **Posts:** set `inherit` to `true` to show the posts of the current (main) query, such as the posts of an archive or search results, as with `'query' => $wp_query` in PHP. `query` and `query_args` are then ignored. Block previews in the editor show the latest posts instead.
* **Pagination of custom queries:** a posts molecule with its own query on a page that is not singular (an archive, search, the blog or the front page) paginates with the `wpc_page` query argument (`?wpc_page=2`), because WordPress returns a 404 for `/page/2/` if the main query has fewer pages. Singular pages and inherited queries keep using `/page/2/`.
* **Description:** if `description` is empty, the description of the current archive (category, tag, term, author or post type) is shown, except within loops of posts. Disable this with `'archive' => false`.
* **Archive title:** shows a title per archive type, keyed by the `is_{type}` conditional in `types`. The `not_found` key is used for 404 pages.
* **Author and date blocks:** only render on singular pages, within loops of posts (the posts molecule, the main loop or the core Query Loop block) and in block editor previews. This only applies to blocks; `wpc_atom('author')` and `wpc_atom('date')` always render.
* **Content:** a content component that is placed inside the content it renders (such as a content block in a post) is skipped, instead of rendering itself endlessly.

### Helper functions

| Function | Description |
| -------- | ----------- |
| `wpc_atom( $name, $props = [], $render = true )` | Renders or returns an atom |
| `wpc_molecule( $name, $props = [], $render = true )` | Renders or returns a molecule |
| `wpc_attributes( array $attributes )` | Returns an escaped HTML attribute string |
| `wpc_multi_parse( $args, $defaults )` | Recursively merges arguments with defaults |

The same functionality is available as `Build::attributes()`, `Build::multi_parse_args()` (and the legacy `Build::multiParseArgs()`), `Build::set_default_properties()` and `Build::convert_camels()`.

&nbsp;
## Gutenberg blocks
When `blocks` is enabled, each component (except `callback` and `string`) is registered as a dynamic block named `wpc/{component}` in the **WPC Atoms** or **WPC Molecules** category.

* The block attributes are the component properties (snake_case). The block is rendered on the server with the same template as the PHP function; the editor previews it through `ServerSideRender`.
* Block properties come from post content, so they **are sanitized** against the schema of the component, including nested components (for instance the atoms inside a header).
* The editor script for each block is `public/blocks/wpc-{component}-edit.min.js` with handle `wpc-{component}-edit`.
* Block settings can be changed with the `components_block_settings` filter.
* Blocks support the styles of the block editor: text, background and link colors with the color palette and gradients of the theme, a background image, typography (font, size, line height, weight, style, letter spacing, decoration, letter case), margin, padding and borders. These are set per block, or for all blocks of a type under Styles in the site editor. They are applied to the main element of the component, which also gets the class `wp-block-wpc-{name}` and the additional css classes of the block. Components can change their supports with `Component::$supports`.
* Blocks have **Part Styles** under Styles in the block settings, to style the parts of a component separately, such as the items, submenus and current item of a menu, the titles, buttons and pagination of posts, the active tab of the tabs or the form fields of the comments. Each part has a text color, background (color or gradient), typography (font, size, appearance, line height, letter spacing, letter case, decoration, alignment), border color and radius, or padding and margin, as far as these apply to the part. The colors, gradients, fonts and font sizes are those of the theme. The styles are saved in the `styles` attribute of the block, and output as css for a class that is unique for these styles (`wpc-parts-{hash}`), printed in the head (block themes) or the footer. Components define their parts with `Component::$parts`:

```php
public static $parts = [
    // The selector is relative to the main element of the component, & refers to the main element itself (such as &:hover)
    "items" => ["label" => "Menu Items", "selector" => ".menu > li > a", "supports" => self::PART_BUTTON],
];
```
The supports are `color`, `background`, `typography`, `border` and `spacing`, with the groups `PART_TEXT`, `PART_BOX`, `PART_BUTTON` and `PART_STATE` (for hover and active states). Colors and gradients are validated, other values are checked with `safecss_filter_attr`.

A part can also map a style to a css custom property on the main element with `'variables' => ['color' => '--my-color']`, for scripts that read their colors from custom properties (these can't be gradients), or set a style as another css property with `'properties' => ['color' => 'accent-color']`.

Plugins and themes can use Part Styles for their own blocks:
* render: `$parts = Parts::get( $parts, $attributes['styles'] )`, print `Parts::output( $parts['css'] )` and add `$parts['class']` to the block wrapper. Use `Parts::normalize()` for the parts that are given to the editor.
* editor: add the parts to `window.wpcParts[blockName]`, enqueue the `wpc-part-styles` script and render `window.wpcEditor.PartStyles` within the block. The block needs a `styles` attribute of the type object.
* In the block settings, the overlay has a color picker and opacity, and the video background a media picker. The free text fields for the background, text color and border are replaced by the block supports. Values that were saved in these fields are still rendered, and are shown in the editor with a button to remove them.
* The header, footer and section blocks contain inner blocks, which are displayed where the atoms of the molecule are displayed: the main row of the header, the socket of the footer and the components of the section. New blocks start with a logo and menu (header) or a copyright notice (footer). Atoms, columns, molecules and sidebars set through the attributes are still rendered, and shown as preview above the inner blocks in the editor.
* Blocks that display the data of the current post, such as the title, date or content, show a placeholder in the editor when there is no post to display, such as in the templates of the site editor.
* Within block themes, the header can be placed in a template part. The scripts and styles of fixed and transparent headers take the wrapper of the template part into account.

&nbsp;
## Structured data
Components describe the data they display as [schema.org](https://schema.org) structured data in JSON-LD. Microdata is no longer used (see [Upgrading from 1.x](#upgrading-from-1x)). All data is collected into one graph, which is printed as `<script type="application/ld+json" class="components-schema">` in `wp_footer`. Components with the `schema` property set to `false` don't add data.

| Component | Structured data |
| --------- | --------------- |
| `title`, `date`, `author`, `image`, `description`, `termlist`, `rate`, `video` | Properties of the post they display, on singular pages and within loops: `headline`, `datePublished` (or `dateModified`, if the date has the attribute `itemprop` `dateModified`), `author`, `image` (the featured image), `description` (on singular pages), the terms (such as `keywords` for tags and `genre` for categories), `aggregateRating` (visitor ratings) and `video`. |
| `logo` | The organization of the site (`#organization`), with its name, url and logo. A logo with the attribute `itemtype` `http://schema.org/Person` describes a person. |
| `breadcrumbs` | A `BreadcrumbList` (`#breadcrumb` on the current url). |
| `posts` | An `ItemList` with the url and title of each post. The atoms within the posts don't describe the posts themselves. |
| `video` | A `VideoObject`, when a `name` is set. Outside posts, the video is added as a separate node. |

The `content`, `copyright`, `header`, `footer`, `menu`, `sidebar` and `slider` components don't add structured data.

Each post is one node, with the `@id` `{permalink}#post` and the type `CreativeWork` by default. Themes and plugins can add data with the `Schema` class:

```php
use MakeitWorkPress\WP_Components\Schema;

// Describe the main post as a BlogPosting that belongs to the webpage
add_filter( 'components_schema_post', function( $node, $post ) {
    if( is_singular('post') && get_queried_object_id() === $post->ID ) {
        $node['@type'] = 'BlogPosting';
        $node['mainEntityOfPage'] = Schema::reference( Schema::current_url() . '#webpage' );
    }
    return $node;
}, 10, 2 );

// Add a node, or add properties to an existing node with the same @id
Schema::add( ['@id' => Schema::current_url() . '#webpage', '@type' => 'WebPage', 'url' => Schema::current_url()] );
Schema::post( get_the_ID(), ['wordCount' => 1200] );
```

Nodes with the same `@id` are merged: existing values are kept and lists are combined. `Schema::get()`, `Schema::get_nodes()` and `Schema::remove()` give access to the graph. Use `Schema::text()` for texts, such as titles: it removes html tags and decodes entities. Structured data is not collected in the admin, for ajax requests, feeds and REST requests (such as block editor previews).

&nbsp;
## Hooks

### Filters
| Filter | Arguments | Description |
| ------ | --------- | ----------- |
| `components_{type}_path` | `$path, $name` | Template path of a component. `{type}` is `atom` or `molecule`. In 2.0 the default path is `src/components/{type}s/{name}/template.php`. |
| `components_{type}_properties` | `$properties, $name` | Properties of a component before defaults are merged |
| `components_block_settings` | `$settings, $name, $type` | Settings passed to `register_block_type` |
| `components_breadcrumbs` | `$crumbs` | The breadcrumb trail |
| `components_ajax_search_posts_args` | `$args` | Query arguments for the ajax search |
| `components_comment_script` | `bool` | Whether to enqueue `comment-reply` |
| `components_maps_script` | `bool, $type` | Whether to enqueue `google-maps-js` (google) or `maplibre-css` (maplibre). `$type` is new in 2.0 |
| `components_maplibre_url` | `$url` | Url of the MapLibre GL JS module (new in 2.0) |
| `components_markerclusterer_url` | `$url` | Url of the Google Maps MarkerClusterer module (new in 2.0) |
| `components_map_geocode` | `null, $address` | Return `['lat' => .., 'lng' => ..]` to geocode MapLibre markers with your own service (new in 2.0) |
| `components_map_geocode_url` | `$url` | The Nominatim search url (new in 2.0) |
| `components_map_geocode_limit` | `5` | Maximum number of uncached addresses geocoded per request (new in 2.0) |
| `components_map_geocode_cache` | `30 * DAY_IN_SECONDS` | How long geocoded addresses are cached (new in 2.0) |
| `components_scrollreveal_script` | `bool` | Whether to load ScrollReveal for components that appear (new in 2.0) |
| `components_slider_script` | `bool` | Whether to enqueue `tinyslider-js` |
| `components_block_allowed_attributes` | `$attributes` | HTML attributes allowed in the `attributes` property of blocks (new in 2.0) |
| `components_block_query_args` | `$keys` | Query argument keys allowed in the `query_args` of the posts block (new in 2.0) |
| `components_rate_range` | `['min' => 0, 'max' => 5], $post_id` | Rating range used when the range sent by the browser can't be verified (new in 2.0) |
| `components_rate_throttle` | `DAY_IN_SECONDS, $post_id` | Seconds before the same visitor can rate a post again. `0` disables it (new in 2.0) |
| `components_ajax_search_max_number` | `20` | Maximum number of ajax search results (new in 2.0) |
| `components_schema_enabled` | `bool` | Whether structured data is collected and printed (new in 2.0) |
| `components_schema_graph` | `$nodes` | The nodes of the JSON-LD graph, before they are printed (new in 2.0) |
| `components_schema_post` | `$node, $post` | The `@id`, `@type` and `url` of the node of a post. Return `false` to leave the post out of the structured data (new in 2.0) |
| `components_schema_publisher_type` | `$type` | The type of the organization described by the logo, `Organization` or `Person` (new in 2.0) |

### Actions
| Action | Description |
| ------ | ----------- |
| `components_content_before`, `components_content_after` | Around the content atom |
| `components_{header,footer,posts,section,slider}_before`, `..._after` | Around molecules |
| `components_section_container_begin`, `components_section_container_end` | Inside the section container |
| `components_{custom_action}_before`, `_after`, `_container_begin`, `_container_end` | Sections with a `custom_action` property |
| `components_posts_post_before`, `components_posts_post_after` | Around each post in the posts molecule |
| `components_error` | When a component can't be rendered (new in 2.0). Receives the message. |

### Ajax actions
`public_rate` and `public_search` are registered for logged-in and logged-out users and are verified with the nonce `cucumber` (localized as `wpc.nonce`). Ratings are stored in the post meta `components_rating` and `components_rating_count`.

* `public_rate` only accepts published, public posts without a password. A custom `min`/`max` range is only accepted when it matches the `data-verify` value printed by the rate atom; otherwise `components_rate_range` applies. A visitor (user id or IP address) can rate a post once per `components_rate_throttle` period.
* `public_search` only searches public post types, limits the number of results to `components_ajax_search_max_number` and only accepts `bottom`, `left`, `right` and `top` for `appear`.

## Security
* Properties passed through PHP are trusted and not sanitized. Templates escape their output (`esc_attr`, `esc_url`, `tag_escape`, and `wp_kses_post` for texts that may contain inline HTML such as icons). HTML generated by WordPress (menus, images, pagination, content) and HTML properties such as `content`, `form` and `string` are output as given.
* Block properties are sanitized against the schema of the component. In addition, for blocks:
  * `attributes` only accepts `class`, `data`, `dir`, `download`, `href`, `id`, `itemid`, `itemprop`, `itemref`, `itemscope`, `itemtype`, `lang`, `rel`, `role`, `style`, `tabindex`, `target`, `title`, `aria-*` and `data-*`. Microdata attributes are only kept on components that never described structured data, as the others use JSON-LD.
  * The inner blocks of the header, footer and section blocks are rendered by WordPress, and can't be set through the attributes.
  * Content that WordPress renders within a block, such as the content of a post in the content block or the widgets in the sidebar block, is not part of the attributes of the block. Components that themes and plugins render there with the PHP API are trusted, as everywhere else (`Build::render_trusted()`). The blocks within this content are sanitized when they are rendered.
  * Properties with a fixed set of options (`enum`), such as the `tag` of the title, description and section blocks and the `title_tag` of the list block, must be one of these options. Other values are replaced by the default.
  * Blocks, and the atoms and molecules nested within blocks (such as in a section, header, footer or slider), can only render components that are available as block. The PHP-only `callback` and `string` atoms are not rendered in blocks.
  * The menu block only passes `after`, `before`, `container`, `container_aria_label`, `container_class`, `container_id`, `depth`, `item_spacing`, `link_after`, `link_before`, `menu`, `menu_class`, `menu_id` and `theme_location` to `wp_nav_menu()`. Arguments such as `walker`, `fallback_cb` and `items_wrap` are only available through PHP.
  * The posts block can't pass a custom `query` and its `query_args` are restricted to published posts of public post types (maximum 100).
  * The map block `id` must be a valid javascript variable name. For Google Maps, `styles` must be JSON. For MapLibre, `styles` must be a style name, http(s) url or style JSON object.
  * The comments block `template` must be a php file inside the theme, and the meta block only shows public meta of published posts.

&nbsp;
## Development

```bash
npm ci            # requires Node.js 20 or higher
npm run build   # builds public/ (scripts, styles and block editor scripts)
npm run dev     # watch mode
npm run typecheck   # TypeScript type check
```

See [AGENTS.md](AGENTS.md) for the architecture, conventions and backwards compatibility rules.

&nbsp;
## Upgrading from 1.x
The PHP API, helper functions, hooks, script handles and localized data are the same. The changes are:
* **PHP 8.0 or higher is required.**
* Templates moved from `src/components/{type}s/{name}.php` to `src/components/{type}s/{name}/template.php`. If you override templates through `components_{type}_path`, your custom paths keep working. Code that builds the default path itself must be updated.
* In templates, `$atom` / `$molecule` still contains all properties, and the rendered attribute string is available as `$attributes`.
* Components are registered as blocks. Disable this with `['blocks' => false]`.
* **Structured data is output as JSON-LD instead of microdata.** Components no longer output `itemprop`, `itemscope` and `itemtype` attributes or `<meta>` tags with structured data; these attributes are also removed when they are passed in the `attributes` property of components that described structured data. The data is printed as one JSON-LD graph in `wp_footer`, see [Structured data](#structured-data). Styles that target microdata attributes, such as `[itemprop="name"]`, must be updated. The breadcrumbs keep their list markup, and the copyright year and holder have the classes `atom-copyright-year`, `atom-copyright-holder` and `atom-copyright-name`. The `blog_schema`, `logo`, `organization` and `publisher` post properties of the posts molecule, the `author`, `author_type` and `reviewed` properties of the rate atom, the `itemtype` property of the copyright atom and the `schema` property of the content atom and slider molecule are no longer used. Disable the structured data with `['schema' => false]`.
* Blocks have the class `wp-block-wpc-{name}` and the classes and styles of the block supports (such as colors and typography) on the main element of the component. The background, color and border attributes can no longer be edited as free text in the block editor; use the block supports instead.
* Blocks with parts have a `styles` attribute (an object) for the Part Styles. Components with parts can't have a property named `styles` (the map atom keeps its own `styles` property, as it has no parts).
* The logo atom uses the custom logo of the site when its `default` is empty or `0`, such as the default of its block attribute. Logo blocks of a site without a logo display the site title.
* Bug fixes that change output: falsy legacy camelCase values (such as `blogSchema => false`) are respected, and the posts molecule doesn't output an empty content wrapper.
* Errors for unknown components are only displayed when `WP_DEBUG` is enabled. The `components_error` action is always fired.
* Template output is escaped. Text properties keep inline HTML allowed by `wp_kses_post`, but other markup (such as inline `<svg>` or `<script>`) in labels and titles is removed.
* The global javascript variables of the map, slider and posts molecules are set as `window["id"] = ...` with hex-escaped JSON. The posts variable only contains `ajax`, `filter`, `infinite`, `query_args` and `view` instead of the full molecule and query.
* The ajax search and rating handlers validate their input more strictly (see Ajax actions). Visitors can rate a post once per day by default.
* Twitter is renamed to X in the share and social atoms: the key is now `x` and the share link points to x.com. The `twitter` key still works for `enabled`, `networks`, `urls`, `icons` and `titles`, and the `components-twitter` class is still added next to `components-x`. The Twitter icon is kept, as Font Awesome 5 has no X icon.
* Pocket and StumbleUpon are removed from the share atom, because these services no longer exist.
* Only the `public_rate` and `public_search` methods of the Ajax class are registered as ajax actions (`Ajax::ACTIONS`).
* tiny-slider and ScrollReveal are only loaded on pages where they are used (the slider molecule, or components with `appear`). If your theme uses `tns()` or `ScrollReveal` in its own scripts, set `tinyslider` or `scrollreveal` to `'always'` in the configurations, or enqueue `tinyslider-js`, `tinyslider-css` or `scrollreveal-js` yourself. Elements with `components-*-appear` classes in custom markup still load ScrollReveal on demand.
* The map atom supports open source maps with `'type' => 'maplibre'`. Google Maps stays the default. Markers with an address in Google Maps are now positioned correctly (geocoding results were not applied before).

&nbsp;
## WP Components WIKI
You can find more information on using components and all the properties that may be used for each component in [our wiki](https://github.com/makeitworkpress/wp-components/wiki).

&nbsp;
## Compatibility
WP Components requires PHP 8.0+ and WordPress 6.3+ (block API version 3). It is tested with PHP 8.2 and WordPress 7.0.
