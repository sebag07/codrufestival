<?php
$video_mp4 = get_field("mp4_video");
$buttonURL = get_field("button_url");
$buttonText = get_field("button_text");
$image = get_field("image");
$backgroundType = get_field("hero_background_type");

$display_lineup_section = codrufestival_is_lineup_visible();
$countdownDaysText = get_field('days_text', 'options');
$countdownHoursText = get_field('hours_text', 'options');
$countdownMinutesText = get_field('minutes_text', 'options');
$countdownSecondsText = get_field('seconds_text', 'options');
$countdownText = get_field('target_text', 'options');
$countdownExpiredText = get_field('expired_text', 'options');
$countdown_end_date = get_field('countdown_end_date', 'options');

$live_display_tickets = codru_get_live_display_tickets(get_stylesheet_directory() . '/data/tickets-live.json');
$ticket_card_defaults = codru_get_ticket_card_defaults();
$ticket_section_title = get_field('section_title', 'options');
$has_ticket_cards = !empty($live_display_tickets) || have_rows('ticket_cards_repeater', 'options');
?>

<?php
$hero_video_uri = get_stylesheet_directory_uri() . '/assets/video/';
$hero_video_version = '1';
?>
<section class="codru7-hero" aria-label="CODRU 7 Festival">
    <div class="codru7-hero__media">
        <?php
        /*
         * hero.js picks one source: the portrait cut on screens 4:5 or narrower, the landscape cut on the rest
         * (the same query as in style.css), so only one file downloads. Until it plays, style.css shows the
         * matching first frame as the background of .codru7-hero__media.
         */
        ?>
        <video class="codru7-hero__video js-codru7-hero-video" muted loop playsinline preload="none" aria-hidden="true"
            data-landscape-src="<?php echo esc_url($hero_video_uri . 'codru7-hero-landscape.mp4?v=' . $hero_video_version); ?>"
            data-portrait-src="<?php echo esc_url($hero_video_uri . 'codru7-hero-portrait.mp4?v=' . $hero_video_version); ?>"></video>
        <button type="button" class="codru7-hero__toggle js-codru7-hero-toggle" hidden
            data-label-pause="<?php echo esc_attr(get_multilingual_text('Oprește animația', 'Pause animation', 'ro')); ?>"
            data-label-play="<?php echo esc_attr(get_multilingual_text('Pornește animația', 'Play animation', 'ro')); ?>"
            aria-label="<?php echo esc_attr(get_multilingual_text('Oprește animația', 'Pause animation', 'ro')); ?>">
            <svg class="codru7-hero__toggle-pause" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z" fill="currentColor"/></svg>
            <svg class="codru7-hero__toggle-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13l10.5-6.5z" fill="currentColor"/></svg>
        </button>
    </div>

    <div class="codru7-hero__content">
        <h1 class="codru7-hero__logo">
            <img src="<?php echo esc_url(get_stylesheet_directory_uri() . '/images/codru7/codru7-logo-black.svg'); ?>" width="886" height="257" alt="CODRU 7 Festival">
        </h1>

        <div class="codru7-hero__info">
            <p class="codru7-hero__date"><time datetime="2027-08-27">27–29 AUGUST 2027</time></p>
            <p class="codru7-hero__location">PĂDUREA VERDE, TIMIȘOARA</p>

            <?php if (codrufestival_is_efa_voting_open()) : ?>
                <p class="codru7-hero__note">
                    <?php echo esc_html(get_multilingual_text(
                        'Votează CODRU la European Festival Awards 2026',
                        'Vote for CODRU at the European Festival Awards 2026',
                        'ro'
                    )); ?>
                </p>
            <?php endif; ?>

            <div class="codru7-hero__actions">
                <a class="codru7-hero__button" href="https://bilete.codrufestival.ro/">
                    <?php echo esc_html(get_multilingual_text('BILETE CODRU', 'CODRU TICKETS', 'ro')); ?>
                </a>
                <?php if (codrufestival_is_efa_voting_open()) : ?>
                    <a class="codru7-hero__button codru7-hero__button--secondary" href="<?php echo esc_url(CODRUFESTIVAL_EFA_VOTING_URL); ?>" target="_blank" rel="noopener">
                        <?php echo esc_html(get_multilingual_text('VOTEAZĂ CODRU', 'VOTE FOR CODRU', 'ro')); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php
$artist_levels = [];
$grouped_artists = [];
$artist_cards = [];

