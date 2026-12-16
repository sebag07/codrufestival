<?php

require get_template_directory() . '/includes/widgets/activities.php';
require get_template_directory() . '/includes/widgets/schedule.php';
require get_template_directory() . '/includes/widgets/partners.php';
require_once get_template_directory() . '/includes/ticket-live-data.php';
require get_template_directory() . '/includes/spin-wheel.php';
require get_template_directory() . '/includes/careers.php';
require get_template_directory() . '/includes/plantations.php';
require get_template_directory() . '/includes/festival-gallery.php';
require get_template_directory() . '/includes/culori.php';

function codrufestival_theme_setup()
{
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('menus');
    add_theme_support('html5', array('comment-list', 'comment-form', 'search-form', 'gallery', 'caption', 'style', 'script'));

    register_nav_menus(array(
        'codru_2023_left_menu' => __('Codru 2023 Left Menu', 'codrufestival'),
        'codru_2023_right_menu' => __('Codru 2023 Right Menu', 'codrufestival'),
        'codru_2023_mobile_menu' => __('Codru 2023 Mobile Menu', 'codrufestival'),
    ));
}

add_action('after_setup_theme', 'codrufestival_theme_setup');

// header.php prints the CODRU 7 favicon set. Drop the icon from Settings > General > Site Icon on the
// front end, so an old icon left in the database never overrides it.
remove_action('wp_head', 'wp_site_icon', 99);

function my_theme_enqueue_styles()
{
    wp_enqueue_style('codrufestival-style', get_template_directory_uri() . '/style.css', array(), filemtime(get_template_directory() . '/style.css'));
    wp_enqueue_style('activities', get_template_directory_uri() . '/assets/css/activities.css');
    wp_enqueue_style('partners', get_template_directory_uri() . '/assets/css/partners.css');
    wp_enqueue_style('magnificPopupCss', get_template_directory_uri() . '/assets/css/magnific-popup.min.css');
    wp_enqueue_style('owlCarouselCss', get_template_directory_uri() . '/css/owl.carousel.min.css');
}

add_action('wp_enqueue_scripts', 'my_theme_enqueue_styles');

/** The poster look of the whole site. Priority 30 prints it after style.css and the React island styles. */
function codrufestival_enqueue_poster_styles()
{
    if (!codrufestival_culori_variant()) {
        wp_enqueue_style('codrufestival-afis', get_template_directory_uri() . '/assets/css/afis.css', array(), filemtime(get_template_directory() . '/assets/css/afis.css'));
        wp_enqueue_style('codrufestival-meniu', get_template_directory_uri() . '/assets/css/meniu.css', array('codrufestival-afis'), filemtime(get_template_directory() . '/assets/css/meniu.css'));
    }
}

add_action('wp_enqueue_scripts', 'codrufestival_enqueue_poster_styles', 30);

/** "TELEFON" becomes "Telefon". */
function codrufestival_sentence_case($text)
{
    return mb_strtoupper(mb_substr($text, 0, 1)) . mb_strtolower(mb_substr($text, 1));
}

/**
 * The contact forms name their fields only in placeholders, which disappear while typing. This shows those names as
 * labels above the fields, like on the job form. The names still come from WPForms and their WPML translations, so
 * nothing changes in wp-admin.
 */
function codrufestival_contact_field_labels($properties)
{
    $name = $properties['inputs']['primary']['attr']['placeholder'] ?? '';
    if ($name === '' || $properties['label']['value'] !== '' || codrufestival_culori_variant()) {
        return $properties;
    }

    $properties['label']['value'] = codrufestival_sentence_case($name);
    $properties['inputs']['primary']['attr']['placeholder'] = '';

    return $properties;
}

add_filter('wpforms_field_properties', 'codrufestival_contact_field_labels', 20);

/** The button says "Trimite", not "TRIMITE" as saved in WPForms. */
function codrufestival_contact_submit_text($text)
{
    return codrufestival_culori_variant() ? $text : codrufestival_sentence_case($text);
}

add_filter('wpforms_field_submit', 'codrufestival_contact_submit_text');

/**
 * Prints the WPForms settings before the WPForms scripts (the footer scripts print at 20) instead of after them, at 99.
 * Cookiebot's auto blocking holds back every script and runs them one by one after the page has loaded. jQuery then
 * calls ready() as soon as wpforms.js runs, and its validation stops if the settings are not there yet.
 */
function codrufestival_print_wpforms_settings_first()
{
    $frontend = function_exists('wpforms') ? wpforms()->obj('frontend') : null;
    if ($frontend && remove_action('wp_footer', array($frontend, 'footer_end'), 99)) {
        add_action('wp_footer', array($frontend, 'footer_end'), 16);
    }
}

add_action('wp', 'codrufestival_print_wpforms_settings_first');

/**
 * The contact form's error messages: the two common ones are worded as on the newsletter and job forms. For the rest,
 * English pages use the plugin's own English texts, because the ones saved in WPForms > Settings are in Romanian and
 * WPML does not translate them. Not in wp-admin, where saving the settings would overwrite the saved ones.
 */
function codrufestival_wpforms_messages($value, $key, $default)
{
    if (strpos($key, 'validation-') !== 0 || !$default || (is_admin() && !wp_doing_ajax())) {
        return $value;
    }

    $shared = array(
        'validation-required' => get_multilingual_text('Acest câmp este obligatoriu.', 'This field is required.'),
        'validation-email' => get_multilingual_text('Introdu o adresă de email validă.', 'Enter a valid email address.'),
    );

    return $shared[$key] ?? get_multilingual_text($value, $default);
}

