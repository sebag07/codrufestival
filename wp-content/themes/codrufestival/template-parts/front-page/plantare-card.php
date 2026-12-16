<?php
/**
 * Homepage: one small card that leads to the Plantare CODRU page.
 */

$latest = codrufestival_plantations('past', 1)[0] ?? null;
?>

<section class="codru-plantare-teaser">
    <div class="container">
        <a class="codru-plantare-teaser__card" href="<?php echo esc_url(codrufestival_plantations_archive_url()); ?>">
            <?php if ($latest && $latest['image']) : ?>
                <img class="codru-plantare-teaser__image" src="<?php echo esc_url($latest['image']); ?>" alt="" loading="lazy">
            <?php endif; ?>
            <span class="codru-plantare-teaser__copy">
                <strong class="codru-plantare-teaser__title">
                    <?php echo esc_html(get_multilingual_text('Un bilet cumpărat, un copac plantat', 'One ticket bought, one tree planted')); ?>
                </strong>
                <span class="codru-plantare-teaser__text">
                    <?php echo esc_html(get_multilingual_text('Plantăm împreună din 2019, în județul Timiș.', 'We have been planting together since 2019, across Timiș County.')); ?>
                </span>
            </span>
            <span class="codru-plantare-teaser__button">
                <?php echo esc_html(get_multilingual_text('Vezi plantările', 'See the plantings')); ?>
            </span>
        </a>
    </div>
</section>
