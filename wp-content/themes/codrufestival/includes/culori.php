<?php
/**
 * Homepage colour variants for the client to compare: ?culori=1, ?culori=2 and ?culori=3.
 *
 * 1 = poster artwork behind the whole page, 2 = one solid brand colour per section, 3 = black with colour accents.
 * Each variant is the body class culori-N plus assets/css/culori/culori-N.css, loaded only with that parameter.
 * Without it the homepage is unchanged.
 *
 * The client chose 1 with the cards and buttons of 3. That is now the look of the whole site, in assets/css/afis.css,
 * and the variants stay only for comparison. To remove them: delete this file, its require and the
 * codrufestival_culori_variant() checks in functions.php, header.php and footer.php (with the old footer rows there),
 * assets/css/culori/ and
 * images/codru7/culori/sapte-afis.webp. afis.css uses the other two images in that folder.
 */

/** The variant asked for in the URL, or 0 for the normal page. */
function codrufestival_culori_variant()
{
    $variant = isset($_GET['culori']) && is_string($_GET['culori']) ? $_GET['culori'] : '';

    return in_array($variant, array('1', '2', '3'), true) && is_front_page() ? (int) $variant : 0;
}

/** header.php prints post_class() on <body>. The homepage calls it nowhere else. */
function codrufestival_culori_body_class($classes)
{
    $variant = codrufestival_culori_variant();
    if ($variant) {
        $classes[] = 'culori-' . $variant;
    }

    return $classes;
}

add_filter('post_class', 'codrufestival_culori_body_class');

/** Priority 30 prints the variant after style.css and the React island styles. */
function codrufestival_culori_styles()
{
    $variant = codrufestival_culori_variant();
    if (!$variant) {
        return;
    }

    $file = '/assets/css/culori/culori-' . $variant . '.css';
    wp_enqueue_style('codrufestival-culori', get_template_directory_uri() . $file, array(), filemtime(get_template_directory() . $file));
}

add_action('wp_enqueue_scripts', 'codrufestival_culori_styles', 30);

/**
 * LiteSpeed already caches each query string apart from the plain homepage. Variants also skip its cache, so an
 * edited variant shows at once, and stay out of search results.
 */
function codrufestival_culori_headers()
{
    if (codrufestival_culori_variant()) {
        do_action('litespeed_control_set_nocache', 'homepage colour variant');
        nocache_headers();
        header('X-Robots-Tag: noindex');
    }
}

add_action('template_redirect', 'codrufestival_culori_headers');

/** The language switcher keeps the variant, so the client can compare it in both languages. */
function codrufestival_culori_language_links($languages)
{
    $variant = codrufestival_culori_variant();
    if ($variant && is_array($languages)) {
        foreach ($languages as &$language) {
            $language['url'] = add_query_arg('culori', $variant, $language['url']);
        }
        unset($language);
    }

    return $languages;
}

add_filter('wpml_active_languages', 'codrufestival_culori_language_links', 20);