if ($display_lineup_section) {
    $artist_levels = [
        'level1' => ['label' => 'Headliners',      'class' => 'artistsLevel1'],
        'level2' => ['label' => 'Main Acts',       'class' => 'artistsLevel2'],
        'level3' => ['label' => 'Supporting Acts', 'class' => 'artistsLevel3'],
        'level4' => ['label' => 'Level 4',         'class' => 'artistsLevel4'],
        'level5' => ['label' => 'Level 5',         'class' => 'artistsLevel5'],
        'level6' => ['label' => 'Level 6',         'class' => 'artistsLevel6'],
    ];
    $artists_json_path = get_stylesheet_directory() . '/data/artists.json';
    $artists = [];

    if (file_exists($artists_json_path)) {
        $artists_json = file_get_contents($artists_json_path);
        $artists_payload = json_decode($artists_json, true);

        if (json_last_error() === JSON_ERROR_NONE && !empty($artists_payload['artists']) && is_array($artists_payload['artists'])) {
            $artists = $artists_payload['artists'];
        }
    }

    foreach ($artists as $artist) {
        if (empty($artist['name'])) {
            continue;
        }

        $level_key = $artist['level'] ?? 'level3';
        if (!isset($artist_levels[$level_key])) {
            $level_key = 'level3';
        }

        if (!isset($grouped_artists[$level_key])) {
            $grouped_artists[$level_key] = [];
        }
        $grouped_artists[$level_key][] = $artist;
    }

    foreach ($artists as $artist) {
        if (empty($artist['name']) || !codrufestival_should_show_homepage_artist_card($artist)) {
            continue;
        }

        $artist_card = codrufestival_build_artist_card_from_json($artist);
        if (!$artist_card) {
            continue;
        }

        $artist_cards[] = $artist_card;
    }
}

?>


<?php if ($display_lineup_section) : ?>
    <section id="lineup">
        <div class="container sectionPadding text-center">
            <?php codrufestival_render_lineup_levels($grouped_artists, $artist_levels); ?>
            <?php
            if (get_current_language_code() === 'ro') {
                $button_text = 'Vezi toți artiștii';
                $button_link = '/artisti'; // Romanian artists page
            } else {
                $button_text = 'See all artists';
                $button_link = '/en/artists'; // English artists page
            }
            ?>
            <?php /* ?>
            <div class="col-lg-12 col-md-12 col-sm-12 pt-5 text-align-center general-button-container">
                <a class="codru-general-button"
                    href="<?php echo esc_url($button_link); ?>"
                    >
                    <?php echo esc_html($button_text); ?>
                </a>
            </div>
            <?php */ ?>
            <div class="text-center text-lg text-white">&nbsp;<?php echo get_multilingual_text('and many more', 'and many more', 'ro'); ?></div>
        </div>
    </section>
<?php endif; ?>


<?php if ($display_lineup_section) : ?>
<section id="codru-advent-calendar" class="sectionPadding container">
    <?php if (!empty($artist_cards) && function_exists('codrufestival_react_island')): ?>
        <?php
        codrufestival_react_island('ArtistExpandableCards', [
            'artists' => $artist_cards,
            'eyebrow' => 'CODRU Festival',
            'emptyText' => 'Artists will be announced soon.',
            'showDayLabels' => true,
            'showStageLabels' => true,
            'showPerformanceMeta' => true,
        ], [
            'class' => 'codru-advent-calendar__artist-cards',
        ]);
        ?>
    <?php endif; ?>
    <div class="col-lg-12 col-md-12 col-sm-12 pt-5 text-align-center general-button-container">
        <a class="codru-general-button" href="<?php echo esc_url(codrufestival_get_artists_page_url()); ?>">
            <?php echo esc_html(get_multilingual_text('Vezi toți artiștii', 'Show all artists', 'ro')); ?>
        </a>
    </div>
</section>
<?php endif; ?>

<?php if ($has_ticket_cards && $ticket_section_title): ?>
    <section id="tickets-sale-section">
        <div class="sectionPadding container">
            <h2 class="sectionTitle"><?php echo esc_html($ticket_section_title); ?></h2>
            <div class="row">
                <?php if (!empty($live_display_tickets)): ?>
                    <?php foreach ($live_display_tickets as $live_ticket):
                        $displayCardTitle = $live_ticket['title'];
                        $displayCardPrice = $live_ticket['display_price'];
                        $cardDescription = $ticket_card_defaults['description'];
                        $cardButtonURL = $ticket_card_defaults['button_url'];
                        $cardButtonText = $ticket_card_defaults['button_text'];
                        $cardReducedPrice = '';
                        include locate_template('template-parts/ticket-card.php');
                    endforeach; ?>
                <?php else: ?>
                    <?php while (have_rows('ticket_cards_repeater', 'options')): the_row();
                        $cardDescription = get_sub_field('description', 'options');
                        $cardPrice = get_sub_field('price', 'options');
                        $cardReducedPrice = get_sub_field('reduced_price', 'options');
                        $cardButtonURL = get_sub_field('button_url', 'options');
                        $cardButtonText = get_sub_field('button_text', 'options');
                        $displayCardTitle = get_sub_field('title', 'options');
                        $displayCardPrice = $cardPrice;
                        include locate_template('template-parts/ticket-card.php');
                    endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