add_filter('wpforms_setting', 'codrufestival_wpforms_messages', 10, 3);

/**
 * The phone is a "number" field in WPForms, which browsers show with up and down arrows and which refuses spaces and
 * "+". This makes it a phone field that accepts only the characters of a phone number. WPForms prints the type itself,
 * so it is replaced in the output. Its script blocks the same keys from the document, which onkeypress keeps away.
 */
function codrufestival_contact_phone_start()
{
    ob_start();
}

function codrufestival_contact_phone_end()
{
    echo str_replace(
        'type="number"',
        'type="tel" autocomplete="tel" onkeypress="event.stopPropagation()" oninput="this.value = this.value.replace(/[^0-9+() .\/-]/g, \'\')"',
        ob_get_clean()
    );
}

add_action('wpforms_display_field_number', 'codrufestival_contact_phone_start', 1);
add_action('wpforms_display_field_number', 'codrufestival_contact_phone_end', 99);

/** WPForms keeps only digits, dots and minus signs, then refuses a number with several dots, like 0722.123.456. */
function codrufestival_contact_phone_dots($entry, $form_data)
{
    foreach ($form_data['fields'] ?? array() as $id => $field) {
        if ($field['type'] === 'number' && isset($entry['fields'][$id]) && is_string($entry['fields'][$id])) {
            $entry['fields'][$id] = str_replace('.', '', $entry['fields'][$id]);
        }
    }

    return $entry;
}

add_filter('wpforms_process_before_filter', 'codrufestival_contact_phone_dots', 10, 2);

function codrufestival_enqueue_scripts()
{
    wp_register_script('main', get_template_directory_uri() . '/js/main.js', array('jquery'), filemtime(get_template_directory() . '/js/main.js'), true);
    wp_enqueue_script('main');;
    wp_register_script('freewall', get_template_directory_uri() . '/js/freewall.min.js', array('jquery'), true);
    wp_enqueue_script('freewall');
    wp_register_script('imagesloaded', get_template_directory_uri() . '/js/imagesloaded.pkgd.min.js', array('jquery'), true);
    wp_enqueue_script('imagesloaded');
    wp_register_script('isotope', get_template_directory_uri() . '/js/isotope.pkgd.min.js', array('jquery'), true);
    wp_enqueue_script('isotope');
    wp_register_script('magnificPopup', get_template_directory_uri() . '/js/jquery.magnific-popup.min.js', array('jquery'), true);
    wp_enqueue_script('magnificPopup');

    if (is_front_page()) {
        wp_enqueue_script('codrufestival-hero', get_template_directory_uri() . '/js/hero.js', array(), filemtime(get_template_directory() . '/js/hero.js'), true);
    }

    $react_islands_asset = get_template_directory() . '/assets/react-islands/dist/react-islands.js';
    if (file_exists($react_islands_asset)) {
        wp_enqueue_script(
            'codrufestival-react-islands',
            get_template_directory_uri() . '/assets/react-islands/dist/react-islands.js',
            array(),
            filemtime($react_islands_asset),
            true
        );
    }
}

add_action('wp_enqueue_scripts', 'codrufestival_enqueue_scripts');

function codrufestival_enqueue_react_island_styles()
{
    $react_islands_styles = get_template_directory() . '/assets/react-islands/dist/react-islands.css';
    if (file_exists($react_islands_styles)) {
        wp_enqueue_style(
            'codrufestival-react-islands',
            get_template_directory_uri() . '/assets/react-islands/dist/react-islands.css',
            array(),
            filemtime($react_islands_styles)
        );
    }
}

add_action('wp_enqueue_scripts', 'codrufestival_enqueue_react_island_styles');

function codrufestival_react_island($component, $props = array(), $attributes = array())
{
    $attributes = wp_parse_args($attributes, array(
        'class' => '',
    ));

    $attributes['data-react-island'] = $component;
    $attributes['data-props'] = wp_json_encode($props, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);

    echo '<div';
    foreach ($attributes as $name => $value) {
        if ($value === null || $value === false) {
            continue;
        }

        echo ' ' . esc_attr($name) . '="' . esc_attr($value) . '"';
    }
    echo '></div>';
}

// Enqueue admin CSS for ACF fields
function enqueue_admin_styles($hook) {
    // Only load on admin pages
    if (is_admin()) {
        wp_enqueue_style('admin-acf-styles', get_template_directory_uri() . '/assets/css/admin.css', array(), '1.0.0');
    }
}
add_action('admin_enqueue_scripts', 'enqueue_admin_styles');

function codrufestival_disable_comments_post_types()
{
    foreach (get_post_types() as $post_type) {
        if (post_type_supports($post_type, 'comments')) {
            remove_post_type_support($post_type, 'comments');
        }

        if (post_type_supports($post_type, 'trackbacks')) {
            remove_post_type_support($post_type, 'trackbacks');
        }
    }
}
add_action('init', 'codrufestival_disable_comments_post_types');

add_filter('comments_open', '__return_false', 20, 2);
add_filter('pings_open', '__return_false', 20, 2);
add_filter('comments_array', '__return_empty_array', 10, 2);

function codrufestival_disable_comments_admin_menu()
{
    remove_menu_page('edit-comments.php');
}
add_action('admin_menu', 'codrufestival_disable_comments_admin_menu');

function codrufestival_disable_comments_admin_redirect()
{
    global $pagenow;

    if ($pagenow === 'edit-comments.php') {
        wp_safe_redirect(admin_url());
        exit;
    }

    remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal');
}
add_action('admin_init', 'codrufestival_disable_comments_admin_redirect');

