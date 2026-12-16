<?php
/**
 * Homepage: the latest aftermovie followed by a draggable strip of festival photos from the Gallery page.
 * For a new edition, change the film below and CODRUFESTIVAL_REEL_PHOTOS in includes/festival-gallery.php.
 */

$film = array(
    'youtubeId' => 'AyUqEMl5L38',
    'title' => 'CODRU Festival 2026 | Official Aftermovie',
    'duration' => '2:32',
    'poster' => get_template_directory_uri() . '/images/homepage/aftermovie-2026.webp',
);

$gallery_page_id = codrufestival_gallery_page_id();
$gallery = $gallery_page_id ? codrufestival_gallery_photos($gallery_page_id) : array();
?>

<section id="festival-reel" class="codru-reel-section">
    <?php
    codrufestival_react_island('FestivalReel', array(
        'title' => get_multilingual_text('Așa a fost la CODRU 2026', 'This was CODRU 2026'),
        'film' => $film,
        'photos' => codrufestival_reel_photos($gallery),
        'galleryUrl' => $gallery_page_id ? codrufestival_gallery_page_url($gallery_page_id) : '',
        'copy' => array(
            'watchFilm' => get_multilingual_text('Vezi aftermovie-ul', 'Watch the aftermovie'),
            'watchOnYoutube' => get_multilingual_text('Vezi pe YouTube', 'Watch on YouTube'),
            'openPhoto' => get_multilingual_text('Deschide fotografia', 'Open photo'),
            'photo' => get_multilingual_text('Fotografii de la CODRU Festival', 'Photos from CODRU Festival'),
            'allPhotos' => get_multilingual_text('Vezi toate fotografiile', 'See all the photos'),
            'scrollBack' => get_multilingual_text('Fotografiile anterioare', 'Previous photos'),
            'scrollForward' => get_multilingual_text('Fotografiile următoare', 'Next photos'),
            'previous' => get_multilingual_text('Fotografia anterioară', 'Previous photo'),
            'next' => get_multilingual_text('Fotografia următoare', 'Next photo'),
            'close' => get_multilingual_text('Închide', 'Close'),
        ),
    ), array('class' => 'codru-reel-island'));
    ?>
</section>
