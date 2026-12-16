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
$position = 2; ?>
<nav <?php echo $attributes; ?>>
    <ol itemscope="itemscope" itemtype="http://schema.org/BreadcrumbList">
        <li itemprop="itemListElement" itemscope itemtype="http://schema.org/ListItem">
            <a itemprop="item" href="<?php echo esc_url(get_home_url()); ?>">
                <span itemprop="name"><?php echo wp_kses_post($atom["home"]); ?></span>
            </a>
            <meta itemprop="position" content="1" />
        </li>
        <?php foreach ($breadcrumbs as $breadcrumb) { ?>
            <li itemprop="itemListElement" itemscope itemtype="http://schema.org/ListItem">
                <span class="atom-breadcrumbs-seperator"><?php echo wp_kses_post($atom["seperator"]); ?></span>
                <a itemprop="item" href="<?php echo esc_url($breadcrumb["url"] ?? ""); ?>">
                    <span itemprop="name"><?php echo wp_kses_post($breadcrumb["title"] ?? ""); ?></span>
                </a>
                <meta itemprop="position" content="<?php echo intval($position++); ?>" />
            </li>
        <?php } ?>
    </ol>
</nav>