function codrufestival_disable_comments_admin_bar($wp_admin_bar)
{
    $wp_admin_bar->remove_node('comments');
}
add_action('admin_bar_menu', 'codrufestival_disable_comments_admin_bar', 999);

function codrufestival_disable_comments_columns($columns)
{
    unset($columns['comments']);
    return $columns;
}
add_filter('manage_posts_columns', 'codrufestival_disable_comments_columns', 20);
add_filter('manage_pages_columns', 'codrufestival_disable_comments_columns', 20);

function codrufestival_block_rest_comments($prepared_comment, $request)
{
    return new WP_Error(
        'comments_disabled',
        __('Comments are disabled on this site.', 'codrufestival'),
        array('status' => 403)
    );
}
add_filter('rest_pre_insert_comment', 'codrufestival_block_rest_comments', 10, 2);

function codrufestival_disable_comments_rest_endpoints($endpoints)
{
    unset($endpoints['/wp/v2/comments']);
    unset($endpoints['/wp/v2/comments/(?P<id>[\d]+)']);
    return $endpoints;
}
add_filter('rest_endpoints', 'codrufestival_disable_comments_rest_endpoints');

function load_footer_scripts()
{
    wp_register_script('util', get_template_directory_uri() . '/js/util.js', array('jquery'), true);
    wp_enqueue_script('util');
    wp_register_script('program', get_template_directory_uri() . '/js/program.js', array('jquery'), true);
    wp_enqueue_script('program');
}

add_action('wp_footer', 'load_footer_scripts');


function get_menu_with_children($menu_name)
{
    $navbar_items = wp_get_nav_menu_items($menu_name);
    $child_items = [];

    // pull all child menu items into separate object
    foreach ((array)$navbar_items as $key => $item) {
        if ($item->menu_item_parent) {
            array_push($child_items, $item);
            unset($navbar_items[$key]);
        }
    }

    // push child items into their parent item in the original object
    foreach ((array)$navbar_items as $item) {
        foreach ($child_items as $key => $child) {
            if ($child->menu_item_parent == $item->ID) {
                if (!$item->child_items) {
                    $item->child_items = [];
                }

                array_push($item->child_items, $child);
                unset($child_items[$key]);
            }
        }
    }

    if (!codrufestival_is_lineup_visible()) {
        $navbar_items = array_values(array_filter((array) $navbar_items, 'codrufestival_keep_visible_menu_item'));
    }

    return $navbar_items;
}

function codrufestival_is_lineup_menu_item($item)
{
    if (!is_object($item) || empty($item->url)) {
        return false;
    }

    $url = strtolower((string) $item->url);

    if (strpos($url, '#lineup') !== false) {
        return true;
    }

    return strpos($url, '/artisti') !== false || strpos($url, '/en/artists') !== false;
}

function codrufestival_keep_visible_menu_item($item)
{
    if (codrufestival_is_lineup_menu_item($item)) {
        return false;
    }

    if (!empty($item->child_items) && is_array($item->child_items)) {
        $item->child_items = array_values(array_filter($item->child_items, function ($child) {
            return !codrufestival_is_lineup_menu_item($child);
        }));
    }

    return true;
}

function codrufestival_get_social_links()
{
    static $social_links = null;

    if ($social_links !== null) {
        return $social_links;
    }

    $social_links = array();
    $social_links_file = get_template_directory() . '/data/social-links.json';

    if (!file_exists($social_links_file)) {
        return $social_links;
    }

    $decoded_social_links = json_decode(file_get_contents($social_links_file), true);

    if (!is_array($decoded_social_links)) {
        return $social_links;
    }

    foreach ($decoded_social_links as $social_link) {
        if (empty($social_link['label']) || empty($social_link['url']) || empty($social_link['icon'])) {
            continue;
        }

        $icon = $social_link['icon'];
        $icon_url = preg_match('/^https?:\/\//', $icon)
            ? $icon
            : get_stylesheet_directory_uri() . '/' . ltrim($icon, '/');

        $social_links[] = array(
            'label' => $social_link['label'],
            'url' => $social_link['url'],
            'icon_url' => $icon_url,
            'alt' => $social_link['alt'] ?? $social_link['label'],
        );
    }

    return $social_links;
}

function codrufestival_render_social_links($args = array())
{
    $args = wp_parse_args($args, array(
        'id' => '',
        'class' => 'footerSocials',
        'show_labels' => false,
    ));

    $social_links = codrufestival_get_social_links();

    if (empty($social_links)) {
        return;
    }

    $id_attribute = $args['id'] ? ' id="' . esc_attr($args['id']) . '"' : '';
    echo '<div' . $id_attribute . ' class="' . esc_attr($args['class']) . '">';

    foreach ($social_links as $social_link) {
        echo '<a href="' . esc_url($social_link['url']) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr($social_link['label']) . '">';
        echo '<img src="' . esc_url($social_link['icon_url']) . '" alt="' . esc_attr($social_link['alt']) . '">';

        if ($args['show_labels']) {
            echo '<span>' . esc_html($social_link['label']) . '</span>';
        }

        echo '</a>';
    }

    echo '</div>';
}

