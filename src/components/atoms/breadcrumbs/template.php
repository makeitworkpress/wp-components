<?php
/**
 * Breadcrumbs component template
 *
 * @var array  $atom       The properties
 * @var string $attributes The rendered attributes
 */
defined("ABSPATH") or die("Go eat veggies!");

// Retrieve the page ID to make sure breadcrumbs are shown at a posts page which is not the homepage
$queried = get_queried_object();
$page = isset($queried->ID) ? $queried->ID : 0;

// Return at the real homepage
if (is_front_page() || (is_home() && $page != get_option("page_for_posts"))) {
    return;
}

$breadcrumbs = MakeitWorkPress\WP_Components\Components\Atoms\Breadcrumbs::get_breadcrumbs($atom);

if ($atom["schema"]) {
    $items = [["@type" => "ListItem", "position" => 1, "name" => MakeitWorkPress\WP_Components\Schema::text($atom["home"]), "item" => get_home_url(null, "/")]];

    foreach ($breadcrumbs as $breadcrumb) {
        $items[] = [
            "@type" => "ListItem",
            "position" => count($items) + 1,
            "name" => MakeitWorkPress\WP_Components\Schema::text($breadcrumb["title"] ?? ""),
            "item" => $breadcrumb["url"] ?? "",
        ];
    }

    MakeitWorkPress\WP_Components\Schema::add([
        "@id" => MakeitWorkPress\WP_Components\Schema::current_url() . "#breadcrumb",
        "@type" => "BreadcrumbList",
        "itemListElement" => $items,
    ]);
} ?>
<nav <?php echo $attributes; ?>>
    <ol>
        <li>
            <a href="<?php echo esc_url(get_home_url()); ?>">
                <span><?php echo wp_kses_post($atom["home"]); ?></span>
            </a>
        </li>
        <?php foreach ($breadcrumbs as $breadcrumb) { ?>
            <li>
                <span class="atom-breadcrumbs-seperator"><?php echo wp_kses_post($atom["seperator"]); ?></span>
                <a href="<?php echo esc_url($breadcrumb["url"] ?? ""); ?>">
                    <span><?php echo wp_kses_post($breadcrumb["title"] ?? ""); ?></span>
                </a>
            </li>
        <?php } ?>
    </ol>
</nav>
