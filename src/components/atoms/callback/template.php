<?php
/**
 * Executes a simple callback from the $atom variable
 *
 * @var array $atom The properties
 */
defined("ABSPATH") or die("Go eat veggies!");

if (!$atom["callback"] || !is_callable($atom["callback"])) {
    return;
}

call_user_func($atom["callback"]);