if (function_exists('acf_add_options_page')) {

    acf_add_options_page(array(
        'page_title' => 'Options',
        'menu_title' => 'Options',
        'menu_slug' => 'general-options',
        'capability' => 'edit_posts',
        'redirect' => false
    ));

    acf_add_options_sub_page(array(
        'page_title' => 'Partners',
        'menu_title' => 'Partners',
        'menu_slug' => 'partners-options',
        'capability' => 'edit_posts',
        'redirect' => false,
        'parent_slug' => 'general-options',
    ));

    acf_add_options_sub_page(array(
        'page_title' => 'Stages',
        'menu_title' => 'Stages',
        'menu_slug' => 'stages-options',
        'capability' => 'edit_posts',
        'redirect' => false,
        'parent_slug' => 'general-options',
    ));

    acf_add_options_sub_page(array(
        'page_title' => 'Ticket Cards',
        'menu_title' => 'Ticket Cards',
        'menu_slug' => 'ticket-options',
        'capability' => 'edit_posts',
        'redirect' => false,
        'parent_slug' => 'general-options',
    ));

    acf_add_options_sub_page(array(
        'page_title' => 'Countdown',
        'menu_title' => 'Countdown',
        'menu_slug' => 'countdown-options',
        'capability' => 'edit_posts',
        'redirect' => false,
        'parent_slug' => 'general-options',
    ));

    acf_add_options_sub_page(array(
        'page_title' => 'FAQ',
        'menu_title' => 'FAQ',
        'menu_slug' => 'faq-options',
        'capability' => 'edit_posts',
        'redirect' => false,
        'parent_slug' => 'general-options',
    ));

    acf_add_options_sub_page(array(
        'page_title' => 'Spin Wheel',
        'menu_title' => 'Spin Wheel',
        'menu_slug' => 'spin-wheel-options',
        'capability' => 'edit_posts',
        'redirect' => false,
        'parent_slug' => 'general-options',
    ));

    acf_add_options_sub_page(array(
        'page_title' => 'Careers',
        'menu_title' => 'Careers',
        'menu_slug' => 'careers-options',
        'capability' => 'edit_posts',
        'redirect' => false,
        'parent_slug' => 'general-options',
    ));

}

add_filter('the_content', 'wpautop');

function add_custom_rewrite_rule()
{
    add_rewrite_rule(
        '^informatii/([^/]*)/?',
        'index.php?pagename=informatii&filter=$matches[1]',
        'top'
    );
}

add_action('init', 'add_custom_rewrite_rule');

function register_query_vars($vars)
{
    $vars[] = 'filter';
    return $vars;
}

add_filter('query_vars', 'register_query_vars');

function codrufestival_unregister_artist_post_type() {
    if (post_type_exists('artist')) {
        unregister_post_type('artist');
    }
}
add_action('init', 'codrufestival_unregister_artist_post_type', 100);

function codrufestival_disable_artist_rest_endpoints($endpoints) {
    foreach (array_keys($endpoints) as $route) {
        if (preg_match('#^/wp/v2/artists?(?:$|[/(])#', $route)) {
            unset($endpoints[$route]);
        }
    }

    return $endpoints;
}
add_filter('rest_endpoints', 'codrufestival_disable_artist_rest_endpoints');

function codrufestival_get_artist_level_labels() {
    return array(
        'level1' => 'Headliners',
        'level2' => 'Main Acts',
        'level3' => 'Supporting Acts',
        'level4' => 'Level 4',
        'level5' => 'Level 5',
        'level6' => 'Level 6',
    );
}

function codrufestival_normalize_artist_level_key($level_key) {
    $level_key = sanitize_key((string) $level_key);

    if (preg_match('/^level-?([0-9]+)$/', $level_key, $matches)) {
        return 'level' . $matches[1];
    }

    return $level_key;
}

function codrufestival_get_homepage_artist_card_max_level() {
    return 4;
}

function codrufestival_get_artist_level_number($level_key) {
    $level_key = codrufestival_normalize_artist_level_key($level_key);

    if (!preg_match('/^level(\d+)$/', $level_key, $matches)) {
        return 3;
    }

    return (int) $matches[1];
}

function codrufestival_should_show_homepage_artist_card($artist) {
    $level_key = $artist['level'] ?? 'level3';

    return codrufestival_get_artist_level_number($level_key) <= codrufestival_get_homepage_artist_card_max_level();
}

function codrufestival_is_lineup_visible() {
    return false; // 2026 lineup archived
}

define('CODRUFESTIVAL_EFA_VOTING_URL', 'https://www.europeanfestivalawards.org/public-voting/');

function codrufestival_is_efa_voting_open() {
    return current_time('Y-m-d') <= '2026-11-20'; // EFA 2026 public voting closes 20 November
}

function codrufestival_redirect_archived_lineup_pages() {
    if (codrufestival_is_lineup_visible()) {
        return;
    }

    if (is_page_template('page-templates/artists.php')) {
        wp_safe_redirect(home_url('/'), 302);
        exit;
    }
}

add_action('template_redirect', 'codrufestival_redirect_archived_lineup_pages');

function codrufestival_get_artists_page_url() {
    if (function_exists('get_current_language_code') && get_current_language_code() === 'ro') {
        return home_url('/artisti/');
    }

    return home_url('/en/artists/');
}

function codrufestival_normalize_artist_performance_days($days) {
    if (!is_array($days)) {
        return array();
    }

    $normalized_days = array();

    foreach ($days as $day) {
        $day = sanitize_key((string) $day);

        if ($day !== '') {
            $normalized_days[] = $day;
        }
    }

    return array_values(array_unique($normalized_days));
}

function codrufestival_get_artist_performance_day_labels() {
    return array(
        'friday' => array(
            'ro' => 'Vineri 28.08',
            'en' => 'Friday 28.08',
        ),
        'saturday' => array(
            'ro' => 'Sâmbătă 29.08',
            'en' => 'Saturday 29.08',
        ),
        'sunday' => array(
            'ro' => 'Duminică 30.08',
            'en' => 'Sunday 30.08',
        ),
    );
}

