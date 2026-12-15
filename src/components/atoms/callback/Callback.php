<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Executes a callback, for example to echo a custom value within a molecule. Not available as a block.
 */
class Callback extends Component
{
    protected static $merge_deep = false;

    public static $atts = [
        "callback" => ["type" => ["string", "array"], "default" => ""], // A function name or [class/object, method]
    ];
}
