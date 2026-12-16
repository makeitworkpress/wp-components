<?php
/**
 * Echoes a simple string value from the $atom variable
 *
 * @var array $atom The properties
 */
defined("ABSPATH") or die("Go eat veggies!");

if ($atom["string"]) {
    echo $atom["string"];
}