function codrufestival_get_artist_performance_day_filters() {
    $language = function_exists('get_current_language_code') ? get_current_language_code() : 'ro';
    if ($language !== 'en') {
        $language = 'ro';
    }

    $day_labels = codrufestival_get_artist_performance_day_labels();
    $filters = array(
        array(
            'id' => 'all',
            'label' => function_exists('get_multilingual_text')
                ? get_multilingual_text('Toți artiștii', 'All artists', 'ro')
                : ($language === 'en' ? 'All artists' : 'Toți artiștii'),
        ),
    );

    foreach (array('friday', 'saturday', 'sunday') as $day_key) {
        $filters[] = array(
            'id' => $day_key,
            'label' => $day_labels[$day_key][$language] ?? $day_labels[$day_key]['ro'],
        );
    }

    return $filters;
}

function codrufestival_get_artist_performance_day_label_map() {
    $label_map = array();

    foreach (codrufestival_get_artist_performance_day_filters() as $filter) {
        if (($filter['id'] ?? '') === 'all') {
            continue;
        }

        $label_map[$filter['id']] = $filter['label'];
    }

    return $label_map;
}

function codrufestival_format_artist_performance_day_label($days) {
    $days = codrufestival_normalize_artist_performance_days($days);

    if (empty($days)) {
        return '';
    }

    $label_map = codrufestival_get_artist_performance_day_label_map();
    $day_order = array('friday', 'saturday', 'sunday');
    $labels = array();

    foreach ($day_order as $day_key) {
        if (in_array($day_key, $days, true) && !empty($label_map[$day_key])) {
            $labels[] = $label_map[$day_key];
        }
    }

    foreach ($days as $day_key) {
        if (in_array($day_key, $day_order, true)) {
            continue;
        }

        if (!empty($label_map[$day_key])) {
            $labels[] = $label_map[$day_key];
        }
    }

    return implode('<br>', $labels);
}

function codrufestival_get_artist_stage_labels() {
    return array(
        'main' => array(
            'ro' => 'Main Stage',
            'en' => 'Main Stage',
        ),
        'air' => array(
            'ro' => 'Air Stage',
            'en' => 'Air Stage',
        ),
        'water' => array(
            'ro' => 'Water Stage',
            'en' => 'Water Stage',
        ),
        'earth' => array(
            'ro' => 'Earth Stage',
            'en' => 'Earth Stage',
        ),
        'fire' => array(
            'ro' => 'Fire Stage',
            'en' => 'Fire Stage',
        ),
        'art-bus' => array(
            'ro' => 'Codru Art Bus',
            'en' => 'Codru Art Bus',
        ),
    );
}

function codrufestival_normalize_artist_stage($stage) {
    $stage = sanitize_key((string) $stage);

    if ($stage === '') {
        return '';
    }

    $allowed_stages = array_keys(codrufestival_get_artist_stage_labels());

    if (!in_array($stage, $allowed_stages, true)) {
        return '';
    }

    return $stage;
}

function codrufestival_get_artist_stage_label($stage) {
    $stage = codrufestival_normalize_artist_stage($stage);

    if ($stage === '') {
        return '';
    }

    $language = function_exists('get_current_language_code') ? get_current_language_code() : 'ro';
    if ($language !== 'en') {
        $language = 'ro';
    }

    $stage_labels = codrufestival_get_artist_stage_labels();

    return $stage_labels[$stage][$language] ?? $stage_labels[$stage]['ro'] ?? '';
}

function codrufestival_get_artist_stage_filters() {
    $language = function_exists('get_current_language_code') ? get_current_language_code() : 'ro';
    if ($language !== 'en') {
        $language = 'ro';
    }

    $stage_labels = codrufestival_get_artist_stage_labels();
    $filters = array(
        array(
            'id' => 'all',
            'label' => function_exists('get_multilingual_text')
                ? get_multilingual_text('Toate scenele', 'All stages', 'ro')
                : ($language === 'en' ? 'All stages' : 'Toate scenele'),
        ),
    );

    foreach (array('main', 'air', 'water', 'earth', 'fire', 'art-bus') as $stage_key) {
        $filters[] = array(
            'id' => $stage_key,
            'label' => $stage_labels[$stage_key][$language] ?? $stage_labels[$stage_key]['ro'],
        );
    }

    return $filters;
}

function codrufestival_normalize_artist_stages($stages, $fallback_stage = '') {
    if (!is_array($stages)) {
        $stages = array();
    }

    $normalized_stages = array();

    foreach ($stages as $stage) {
        $stage = codrufestival_normalize_artist_stage($stage);

        if ($stage !== '') {
            $normalized_stages[] = $stage;
        }
    }

    if (empty($normalized_stages)) {
        $fallback_stage = codrufestival_normalize_artist_stage($fallback_stage);

        if ($fallback_stage !== '') {
            $normalized_stages[] = $fallback_stage;
        }
    }

    return array_values(array_unique($normalized_stages));
}

function codrufestival_normalize_artist_schedule_by_day($schedule_by_day) {
    if (!is_array($schedule_by_day)) {
        return array();
    }

    $normalized = array();

    foreach ($schedule_by_day as $day_key => $schedule) {
        $day_key = sanitize_key((string) $day_key);
        $schedule = trim((string) $schedule);

        if ($day_key === '' || $schedule === '') {
            continue;
        }

        $normalized[$day_key] = $schedule;
    }

    return $normalized;
}

function codrufestival_normalize_artist_stage_by_day($stage_by_day) {
    if (!is_array($stage_by_day)) {
        return array();
    }

    $normalized = array();

    foreach ($stage_by_day as $day_key => $stage) {
        $day_key = sanitize_key((string) $day_key);
        $stage = codrufestival_normalize_artist_stage($stage);

        if ($day_key === '' || $stage === '') {
            continue;
        }

        $normalized[$day_key] = $stage;
    }

    return $normalized;
}

