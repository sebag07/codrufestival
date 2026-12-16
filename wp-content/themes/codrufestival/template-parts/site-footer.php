<?php
/**
 * The bottom of every page: the CODRU 7 and TEG logos at the same height, the contact and social links, the legal links.
 */

$images = get_template_directory_uri() . '/images';
$contacts = array(
    array('mailto:office@codrufestival.ro', 'mail.svg', 'office@codrufestival.ro'),
    array('mailto:press@codrufestival.ro', 'camera.svg', 'press@codrufestival.ro'),
    array('https://maps.app.goo.gl/Z8uxQmHi1Hsv644V9', 'map-pin.svg', 'Pădurea Verde, Timișoara'),
);
?>

<div class="codru-footer">
    <div class="codru-footer__wrap">
        <div class="codru-footer__logos">
            <a class="codru-footer__codru" href="<?php echo esc_url(apply_filters('wpml_home_url', home_url('/'))); ?>">
                <img src="<?php echo esc_url($images . '/codru7/codru7-logo-black.svg'); ?>" width="886" height="257" alt="CODRU 7 Festival">
            </a>
            <img class="codru-footer__teg" src="<?php echo esc_url($images . '/logoteg.png'); ?>" width="4167" height="1787" alt="TEG The Entertainment Group" loading="lazy">
        </div>

        <div class="codru-footer__contact">
            <ul class="codru-footer__links">
                <?php foreach ($contacts as list($url, $icon, $label)) : ?>
                    <li>
                        <a href="<?php echo esc_url($url); ?>"<?php echo strpos($url, 'http') === 0 ? ' target="_blank" rel="noopener"' : ''; ?>>
                            <img src="<?php echo esc_url($images . '/' . $icon); ?>" width="24" height="24" alt="">
                            <?php echo esc_html($label); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php codrufestival_render_social_links(array('class' => 'codru-footer__socials')); ?>
        </div>

        <ul class="codru-footer__legal">
            <?php foreach ((array) get_menu_with_children('footerMenu') as $item) : ?>
                <li><a href="<?php echo esc_url($item->url); ?>" target="_blank"><?php echo esc_html($item->title); ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
