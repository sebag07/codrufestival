<?php
/**
 * Template Name: Gallery
 */

$gallery_images = codrufestival_gallery_photos((int) get_queried_object_id());

get_header();
?>

<div class="codru-gallery-page">
    <div class="codru-gallery-page__wrap">
        <header class="codru-gallery-page__intro">
            <h1 class="codru-gallery-page__title"><?php echo esc_html(get_the_title()); ?></h1>
        </header>

        <?php if ($gallery_images) : ?>
            <?php
            codrufestival_react_island('FestivalGallery', array(
                'images' => $gallery_images,
            ));
            ?>
        <?php else : ?>
            <p class="codru-gallery-page__empty">
                <?php echo esc_html(get_multilingual_text('Fotografiile vor apărea aici în curând.', 'Photos will appear here soon.')); ?>
            </p>
        <?php endif; ?>
    </div>
</div>

<?php get_footer(); ?>