function codrufestival_get_artist_stage_labels_by_day($stage_by_day) {
    $labels_by_day = array();

    foreach (codrufestival_normalize_artist_stage_by_day($stage_by_day) as $day_key => $stage) {
        $label = codrufestival_get_artist_stage_label($stage);

        if ($label !== '') {
            $labels_by_day[$day_key] = $label;
        }
    }

    return $labels_by_day;
}

function codrufestival_strip_artist_name_subtitle($name) {
    $name = preg_replace('/\s*<br\s*\/?>\s*<small>[\s\S]*?<\/small>/i', '', (string) $name);

    return trim($name);
}

function codrufestival_get_artist_day_labels_by_day($days) {
    $days = codrufestival_normalize_artist_performance_days($days);
    $label_map = codrufestival_get_artist_performance_day_label_map();
    $labels_by_day = array();

    foreach ($days as $day_key) {
        if (!empty($label_map[$day_key])) {
            $labels_by_day[$day_key] = $label_map[$day_key];
        }
    }

    return $labels_by_day;
}

function codrufestival_normalize_artist_day_guests($day_guests) {
    if (!is_array($day_guests)) {
        return array();
    }

    $normalized = array();

    foreach ($day_guests as $day_key => $guest_label) {
        $day_key = strtolower(trim((string) $day_key));
        $guest_label = trim((string) $guest_label);

        if ($day_key === '' || $guest_label === '') {
            continue;
        }

        $normalized[$day_key] = $guest_label;
    }

    return $normalized;
}

function codrufestival_get_artists_from_json() {
    static $artists = null;

    if ($artists !== null) {
        return $artists;
    }

    $artists = array();
    $artists_json_path = get_stylesheet_directory() . '/data/artists.json';

    if (!file_exists($artists_json_path)) {
        return $artists;
    }

    $artists_json = file_get_contents($artists_json_path);
    $artists_payload = json_decode($artists_json, true);

    if (json_last_error() !== JSON_ERROR_NONE || empty($artists_payload['artists']) || !is_array($artists_payload['artists'])) {
        return $artists;
    }

    $artists = $artists_payload['artists'];
    return $artists;
}

function codrufestival_get_artists_grouped_by_level() {
    $artists_by_level = array_fill_keys(array_keys(codrufestival_get_artist_level_labels()), array());

    foreach (codrufestival_get_artists_from_json() as $artist) {
        if (empty($artist['name'])) {
            continue;
        }

        $level_key = codrufestival_normalize_artist_level_key($artist['level'] ?? 'level3');
        if (!array_key_exists($level_key, $artists_by_level)) {
            $level_key = 'level3';
        }

        $artists_by_level[$level_key][] = $artist;
    }

    return $artists_by_level;
}

function codrufestival_resolve_artist_image_url($artist) {
    $image = trim((string) (!empty($artist['image_override']) ? $artist['image_override'] : ($artist['image'] ?? '')));

    if ($image === '') {
        return '';
    }

    if (preg_match('#^(?:https?:)?//#i', $image) || strpos($image, '/') === 0 || strpos($image, 'data:') === 0) {
        return $image;
    }

    return trailingslashit(get_stylesheet_directory_uri()) . ltrim($image, '/');
}

function codrufestival_build_artist_card_from_json($artist) {
    if (empty($artist['name'])) {
        return null;
    }

    $artist_levels = codrufestival_get_artist_level_labels();
    $level_key = codrufestival_normalize_artist_level_key($artist['level'] ?? 'level3');
    if (!isset($artist_levels[$level_key])) {
        $level_key = 'level3';
    }

    $artist_image = codrufestival_resolve_artist_image_url($artist);
    $spotify_id = $artist['spotify_id'] ?? '';
    $spotify_url = !empty($artist['spotify_url']) ? $artist['spotify_url'] : ($spotify_id ? "https://open.spotify.com/artist/{$spotify_id}" : '');
    $spotify_embed_url = !empty($artist['spotify_embed_url']) ? $artist['spotify_embed_url'] : ($spotify_id ? "https://open.spotify.com/embed/artist/{$spotify_id}?utm_source=generator" : '');
    $genres = isset($artist['genres']) && is_array($artist['genres']) ? $artist['genres'] : array();
    $socials = isset($artist['socials']) && is_array($artist['socials']) ? $artist['socials'] : array();

    if ($spotify_url && empty($socials['spotify'])) {
        $socials['spotify'] = $spotify_url;
    }

    $expandable = !empty($spotify_url) || !empty($socials['spotify']);
    $days = codrufestival_normalize_artist_performance_days($artist['days'] ?? array());
    $day_label = $artist['day_label'] ?? $artist['dayLabel'] ?? $artist['day'] ?? '';

    if ($day_label === '' && !empty($days)) {
        $day_label = codrufestival_format_artist_performance_day_label($days);
    }

    $base_title = codrufestival_strip_artist_name_subtitle($artist['name']);
    $day_guests = codrufestival_normalize_artist_day_guests($artist['day_guests'] ?? array());
    $stage_key = codrufestival_normalize_artist_stage($artist['stage'] ?? '');
    $stages = codrufestival_normalize_artist_stages($artist['stages'] ?? array(), $stage_key);
    $schedule_by_day = codrufestival_normalize_artist_schedule_by_day($artist['schedule_by_day'] ?? array());
    $stage_by_day = codrufestival_normalize_artist_stage_by_day($artist['stage_by_day'] ?? array());
    $stage_labels_by_day = codrufestival_get_artist_stage_labels_by_day($stage_by_day);

    return array(
        'id' => $artist['id'] ?? sanitize_title($artist['name']),
        'title' => $base_title,
        'baseTitle' => $base_title,
        'image' => $artist_image,
        'level' => $artist_levels[$level_key] ?? '',
        'days' => $days,
        'day' => $day_label,
        'dayLabel' => $day_label,
        'dayLabelByDay' => codrufestival_get_artist_day_labels_by_day($days),
        'dayGuests' => $day_guests,
        'stage' => $stage_key,
        'stages' => $stages,
        'stageLabel' => codrufestival_get_artist_stage_label($stage_key),
        'stageByDay' => $stage_by_day,
        'stageLabelByDay' => $stage_labels_by_day,
        'schedule' => $artist['schedule'] ?? '',
        'scheduleByDay' => $schedule_by_day,
        'details' => $artist['description'] ?? $artist['details'] ?? (!empty($genres) ? implode(', ', $genres) : ''),
        'link' => $spotify_url,
        'spotifyUrl' => $spotify_url,
        'spotifyEmbedUrl' => $spotify_embed_url,
        'socials' => $socials,
        'genres' => $genres,
        'followers' => $artist['followers'] ?? null,
        'popularity' => $artist['popularity'] ?? null,
        'expandable' => $expandable,
    );
}