<?php endif; ?>

<section id="homepage-about-volunteer" style="overflow-x:hidden;" class="dark-background">
    <div class="sectionPadding container homepage-info-section">
        <div class="row pt-5 pb-5 even">
            <div class="col-md-6 align-items-start order-md-0 order-1 justify-content-center d-flex flex-column homepage-info-container">
                <h2 class="homepage-info-title mb-4">
                    <?php echo esc_html(get_multilingual_text(
                        'CODRU, festivalul care plantează în România.',
                        'CODRU, the festival that plants trees in Romania.',
                        'ro'
                    )); ?>
                </h2>
                <div class="homepage-info-content mb-4">
                    <p><?php echo esc_html(get_multilingual_text(
                        'Fiecare bilet cumpărat înseamnă un copac plantat și un pas înainte pentru un viitor mai verde.',
                        'Every ticket purchased means a tree planted and a step toward a greener future.',
                        'ro'
                    )); ?></p>
                    <p><?php echo esc_html(get_multilingual_text(
                        'Prin muzică, artă, proiecte de regenerare urbană și dedicate comunității, transformăm energia unui festival într-o mișcare care crește pe tot parcursul anului.',
                        'Through music, art, urban regeneration and community projects, we turn festival energy into a movement that grows all year round.',
                        'ro'
                    )); ?></p>
                    <p><?php echo esc_html(get_multilingual_text(
                        'Suntem oameni care cred în puterea culturii de a inspira și de a construi.',
                        'We are people who believe in the power of culture to inspire and build.',
                        'ro'
                    )); ?></p>
                </div>
                <?php get_template_part('template-parts/plantations/stats', null, array('compact' => true)); ?>
                <a class="homepage-info-button codru-general-button" href="<?php echo esc_url(codrufestival_plantations_archive_url()); ?>">
                    <?php echo esc_html(get_multilingual_text('Vezi edițiile de plantare', 'See all planting editions', 'ro')); ?>
                </a>
            </div>
            <div class="homepage-info-section-image-container col-md-6 my-md-auto p-relative z-1 mb-5">
                <img
                    class="homepage-info-section-image w-100"
                    src="<?php echo esc_url(get_stylesheet_directory_uri() . '/images/homepage/despre-codru-square.jpeg'); ?>"
                    alt="<?php echo esc_attr(get_multilingual_text('CODRU Festival - plantare de copaci', 'CODRU Festival - tree planting', 'ro')); ?>"
                >
                <div class="homepage-info-section-image-underlay" style="background-color:#61d72f"></div>
            </div>
        </div>
    </div>
</section>

<?php get_template_part('template-parts/front-page/plantare-codru'); ?>

<?php
wp_reset_postdata();
$post_id = get_the_ID(); // Get current post ID
?>

<?php if (have_rows('content-image-repeater', $post_id)): ?>
    <section id="homepage-info-section" style="overflow-x:hidden;" class="dark-background">
        <div class="sectionPadding container homepage-info-section">
            <?php
            $count = 0;
            while (have_rows('content-image-repeater', $post_id)) : the_row();
                if ($count % 2 == 0) {
                    $class_name = "even";
                    $col_order = "order-md-0 order-1";
                } else {
                    $class_name = "odd";
                    $col_order = "order-md-1 order-1";
                }
                $repeaterTitle = get_sub_field('title');
                $repeaterContent = get_sub_field('content');
                $repeaterButtonURL = get_sub_field('button_url');
                $repeaterButtonText = get_sub_field('button_text');
                $repeaterImage = get_sub_field('image');
                $imageBGColor = get_sub_field('image_background_hex');
            ?>
                <div class="row pt-5 pb-5 <?php echo $class_name ?>">
                    <div class="col-md-6 align-items-start <?php echo $col_order ?> justify-content-center d-flex flex-column homepage-info-container">
                        <h2 class="homepage-info-title mb-4"><?php echo $repeaterTitle ?></h2>
                        <span class="homepage-info-content mb-4"><?php echo $repeaterContent ?></span>
                        <?php if (!empty($repeaterButtonURL)) : ?>
                            <a class="homepage-info-button codru-general-button" href="<?php echo esc_url($repeaterButtonURL); ?>"
                                target="_blank"><?php echo esc_html($repeaterButtonText); ?></a>
                        <?php endif; ?>
                    </div>
                    <div class="homepage-info-section-image-container col-md-6 my-md-auto p-relative z-1 mb-5">
                        <img class="homepage-info-section-image" src="<?php echo $repeaterImage ?>" alt="Lineup">
                        <div class="homepage-info-section-image-underlay"
                            style="background-color:<?php echo $imageBGColor ?>"></div>
                    </div>
                </div>
            <?php
                $count++;
            endwhile;
            ?>
        </div>
    </section>
