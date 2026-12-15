<?php

get_header();

while (have_posts()) :
    the_post();

    $job_id = get_the_ID();
    $departments = get_the_terms($job_id, CODRUFESTIVAL_JOB_DEPARTMENT_TAXONOMY);
    $has_focus = function_exists('get_field') && trim((string) get_field('job_focus', $job_id)) !== '';
    $job_meta = array_merge(
        is_array($departments) && !$has_focus ? wp_list_pluck($departments, 'name') : array(),
        codrufestival_careers_job_meta($job_id)
    );
    ?>

    <div class="codru-careers">
        <div class="codru-careers__wrap">
            <a class="codru-careers__back" href="<?php echo esc_url(codrufestival_careers_page_url()); ?>">
                <svg class="codru-careers__back-icon" viewBox="4 4 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                <span><?php echo esc_html(get_multilingual_text('Toate pozițiile', 'All openings')); ?></span>
            </a>

            <header class="codru-careers__intro">
                <h1 class="codru-careers__title"><?php the_title(); ?></h1>
                <?php if ($job_meta) : ?>
                    <p class="codru-careers__job-meta"><?php echo esc_html(implode(' · ', $job_meta)); ?></p>
                <?php endif; ?>
            </header>

            <div class="codru-careers__description"><?php the_content(); ?></div>

            <section class="codru-careers__apply" id="aplica">
                <h2 class="codru-careers__department-title"><?php echo esc_html(get_multilingual_text('Aplică pentru această poziție', 'Apply for this position')); ?></h2>
                <?php codrufestival_react_island('JobApplicationForm', codrufestival_careers_form_props($job_id)); ?>
            </section>
        </div>
    </div>

    <?php
endwhile;

get_footer();