function codrufestival_get_lineup_headliner_level_keys() {
    return array('level1', 'level2');
}

function codrufestival_render_lineup_artists_row($artists, $level_class, $wrapper_class = '') {
    if (empty($artists)) {
        return;
    }

    $allowed_name_html = array(
        'br' => array(),
        'small' => array(),
    );
    $last_key = array_key_last($artists);
    $class_names = trim($level_class . ' ' . $wrapper_class);

    echo '<div class="' . esc_attr($class_names) . '">';

    foreach ($artists as $key => $artist) {
        $artist_name = $artist['name'] ?? '';
        $artist_name_class = stripos($artist_name, '<small') !== false ? ' has-small-text' : '';

        echo '<div class="artists-name">';
        echo '<h4 class="m-0 pb-0' . esc_attr($artist_name_class) . '" style="color: var(--artist-level-color-secondary);">';
        echo wp_kses($artist_name, $allowed_name_html);
        echo '</h4>';
        echo '</div>';

        if ($key !== $last_key) {
            echo '<div class="artists-bullet"><span style="margin-left: 5px; margin-right: 5px;">&bull;</span></div>';
        }
    }

    echo '</div>';
}

function codrufestival_render_lineup_levels($grouped_artists, $artist_levels) {
    $headliner_level_keys = codrufestival_get_lineup_headliner_level_keys();
    $has_headliners = false;

    foreach ($headliner_level_keys as $headliner_level_key) {
        if (!empty($grouped_artists[$headliner_level_key])) {
            $has_headliners = true;
            break;
        }
    }

    if ($has_headliners) {
        echo '<div class="artists-headliners pt-3 pb-3">';

        foreach ($headliner_level_keys as $headliner_level_key) {
            if (empty($grouped_artists[$headliner_level_key])) {
                continue;
            }

            $level_class = $artist_levels[$headliner_level_key]['class'] ?? 'artistsLevel3';
            codrufestival_render_lineup_artists_row($grouped_artists[$headliner_level_key], $level_class, 'artists-headliners__row');
        }

        echo '</div>';
    }

    foreach ($artist_levels as $level_key => $level_info) {
        if (in_array($level_key, $headliner_level_keys, true)) {
            continue;
        }

        if (empty($grouped_artists[$level_key])) {
            continue;
        }

        codrufestival_render_lineup_artists_row($grouped_artists[$level_key], $level_info['class'], 'pt-3 pb-3');
    }
}

function display_artists_by_level($level_key, $exclude_post_id = null, $language_category = '', $special_category = '') {
    $level_key = codrufestival_normalize_artist_level_key($level_key);
    $artists_by_level = codrufestival_get_artists_grouped_by_level();
    $artists = $artists_by_level[$level_key] ?? array();
    $level_class = 'artistsLevel' . preg_replace('/^level/', '', $level_key);

    codrufestival_render_lineup_artists_row($artists, $level_class);
}


function get_language_shortcode() {
    return apply_filters( 'wpml_current_language', null );
}
add_shortcode( 'language', 'get_language_shortcode' );

add_action('rest_api_init', function () {
    register_rest_route('custom/v1', '/homepage', [
        'methods'  => 'GET',
        'callback' => function () {
            $front_page_id = get_option('page_on_front');
            return get_post($front_page_id);
        },
    ]);
});

add_action('rest_api_init', function () {
    register_rest_route('custom/v1', '/options', [
        'methods'  => 'GET',
        'callback' => 'get_filtered_acf_options',
    ]);
});

function get_filtered_acf_options( $request ) {
    // Retrieve all options set in ACF from the options page.
    $options = get_fields('option');

    // Check for a query parameter, for example, 'group' or 'field'
    $field = $request->get_param('field');
    if ($field) {
        if ( isset($options[$field]) ) {
            return $options[$field];
        } else {
            return new WP_Error('no_field', 'The specified options field was not found.', ['status' => 404]);
        }
    }

    // If no specific field is requested, return all options.
    return $options;
}

if (!function_exists('get_current_language_code')) {
    function get_current_language_code() {
        // WPML sets this constant
        if (defined('ICL_LANGUAGE_CODE')) {
            return ICL_LANGUAGE_CODE;
        }
        // Fallback for Polylang or other plugins
        if (function_exists('pll_current_language')) {
            return pll_current_language();
        }
        // Default to 'en' if not set
        return 'en';
    }
}


