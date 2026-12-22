<?php
/**
 * Rate component template
 *
 * @var array  $atom       The properties
 * @var string $attributes The rendered attributes
 */
defined("ABSPATH") or die("Go eat veggies!");

$value = (float) $atom["value"];
$floor = floor($value);
$fraction = $value - $floor;

$full_stars = $fraction >= 0.75 ? round($value) : $floor;
$half_stars = $fraction < 0.75 && $fraction > 0.25 ? 1 : 0;
$empty_stars = $atom["max"] - $full_stars - $half_stars; ?>
<div <?php echo $attributes; ?>>
    <a class="atom-rate-anchor">
        <?php
        for ($i = 1; $i <= $full_stars; $i++) {
            echo '<i class="fas fa-star atom-rate-star"></i>';
        }

        if ($half_stars) {
            echo '<i class="fas fa-star-half atom-rate-star"></i>';
        }

        for ($i = 1; $i <= $empty_stars; $i++) {
            echo '<i class="far fa-star atom-rate-star"></i>';
        }
        ?>
    </a>
    <i class="fas fa-circle-notch fa-spin"></i>
</div>
