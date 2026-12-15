<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Echoes a string, for example to add custom html within a molecule. Not available as a block.
 * Named StringAtom because string is a reserved word in PHP.
 */
class StringAtom extends Component
{
    protected static $merge_deep = false;

    public static $atts = [
        "string" => ["type" => "string", "default" => "", "rich" => true],
    ];
}
