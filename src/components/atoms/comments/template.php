<?php
/**
 * Comments component template. The actual output is rendered in compatible/comments.php,
 * which is loaded through comments_template so that WordPress sets up the comment query.
 *
 * @var array $atom The properties
 */
defined("ABSPATH") or die("Go eat veggies!");

if (post_password_required()) {
    return;
}

$atom["closed"] = !comments_open();
$atom["has_comments"] = get_comments_number();

// Store our atom in a global variable so that we can access it in the comments template
$GLOBALS["atom"] = $atom;

if ($atom["template"]) {
    comments_template($atom["template"], $atom["seperate"]);
} else {
    // Load our own comments template, wherever this library is located (theme, child theme or plugin)
    $wpc_comments_template = function () {
        return __DIR__ . "/compatible/comments.php";
    };

    add_filter("comments_template", $wpc_comments_template, 99);
    comments_template("/comments.php", $atom["seperate"]);
    remove_filter("comments_template", $wpc_comments_template, 99);
}
