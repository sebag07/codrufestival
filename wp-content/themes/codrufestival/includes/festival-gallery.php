<?php

declare(strict_types=1);

const CODRUFESTIVAL_GALLERY_TEMPLATE = 'templates/gallery.php';

/**
 * The homepage strip, in the order FestivalReel.jsx lays it out. Each photo is found by part of its file name
 * in the Gallery page's photos; 'focus' keeps faces in frame when a tile crops the photo.
 */
const CODRUFESTIVAL_REEL_PHOTOS = array(
    array('file' => '200344_5489_CR', 'focus' => '50% 40%'), // wide: main stage at dusk
    array('file' => '203934_R52L9959_AN', 'focus' => '58% 50%'), // round: singing in green light
    array('file' => '194643_7537_CR', 'focus' => '38% 50%'), // square: laughing and clapping
    array('file' => '203453_7721_CR', 'focus' => '50% 50%'), // tall: child on shoulders
    array('file' => '204156_7831_CR', 'focus' => '50% 50%'), // D: CODRU flag over the stage
    array('file' => '004943_0525_Fred', 'focus' => '50% 60%'), // wide: front row
    array('file' => '203709_5551_CR', 'focus' => '50% 50%'), // full: light show
    array('file' => '004951__JLo', 'focus' => '30% 50%'), // round: two friends
    array('file' => '1747216288_VM', 'focus' => '42% 50%'), // square: painted car
    array('file' => '194403_R52L9553_AN', 'focus' => '50% 55%'), // wide: afternoon crowd
    array('file' => '013312_7514_CR', 'focus' => '52% 50%'), // U: DJ in motion blur
    array('file' => '80337_MBA05287_MB', 'focus' => '50% 45%'), // wide: flag parade
    array('file' => '005959_0702_Fred', 'focus' => '50% 50%'), // leaf: raised hands
    array('file' => '231640_8558_CR', 'focus' => '50% 60%'), // wide: crowd under the CODRU sign
    array('file' => '0830200756_8442_CA', 'focus' => '45% 40%'), // round: tongue out
    array('file' => '170019_GB', 'focus' => '50% 40%'), // square: resting on bean bags
);

/**
 * The Gallery page in the current language, or in any language when it has no translation yet.
 */
function codrufestival_gallery_page_id(): int
{
    foreach (array(false, true) as $any_language) {
        $pages = get_posts(array(
            'post_type' => 'page',
            'post_status' => 'publish',
            'numberposts' => 1,
            'fields' => 'ids',
            'meta_key' => '_wp_page_template',
            'meta_value' => CODRUFESTIVAL_GALLERY_TEMPLATE,
            'orderby' => 'ID',
            'order' => 'ASC',
            'suppress_filters' => $any_language,
        ));

        if ($pages) {
            return (int) $pages[0];
        }
    }

    return 0;
}

/**
 * WPML rewrites permalinks to the current language even when that translation is missing or a draft,
 * so the link is built in the page's own language.
 */
function codrufestival_gallery_page_url(int $page_id): string
{
    $language = apply_filters('wpml_post_language_details', null, $page_id);
    do_action('wpml_switch_language', is_array($language) ? ($language['language_code'] ?? null) : null);
    $url = (string) get_permalink($page_id);
    do_action('wpml_switch_language', null);

    return $url;
}

/**
 * @return list<array{src:string,full:string,alt:string}>
 */
function codrufestival_gallery_photos(int $page_id): array
{
    $photos = function_exists('get_field') ? get_field('festival_photos', $page_id) : null;
    $images = array();

    if (!is_array($photos)) {
        return $images;
    }

    foreach ($photos as $photo) {
        if (!is_array($photo) || empty($photo['url'])) {
            continue;
        }

        $sizes = isset($photo['sizes']) && is_array($photo['sizes']) ? $photo['sizes'] : array();
        $thumb = '';

        foreach (array('large', '1536x1536', 'medium_large', 'medium') as $size) {
            if (!empty($sizes[$size]) && $sizes[$size] !== $photo['url']) {
                $thumb = $sizes[$size];
                break;
            }
        }

        $images[] = array(
            'src' => $thumb ? $thumb : $photo['url'],
            'full' => $photo['url'],
            'alt' => !empty($photo['alt']) ? $photo['alt'] : get_the_title($page_id),
        );
    }

    return $images;
}

/**
 * Photos for the homepage strip. One that was removed from the gallery is replaced by an unused gallery photo.
 *
 * @param list<array{src:string,full:string,alt:string}> $gallery
 * @return list<array{src:string,full:string,alt:string,focus:string}>
 */
function codrufestival_reel_photos(array $gallery): array
{
    $picked = array();

    foreach (CODRUFESTIVAL_REEL_PHOTOS as $slot => $choice) {
        foreach ($gallery as $key => $image) {
            if (strpos(basename($image['full']), $choice['file']) !== false) {
                $picked[$slot] = $image + array('focus' => $choice['focus']);
                unset($gallery[$key]);
                break;
            }
        }
    }

    foreach (array_keys(CODRUFESTIVAL_REEL_PHOTOS) as $slot) {
        if (!isset($picked[$slot]) && $gallery) {
            $picked[$slot] = array_shift($gallery) + array('focus' => '50% 50%');
        }
    }

    ksort($picked);

    return array_values($picked);
}