/**
 * Multilingual Text Function
 * Returns the appropriate text based on current language
 * 
 * @param string $ro_text Romanian text
 * @param string $en_text English text
 * @param string $fallback_lang Fallback language if current language is not supported
 * @return string
 */
function get_multilingual_text($ro_text, $en_text, $fallback_lang = 'ro') {
    // Check if WPML is active
    if (function_exists('icl_get_current_language')) {
        $current_lang = icl_get_current_language();
    } elseif (function_exists('pll_current_language')) {
        $current_lang = call_user_func('pll_current_language');
    } else {
        // Fallback to WordPress locale
        $current_lang = get_locale();
        if (strpos($current_lang, 'en') === 0) {
            $current_lang = 'en';
        } else {
            $current_lang = 'ro';
        }
    }
    
    // Return appropriate text based on language
    switch ($current_lang) {
        case 'en':
        case 'en_US':
        case 'en_GB':
            return $en_text;
        case 'ro':
        case 'ro_RO':
        default:
            return $ro_text;
    }
}

/**
 * Echo version of get_multilingual_text
 * 
 * @param string $ro_text Romanian text
 * @param string $en_text English text
 * @param string $fallback_lang Fallback language
 */
function the_multilingual_text($ro_text, $en_text, $fallback_lang = 'ro') {
    echo get_multilingual_text($ro_text, $en_text, $fallback_lang);
}

/**
 * Get multilingual text with HTML support
 * 
 * @param string $ro_text Romanian text (can include HTML)
 * @param string $en_text English text (can include HTML)
 * @param string $fallback_lang Fallback language
 * @return string
 */
function get_multilingual_html($ro_text, $en_text, $fallback_lang = 'ro') {
    return get_multilingual_text($ro_text, $en_text, $fallback_lang);
}

/**
 * Echo version of get_multilingual_html
 * 
 * @param string $ro_text Romanian text (can include HTML)
 * @param string $en_text English text (can include HTML)
 * @param string $fallback_lang Fallback language
 */
function the_multilingual_html($ro_text, $en_text, $fallback_lang = 'ro') {
    echo get_multilingual_html($ro_text, $en_text, $fallback_lang);
}

if (defined('WP_CLI') && WP_CLI && class_exists('WP_CLI')) {
    call_user_func(array('WP_CLI', 'add_command'), 'codru cleanup-unused-acf-groups', function ($args, $assoc_args) {
        $wp_cli = function ($method) {
            $params = array_slice(func_get_args(), 1);
            call_user_func_array(array('WP_CLI', $method), $params);
        };

        $titles = array(
            'Ora artist',
            'Partner Values',
            'Post Extras',
            'Newsletter',
            'Headliners Swiper',
            'Festival Gallery',
            'Display Lineup',
            'Countdown',
            'Program',
            'Ticket Button',
        );

        $delete = isset($assoc_args['delete']);
        $groups = get_posts(array(
            'post_type' => 'acf-field-group',
            'post_status' => array('publish', 'acf-disabled', 'draft', 'private', 'pending', 'trash'),
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ));

        $matches = array();
        foreach ($groups as $group) {
            if (in_array($group->post_title, $titles, true)) {
                $matches[] = $group;
            }
        }

        $wp_cli('line', $delete ? 'DELETE MODE' : 'DRY RUN');
        $wp_cli('line', sprintf('Found %d matching ACF field groups.', count($matches)));

        if (!$matches) {
            $wp_cli('success', 'No matching ACF field groups found.');
            return;
        }

        if ($delete && !function_exists('acf_delete_field_group')) {
            $wp_cli('error', 'ACF is not loaded, so acf_delete_field_group() is unavailable.');
        }

        $deleted = 0;
        foreach ($matches as $group) {
            $message = sprintf('%d | %s | %s', $group->ID, $group->post_status, $group->post_title);

            if ($delete) {
                if (acf_delete_field_group($group->ID)) {
                    $deleted++;
                    $wp_cli('log', $message . ' | deleted');
                } else {
                    $wp_cli('warning', $message . ' | failed');
                }
                continue;
            }

            $wp_cli('line', $message);
        }

        if ($delete) {
            $wp_cli('success', sprintf('Deleted %d ACF field groups.', $deleted));
        } else {
            $wp_cli('success', 'Dry run complete. Re-run with --delete to delete these groups.');
        }
    });
}

/**
 * Pages without a share image of their own (Yoast setting, featured image, …) fall back to the CODRU 7 share images:
 * the 1200x630 landscape card first (Facebook, LinkedIn, X), then the 640x640 square one (WhatsApp, iMessage).
 * Runs after Yoast and any page-specific images, so it never adds images to a page that has its own.
 */
function codrufestival_default_share_image($images)
{
    if (is_object($images) && method_exists($images, 'has_images') && !$images->has_images()) {
        $base = get_template_directory_uri() . '/images/codru7/';
        $images->add_image(array(
            'url'    => $base . 'codru7-social-share.png',
            'width'  => 1200,
            'height' => 630,
            'type'   => 'image/png',
            'alt'    => 'CODRU 7 Festival',
        ));
        $images->add_image(array(
            'url'    => $base . 'codru7-social-share-square.png',
            'width'  => 640,
            'height' => 640,
            'type'   => 'image/png',
            'alt'    => 'CODRU 7 Festival',
        ));
    }

    return $images;
}

add_filter('wpseo_add_opengraph_additional_images', 'codrufestival_default_share_image', 20);
