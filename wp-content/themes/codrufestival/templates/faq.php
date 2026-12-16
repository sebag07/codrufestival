<?php /*  Template Name: FAQ  */

/**
 * One neon block per category, styled in the FAQ section of assets/css/afis.css. Categories and questions come from
 * Options > FAQ, per language. With a single category its name is not shown.
 */

$categories = array();
foreach ((array) get_field('faq_repeater_parent', 'options') as $category) {
    if (!empty($category['faq_repeater'])) {
        $categories[] = $category;
    }
}

$several = count($categories) > 1;
$question_tag = $several ? 'h3' : 'h2';
$number = 0;

$plain_text = function ($html) {
    return mb_strtolower(trim(preg_replace('/\s+/u', ' ', html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES, 'UTF-8'))));
};

/** Some answers start with the question again, as a heading. */
$without_repeated_question = function ($answer, $question) use ($plain_text) {
    if (preg_match('/^\s*<h([1-6])\b[^>]*>(.*?)<\/h\1>/is', $answer, $heading) && $plain_text($heading[2]) === $plain_text($question)) {
        return substr($answer, strlen($heading[0]));
    }

    return $answer;
};

get_header();
?>
<style>
    html {
        scroll-padding-top: 104px; /* the fixed header is 80px tall */
    }
</style>
<div class="container-fluid single-page header-padding">
    <h1 id="faqTitle" class="text-center faqTitle"><?php echo get_the_title(); ?></h1>
    <div class="container intrebari<?php echo $several ? '' : ' intrebari--una'; ?>">
        <div class="intrebari__blocuri">
            <?php foreach ($categories as $category) : ?>
                <?php // The anchor of a category is its name in lower case, without spaces: /faq/#lafestival ?>
                <section class="intrebari__bloc" id="<?php echo esc_attr(preg_replace('/\s+/u', '', $plain_text($category['faq_parent_title']))); ?>">
                    <?php if ($several) : ?>
                        <div class="intrebari__cap"><h2 class="intrebari__categorie"><?php echo $category['faq_parent_title']; ?></h2></div>
                    <?php endif; ?>
                    <div class="intrebari__lista">
                        <?php foreach ($category['faq_repeater'] as $question) : $number++; ?>
                            <div class="intrebari__item">
                                <<?php echo $question_tag; ?> class="intrebari__intrebare">
                                    <button type="button" id="intrebare-<?php echo $number; ?>" aria-expanded="false" aria-controls="raspuns-<?php echo $number; ?>">
                                        <span><?php echo $question['question']; ?></span>
                                        <span class="intrebari__semn" aria-hidden="true"></span>
                                    </button>
                                </<?php echo $question_tag; ?>>
                                <div class="intrebari__raspuns" id="raspuns-<?php echo $number; ?>">
                                    <div>
                                        <div class="intrebari__continut"><?php echo $without_repeated_question($question['answer'], $question['question']); ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<script>
document.querySelector('.intrebari').addEventListener('click', function (event) {
    var button = event.target.closest('.intrebari__intrebare button');
    if (button) {
        button.setAttribute('aria-expanded', button.getAttribute('aria-expanded') === 'true' ? 'false' : 'true');
    }
});
</script>

<?php get_footer(); ?>