<?php endif; ?>

<section id="brandCultureAnchor">
    <div class="container-fluid sectionPadding">
        <div class="container">
            <h2 class="sectionTitle pb-10"><?php echo get_multilingual_html('Valori', 'Values', 'ro'); ?></h2>
            <?php
            $options = get_field("brand_culture", "options");
            $brand_culture_values = [];

            if (is_array($options)) {
                foreach ($options as $option) {
                    $title = $option['title'] ?? '';

                    $brand_culture_values[] = [
                        'id' => sanitize_title($title),
                        'title' => wp_strip_all_tags($title),
                        'keywords' => wp_strip_all_tags($option['keywords'] ?? ''),
                        'description' => wp_kses_post($option['description'] ?? ''),
                        'image' => esc_url_raw($option['image'] ?? ''),
                        'useDarkText' => !empty($option['black_text']) && $option['black_text'] === '1',
                    ];
                }
            }

            if (function_exists('codrufestival_react_island')) {
                codrufestival_react_island('BrandCultureCards', [
                    'values' => $brand_culture_values,
                    'emptyText' => get_multilingual_text('Valorile vor fi adăugate în curând.', 'Values will be added soon.', 'ro'),
                ], [
                    'class' => 'codru-brand-culture-cards__island',
                ]);
            }
            ?>
        </div>
    </div>
</section>

<section id="partnersAnchor">
    <div class="container-fluid sectionPadding">
        <?php get_template_part('template-parts/components/partners-carousel'); ?>
    </div>
</section>

<!---->
<?php
//
//$args = array('posts_per_page' => 3, 'orderby' => 'post_date', 'category_name' => 'povestea-codru');
//$povesticodru = get_posts($args);
//
//
?>
<!---->
<?php //if (!empty($povesticodru)): 
?>
<!--    <section id="povesteaCodru">-->
<!--        <div class="container sectionPadding">-->
<!--            <h2 class="sectionTitle">--><?php //echo get_field('codru_story_title', 'options'); 
                                            ?><!--</h2>-->
<!--            <div class="newsContainer row">-->
<!--                --><?php
                        //                foreach ($povesticodru as $post) : {
                        //                    $image = wp_get_attachment_image_src(get_post_thumbnail_id($post->ID), 'full');
                        //                    $postURL = get_the_permalink($post->ID);
                        //                    $read_more = get_field('news_read_more', 'options');
                        //                    echo "<div class='homepageNews col-lg-4 col-md-6 col-sm-6 col-12'>
                        //              <a href='$postURL' class='homepageNewsLink'>
                        //              <div class='homepageNewsImage text-center'><img src='$image[0]' alt=''></div>
                        //              <div class='homepageNewsTitle'><h3>$post->post_title</h3><span><img src='/wp-content/themes/codrufestival/images/right-chevron.png' />$read_more</span></div>
                        //              </a>
                        //          </div>";
                        //                }
                        //                endforeach;
                        //                
                        ?>
<!---->
<!--            </div>-->
<!--        </div>-->
<!--    </section>-->
<?php //endif; 
?>
<!---->
<?php
//
//$args = array('posts_per_page' => 3, 'orderby' => 'post_date', 'category_name' => 'apeluri-artisti');
//$apeluri_artisti = get_posts($args);
//
//
?>
<!---->
<?php //if (!empty($apeluri_artisti)): 
?>
<!--    <section id="apeluriartisti">-->
<!--        <div class="container sectionPadding">-->
<!--            <h2 class="sectionTitle">APELURI ARTIȘTI</h2>-->
<!--            <div class="newsContainer row">-->
<!--                --><?php
                        //                foreach ($apeluri_artisti as $post) : {
                        //                    $image = wp_get_attachment_image_src(get_post_thumbnail_id($post->ID), 'full');
                        //                    $postURL = get_the_permalink($post->ID);
                        //                    $read_more = get_field('news_read_more', 'options');
                        //                    echo "<div class='homepageNews col-lg-4 col-md-6 col-sm-6 col-12'>
                        //          <a href='$postURL' class='homepageNewsLink'>
                        //          <div class='homepageNewsImage text-center'><img src='$image[0]' alt=''></div>
                        //          <div class='homepageNewsTitle'><h3>$post->post_title</h3><span><img src='/wp-content/themes/codrufestival/images/right-chevron.png' />$read_more</span></div>
                        //          </a>
                        //      </div>";
                        //                }
                        //                endforeach;
                        //                
                        ?>
<!---->
<!--            </div>-->
<!--        </div>-->
<!--    </section>-->
<?php //endif; 
?>

