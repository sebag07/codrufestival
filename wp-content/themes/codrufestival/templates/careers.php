<?php
/**
 * Template Name: Careers
 */

$departments = codrufestival_careers_openings_by_department();

get_header();
?>

<div class="codru-careers">
    <div class="codru-careers__wrap">
        <header class="codru-careers__intro">
            <h1 class="codru-careers__title"><?php echo esc_html(get_the_title()); ?></h1>
            <?php if (trim((string) get_post_field('post_content')) !== '') : ?>
                <div class="codru-careers__lede"><?php the_content(); ?></div>
            <?php endif; ?>
        </header>

        <?php if ($departments) : ?>
            <?php foreach ($departments as $department) : ?>
                <section class="codru-careers__department">
                    <h2 class="codru-careers__department-title"><?php echo esc_html($department['name']); ?></h2>
                    <ul class="codru-careers__jobs">
                        <?php foreach ($department['jobs'] as $job) : ?>
                            <?php $job_meta = codrufestival_careers_job_meta($job->ID); ?>
                            <li>
                                <a class="codru-careers__job" href="<?php echo esc_url(get_permalink($job)); ?>">
                                    <span class="codru-careers__job-text">
                                        <span class="codru-careers__job-title"><?php echo esc_html(get_the_title($job)); ?></span>
                                        <?php if ($job_meta) : ?>
                                            <span class="codru-careers__job-meta"><?php echo esc_html(implode(' · ', $job_meta)); ?></span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="codru-careers__job-arrow" aria-hidden="true">→</span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endforeach; ?>
        <?php else : ?>
            <p class="codru-careers__empty">
                <?php echo esc_html(get_multilingual_text('Momentan nu avem poziții deschise. Revino în curând.', 'We have no open positions right now. Check back soon.')); ?>
            </p>
        <?php endif; ?>
    </div>
</div>

<?php get_footer(); ?>
