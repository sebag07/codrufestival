<?php
/**
 * Template Name: Careers
 */

$departments = codrufestival_careers_openings_by_department();
$show_departments = count($departments) > 1;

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
            <?php if ($show_departments) : ?>
                <h2 class="codru-careers__department-title">Open Seeds</h2>
            <?php endif; ?>
            <?php foreach ($departments as $department) : ?>
                <section class="codru-careers__department">
                    <?php if ($show_departments) : ?>
                        <h3 class="codru-careers__department-title"><?php echo esc_html($department['name']); ?></h3>
                    <?php else : ?>
                        <h2 class="codru-careers__department-title">Open Seeds</h2>
                    <?php endif; ?>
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
                                    <svg class="codru-careers__job-arrow" viewBox="4 4 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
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
