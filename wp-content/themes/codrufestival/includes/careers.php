<?php

declare(strict_types=1);

const CODRUFESTIVAL_JOB_POST_TYPE = 'job_opening';
const CODRUFESTIVAL_JOB_DEPARTMENT_TAXONOMY = 'job_department';
const CODRUFESTIVAL_CAREERS_TEMPLATE = 'templates/careers.php';
// The listing page, in both languages, and the start of every job URL. After changing it, raise the version below.
const CODRUFESTIVAL_CAREERS_SLUG = 'jobs';
const CODRUFESTIVAL_CAREERS_OLD_SLUGS = array('cariere', 'careers');
const CODRUFESTIVAL_CAREERS_REWRITE_VERSION = '2';
const CODRUFESTIVAL_CAREERS_NAMESPACE = 'codrufestival/v1';
const CODRUFESTIVAL_CAREERS_ROUTE = '/careers/apply';
// Brevo documents a 4 MB limit per attachment for transactional email.
const CODRUFESTIVAL_CAREERS_CV_MAX_BYTES = 4 * 1024 * 1024;
const CODRUFESTIVAL_CAREERS_CV_MIMES = array(
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
);
const CODRUFESTIVAL_CAREERS_QUESTION_TYPES = array('text', 'textarea', 'select', 'radio', 'checkboxes');
const CODRUFESTIVAL_CAREERS_CHOICE_TYPES = array('select', 'radio', 'checkboxes');
const CODRUFESTIVAL_CAREERS_MAX_SOCIAL_LINKS = 5;
const CODRUFESTIVAL_CAREERS_RATE_LIMIT = 10;

function codrufestival_careers_register_content_types(): void
{
    register_post_type(CODRUFESTIVAL_JOB_POST_TYPE, array(
        'labels' => array(
            'name' => 'Jobs',
            'singular_name' => 'Job',
            'add_new_item' => 'Add New Job',
            'edit_item' => 'Edit Job',
            'new_item' => 'New Job',
            'view_item' => 'View Job',
            'search_items' => 'Search Jobs',
            'not_found' => 'No jobs found',
            'all_items' => 'All Jobs',
        ),
        'public' => true,
        'has_archive' => false,
        'menu_icon' => 'dashicons-id-alt',
        'menu_position' => 25,
        'supports' => array('title', 'editor'),
        'rewrite' => array(
            'slug' => CODRUFESTIVAL_CAREERS_SLUG,
            'with_front' => false,
        ),
    ));

    register_taxonomy(CODRUFESTIVAL_JOB_DEPARTMENT_TAXONOMY, CODRUFESTIVAL_JOB_POST_TYPE, array(
        'labels' => array(
            'name' => 'Departments',
            'singular_name' => 'Department',
            'add_new_item' => 'Add New Department',
            'edit_item' => 'Edit Department',
            'search_items' => 'Search Departments',
            'not_found' => 'No departments found',
            'all_items' => 'All Departments',
        ),
        'public' => false,
        'show_ui' => true,
        'show_admin_column' => true,
        'show_in_quick_edit' => true,
        'hierarchical' => true,
        'rewrite' => false,
    ));
}

add_action('init', 'codrufestival_careers_register_content_types');

/**
 * Deploys only pull files, so the listing pages' slug and the rewrite rules for the job URLs must refresh themselves.
 */
function codrufestival_careers_refresh_rewrite_rules(): void
{
    if (get_option('codrufestival_careers_rewrite_version') === CODRUFESTIVAL_CAREERS_REWRITE_VERSION) {
        return;
    }

    codrufestival_careers_rename_listing_pages();
    flush_rewrite_rules(false);

    // Yoast stores each URL, and would keep the old ones in canonical links and sitemaps.
    if (function_exists('YoastSEO')) {
        YoastSEO()->helpers->indexable->reset_permalink_indexables('post', CODRUFESTIVAL_JOB_POST_TYPE);
        YoastSEO()->helpers->indexable->reset_permalink_indexables('post', 'page');
    }

    update_option('codrufestival_careers_rewrite_version', CODRUFESTIVAL_CAREERS_REWRITE_VERSION);
}

add_action('init', 'codrufestival_careers_refresh_rewrite_rules', 20);

/**
 * Written straight to the table: WordPress would turn the second language's slug into "jobs-2", while WPML tells the
 * two pages apart by language.
 */
function codrufestival_careers_rename_listing_pages(): void
{
    global $wpdb;

    $page_ids = get_posts(array(
        'post_type' => 'page',
        'post_status' => 'any',
        'numberposts' => -1,
        'fields' => 'ids',
        'meta_key' => '_wp_page_template',
        'meta_value' => CODRUFESTIVAL_CAREERS_TEMPLATE,
        'suppress_filters' => true,
    ));

    foreach ($page_ids as $page_id) {
        $wpdb->update($wpdb->posts, array('post_name' => CODRUFESTIVAL_CAREERS_SLUG), array('ID' => $page_id));
        clean_post_cache($page_id);
    }
}

/** Job ads are shared, so links from before the slug changed keep working: /en/careers/ goes to /en/jobs/. */
function codrufestival_careers_redirect_old_urls(): void
{
    $path = (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $old_slugs = implode('|', CODRUFESTIVAL_CAREERS_OLD_SLUGS);

    if (!preg_match('#^(/(?:en/)?)(?:' . $old_slugs . ')(/.*)?$#', $path, $parts)) {
        return;
    }

    $query = (string) wp_parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
    $url = $parts[1] . CODRUFESTIVAL_CAREERS_SLUG . trailingslashit($parts[2] ?? '/') . ($query !== '' ? '?' . $query : '');

    wp_safe_redirect($url, 301);
    exit;
}

add_action('template_redirect', 'codrufestival_careers_redirect_old_urls', 1);

function codrufestival_careers_enqueue_form_script(): void
{
    $asset = get_template_directory() . '/assets/react-islands/dist/careers-form.js';

    if (!is_singular(CODRUFESTIVAL_JOB_POST_TYPE) || !file_exists($asset)) {
        return;
    }

    wp_enqueue_script(
        'codrufestival-careers-form',
        get_template_directory_uri() . '/assets/react-islands/dist/careers-form.js',
        array('codrufestival-react-islands'),
        (string) filemtime($asset),
        true
    );
}

add_action('wp_enqueue_scripts', 'codrufestival_careers_enqueue_form_script', 20);

function codrufestival_careers_page_url(): string
{
    $pages = get_posts(array(
        'post_type' => 'page',
        'post_status' => 'publish',
        'numberposts' => 1,
        'fields' => 'ids',
        'meta_key' => '_wp_page_template',
        'meta_value' => CODRUFESTIVAL_CAREERS_TEMPLATE,
        'suppress_filters' => false,
    ));

    return $pages ? (string) get_permalink((int) $pages[0]) : home_url('/' . CODRUFESTIVAL_CAREERS_SLUG . '/');
}

/**
 * Departments without open jobs are left out. Jobs without a department are grouped last.
 *
 * @return list<array{name:string,jobs:list<WP_Post>}>
 */
function codrufestival_careers_openings_by_department(): array
{
    $jobs = get_posts(array(
        'post_type' => CODRUFESTIVAL_JOB_POST_TYPE,
        'post_status' => 'publish',
        'numberposts' => -1,
        'suppress_filters' => false,
    ));

    $departments = array();
    $unassigned = array();

    foreach ($jobs as $job) {
        $terms = get_the_terms($job, CODRUFESTIVAL_JOB_DEPARTMENT_TAXONOMY);

        if (!is_array($terms) || !$terms) {
            $unassigned[] = $job;
            continue;
        }

        foreach ($terms as $term) {
            $departments[$term->term_id]['name'] = $term->name;
            $departments[$term->term_id]['jobs'][] = $job;
        }
    }

    usort($departments, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));

    if ($unassigned) {
        $departments[] = array(
            'name' => get_multilingual_text('Alte poziții', 'Other openings'),
            'jobs' => $unassigned,
        );
    }

    return $departments;
}

/**
 * @return list<string>
 */
function codrufestival_careers_job_meta(int $job_id): array
{
    if (!function_exists('get_field')) {
        return array();
    }

    return array_values(array_filter(array(
        trim((string) get_field('job_focus', $job_id)),
        trim((string) get_field('job_location', $job_id)),
        trim((string) get_field('job_employment_type', $job_id)),
    )));
}

/**
 * @return list<array{id:string,label:string,type:string,required:bool,options:list<string>}>
 */
function codrufestival_careers_questions(int $job_id): array
{
    $rows = function_exists('get_field') ? get_field('application_questions', $job_id) : null;

    if (!is_array($rows)) {
        return array();
    }

    $questions = array();

    foreach (array_values($rows) as $index => $row) {
        $label = trim((string) ($row['question_label'] ?? ''));
        $type = (string) ($row['question_type'] ?? 'text');
        $options = codrufestival_careers_non_empty(array_map('trim', preg_split('/\R/', (string) ($row['question_options'] ?? ''))));
        $is_choice = in_array($type, CODRUFESTIVAL_CAREERS_CHOICE_TYPES, true);

        if ($label === '' || !in_array($type, CODRUFESTIVAL_CAREERS_QUESTION_TYPES, true) || ($is_choice && !$options)) {
            continue;
        }

        $questions[] = array(
            'id' => 'q' . $index,
            'label' => $label,
            'type' => $type,
            'required' => !empty($row['question_required']),
            'options' => $is_choice ? $options : array(),
        );
    }

    return $questions;
}

function codrufestival_careers_cv_max_bytes(): int
{
    return min(CODRUFESTIVAL_CAREERS_CV_MAX_BYTES, (int) wp_max_upload_size());
}

function codrufestival_careers_cv_max_mb_label(): string
{
    return rtrim(rtrim(number_format(codrufestival_careers_cv_max_bytes() / MB_IN_BYTES, 1, '.', ''), '0'), '.');
}

/**
 * @return array<string,string>
 */
function codrufestival_careers_messages(): array
{
    $max_mb = codrufestival_careers_cv_max_mb_label();

    return array(
        'required' => get_multilingual_text('Acest câmp este obligatoriu.', 'This field is required.'),
        'invalidEmail' => get_multilingual_text('Introdu o adresă de email validă.', 'Enter a valid email address.'),
        'invalidPhone' => get_multilingual_text('Introdu un număr de telefon valid.', 'Enter a valid phone number.'),
        'invalidChoice' => get_multilingual_text('Alege una dintre opțiunile disponibile.', 'Choose one of the available options.'),
        'invalidUrl' => get_multilingual_text('Introdu un link valid, de exemplu linkedin.com/in/numele-tau.', 'Enter a valid link, for example linkedin.com/in/your-name.'),
        'tooLong' => get_multilingual_text('Răspunsul este prea lung.', 'This answer is too long.'),
        'invalidFileType' => get_multilingual_text('Încarcă un fișier PDF, DOC sau DOCX.', 'Upload a PDF, DOC or DOCX file.'),
        'fileTooLarge' => sprintf(get_multilingual_text('Fișierul poate avea maximum %s MB.', 'The file can be up to %s MB.'), $max_mb),
        'consentRequired' => get_multilingual_text('Avem nevoie de acordul tău pentru a procesa aplicația.', 'We need your consent to process your application.'),
        'submitError' => get_multilingual_text(
            'Aplicația nu a putut fi trimisă. Verifică adresa de email și încearcă din nou.',
            'Your application could not be sent. Check your email address and try again.'
        ),
    );
}

/**
 * @return array<string,mixed>
 */
function codrufestival_careers_form_props(int $job_id): array
{
    $max_mb = codrufestival_careers_cv_max_mb_label();

    return array(
        'endpoint' => esc_url_raw(rest_url(CODRUFESTIVAL_CAREERS_NAMESPACE . CODRUFESTIVAL_CAREERS_ROUTE)),
        'jobId' => $job_id,
        'questions' => codrufestival_careers_questions($job_id),
        'maxFileSize' => codrufestival_careers_cv_max_bytes(),
        'allowedExtensions' => array_keys(CODRUFESTIVAL_CAREERS_CV_MIMES),
        'maxSocialLinks' => CODRUFESTIVAL_CAREERS_MAX_SOCIAL_LINKS,
        'privacyUrl' => (string) get_privacy_policy_url(),
        'copy' => codrufestival_careers_messages() + array(
            'nameLabel' => get_multilingual_text('Nume și prenume', 'Full name'),
            'emailLabel' => 'Email',
            'phoneLabel' => get_multilingual_text('Telefon', 'Phone'),
            'socialLabel' => get_multilingual_text('Linkuri sociale și portofoliu', 'Social links and portfolio'),
            'socialRowLabel' => 'Link',
            'socialRemoveLabel' => get_multilingual_text('Elimină linkul', 'Remove link'),
            'socialAddLabel' => get_multilingual_text('Adaugă alt link', 'Add another link'),
            'socialHint' => get_multilingual_text('LinkedIn, Instagram, portofoliu sau alt profil relevant.', 'LinkedIn, Instagram, a portfolio or another relevant profile.'),
            'cvLabel' => 'CV',
            'cvPickLabel' => get_multilingual_text('Încarcă CV-ul', 'Upload your CV'),
            'cvRemoveLabel' => get_multilingual_text('Elimină fișierul', 'Remove file'),
            'cvHint' => sprintf(get_multilingual_text('PDF, DOC sau DOCX, maximum %s MB.', 'PDF, DOC or DOCX, up to %s MB.'), $max_mb),
            'selectPlaceholder' => get_multilingual_text('Alege o opțiune', 'Choose an option'),
            'consentBefore' => get_multilingual_text(
                'Sunt de acord ca datele mele să fie prelucrate în vederea recrutării, conform ',
                'I agree to my data being processed for recruitment purposes, in line with the '
            ),
            'privacyLabel' => get_multilingual_text('Politicii de confidențialitate', 'Privacy Policy'),
            'consentAfter' => '.',
            'submitLabel' => 'Plant your seed',
            'submittingLabel' => get_multilingual_text('Se trimite…', 'Sending…'),
            'successTitle' => get_multilingual_text('Mulțumim!', 'Thank you!'),
            'successText' => get_multilingual_text(
                'Am primit aplicația ta. Te vom contacta dacă profilul tău se potrivește acestei poziții.',
                'We have received your application. We will get in touch if your profile is a match for this role.'
            ),
        ),
    );
}

function codrufestival_careers_string_param($value): string
{
    return is_string($value) ? trim($value) : '';
}

/**
 * @param list<string> $values
 * @return list<string>
 */
function codrufestival_careers_non_empty(array $values): array
{
    return array_values(array_filter($values, static fn(string $value): bool => $value !== ''));
}

/**
 * Applicants often paste links without the scheme. Returns an empty string for anything that isn't a web link.
 */
function codrufestival_careers_normalize_url(string $value): string
{
    if ($value === '' || mb_strlen($value) > 300) {
        return '';
    }

    $url = esc_url_raw(preg_match('#^https?://#i', $value) ? $value : 'https://' . $value, array('http', 'https'));
    $host = wp_parse_url($url, PHP_URL_HOST);

    return is_string($host) && strpos($host, '.') !== false ? $url : '';
}

/**
 * @return array{answers:list<array{label:string,value:string}>,errors:array<string,string>}
 */
function codrufestival_careers_validate_answers(int $job_id, $submitted, array $messages): array
{
    $submitted = is_array($submitted) ? $submitted : array();
    $answers = array();
    $errors = array();

    foreach (codrufestival_careers_questions($job_id) as $question) {
        $raw = $submitted[$question['id']] ?? '';
        $error_key = 'answers.' . $question['id'];

        if ($question['type'] === 'checkboxes') {
            $values = codrufestival_careers_non_empty(array_map('codrufestival_careers_string_param', (array) $raw));
        } else {
            $value = codrufestival_careers_string_param($raw);
            $values = $value === '' ? array() : array($value);
        }

        if (!$values) {
            if ($question['required']) {
                $errors[$error_key] = $messages['required'];
            }

            $answers[] = array('label' => $question['label'], 'value' => '');
            continue;
        }

        if ($question['options'] && array_diff($values, $question['options'])) {
            $errors[$error_key] = $messages['invalidChoice'];
            continue;
        }

        $max_length = $question['type'] === 'textarea' ? 5000 : 500;
        $joined = implode(', ', $values);

        if (mb_strlen($joined) > $max_length) {
            $errors[$error_key] = $messages['tooLong'];
            continue;
        }

        $answers[] = array(
            'label' => $question['label'],
            'value' => $question['type'] === 'textarea' ? sanitize_textarea_field($joined) : sanitize_text_field($joined),
        );
    }

    return array('answers' => $answers, 'errors' => $errors);
}

/**
 * @return string|null Key from codrufestival_careers_messages() when the file is rejected.
 */
function codrufestival_careers_cv_error($file): ?string
{
    if (!is_array($file) || !is_string($file['tmp_name'] ?? null) || !is_string($file['name'] ?? null)) {
        return 'required';
    }

    $upload_error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($upload_error === UPLOAD_ERR_NO_FILE) {
        return 'required';
    }

    if ($upload_error === UPLOAD_ERR_INI_SIZE || $upload_error === UPLOAD_ERR_FORM_SIZE) {
        return 'fileTooLarge';
    }

    if ($upload_error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'submitError';
    }

    if ((int) $file['size'] > codrufestival_careers_cv_max_bytes()) {
        return 'fileTooLarge';
    }

    $check = wp_check_filetype_and_ext($file['tmp_name'], $file['name'], CODRUFESTIVAL_CAREERS_CV_MIMES);

    return empty($check['ext']) ? 'invalidFileType' : null;
}

/**
 * One address for every language. get_field() would look for a separate English option, which is never
 * saved, and English applications would go to the site admin.
 */
function codrufestival_careers_recipient(): string
{
    $recipient = sanitize_email((string) get_option('options_careers_recipient_email'));

    return $recipient !== '' ? $recipient : (string) get_option('admin_email');
}

/**
 * The application email as HTML, so each question stands out from its answer. Every value
 * comes from the applicant, so all of it is escaped. Styles are inline for email clients.
 *
 * @param array{name:string,email:string,phone:string,social_links:list<string>} $applicant
 * @param list<array{label:string,value:string}> $answers
 */
function codrufestival_careers_email_html(WP_Post $job, array $applicant, array $answers): string
{
    $ink = '#0a0a0a';
    $green = '#67e816';
    $muted = '#6b7090';
    $text = '#1d2140';

    $row = static function (string $label, string $value_html) use ($muted, $text): string {
        return '<tr>'
            . '<td style="padding:6px 16px 6px 0;width:120px;vertical-align:top;font-size:13px;color:' . $muted . ';">' . esc_html($label) . '</td>'
            . '<td style="padding:6px 0;vertical-align:top;font-size:15px;color:' . $text . ';">' . $value_html . '</td>'
            . '</tr>';
    };

    $links = array_map(
        static fn(string $url): string => '<div style="padding:0 0 8px;"><a href="' . esc_url($url) . '" style="color:' . $ink . ';">' . esc_html($url) . '</a></div>',
        $applicant['social_links']
    );

    $candidate = $row('Nume', '<strong>' . esc_html($applicant['name']) . '</strong>')
        . $row('Email', '<a href="mailto:' . esc_attr($applicant['email']) . '" style="color:' . $ink . ';">' . esc_html($applicant['email']) . '</a>')
        . $row('Telefon', '<a href="tel:' . esc_attr(preg_replace('/[^+\d]/', '', $applicant['phone'])) . '" style="color:' . $ink . ';">' . esc_html($applicant['phone']) . '</a>')
        . $row('Linkuri', implode('', $links))
        . $row('CV', 'Atașat la acest email');

    $answer_blocks = '';

    foreach (array_values($answers) as $index => $answer) {
        $value = $answer['value'] !== ''
            ? nl2br(esc_html($answer['value']))
            : '<span style="color:' . $muted . ';font-style:italic;">Fără răspuns</span>';

        $answer_blocks .= '<div style="margin:0 0 14px;padding:14px 16px;background:#f4f5f9;border-left:4px solid ' . $green . ';">'
            . '<p style="margin:0 0 6px;font-size:13px;font-weight:bold;color:' . $ink . ';">' . ($index + 1) . '. ' . esc_html($answer['label']) . '</p>'
            . '<p style="margin:0;font-size:15px;line-height:1.55;color:' . $text . ';">' . $value . '</p>'
            . '</div>';
    }

    $section_title = static fn(string $title): string => '<p style="margin:0 0 10px;font-size:12px;font-weight:bold;letter-spacing:0.08em;text-transform:uppercase;color:' . $muted . ';">' . esc_html($title) . '</p>';

    return '<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>'
        . '<body style="margin:0;padding:0;background:#f4f5f9;font-family:Arial,Helvetica,sans-serif;color:' . $text . ';">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f9;"><tr><td align="center" style="padding:24px 12px;">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;">'
        . '<tr><td style="background:' . $ink . ';padding:24px 28px;">'
        . '<p style="margin:0 0 6px;font-size:12px;font-weight:bold;letter-spacing:0.08em;text-transform:uppercase;color:' . $green . ';">Aplicare nouă</p>'
        . '<p style="margin:0;font-size:22px;font-weight:bold;color:#ffffff;">' . esc_html(get_the_title($job)) . '</p>'
        . '</td></tr>'
        . '<tr><td style="padding:24px 28px 8px;">' . $section_title('Candidat')
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $candidate . '</table></td></tr>'
        . ($answer_blocks !== '' ? '<tr><td style="padding:16px 28px 8px;">' . $section_title('Răspunsuri') . $answer_blocks . '</td></tr>' : '')
        . '<tr><td style="padding:0 0 16px;"></td></tr>'
        . '</table></td></tr></table></body></html>';
}

/**
 * The CV is only attached to the email. It is never kept on the server.
 *
 * @param array{name:string,email:string,phone:string,social_links:list<string>} $applicant
 * @param list<array{label:string,value:string}> $answers
 * @param array<string,mixed> $cv
 */
function codrufestival_careers_send_application(WP_Post $job, array $applicant, array $answers, array $cv): bool
{
    $title = get_the_title($job);
    $reply_name = str_replace(array('"', '<', '>', ','), '', $applicant['name']);
    $extension = strtolower((string) pathinfo($cv['name'], PATHINFO_EXTENSION));
    $file_name = sanitize_file_name('CV-' . remove_accents($applicant['name'])) . '.' . $extension;

    // Post SMTP names the attachment after the file on disk, so give it a readable name.
    $temp_dir = trailingslashit(get_temp_dir()) . 'codru-cv-' . wp_generate_password(20, false);
    $attachment = $temp_dir . '/' . $file_name;

    if (!wp_mkdir_p($temp_dir) || !copy($cv['tmp_name'], $attachment)) {
        return false;
    }

    try {
        return (bool) wp_mail(
            codrufestival_careers_recipient(),
            sprintf('[Cariere] %s - %s', wp_specialchars_decode($title, ENT_QUOTES), $applicant['name']),
            codrufestival_careers_email_html($job, $applicant, $answers),
            array(
                'Content-Type: text/html; charset=UTF-8',
                sprintf('Reply-To: %s <%s>', $reply_name, $applicant['email']),
            ),
            array($attachment)
        );
    } finally {
        wp_delete_file($attachment);
        rmdir($temp_dir);
    }
}

function codrufestival_careers_is_rate_limited(): bool
{
    $key = 'codru_careers_' . md5((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    $count = (int) get_transient($key);

    if ($count >= CODRUFESTIVAL_CAREERS_RATE_LIMIT) {
        return true;
    }

    set_transient($key, $count + 1, HOUR_IN_SECONDS);

    return false;
}

/**
 * @param array<string,string> $fields
 */
function codrufestival_careers_error(string $code, string $message, int $status, array $fields = array()): WP_Error
{
    return new WP_Error($code, $message, array('status' => $status, 'fields' => $fields));
}

function codrufestival_careers_handle_application(WP_REST_Request $request)
{
    $messages = codrufestival_careers_messages();

    if (!codrufestival_spin_wheel_is_same_origin($request)) {
        return codrufestival_careers_error('codrufestival_careers_forbidden', $messages['submitError'], 403);
    }

    $response = new WP_REST_Response(array('success' => true), 200);
    $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');

    // Bots that fill the hidden field get a normal success response and no email is sent.
    if (codrufestival_careers_string_param($request->get_param('website')) !== '') {
        return $response;
    }

    if (codrufestival_careers_is_rate_limited()) {
        return codrufestival_careers_error('codrufestival_careers_rate_limited', $messages['submitError'], 429);
    }

    $job = get_post((int) $request->get_param('job_id'));

    if (!$job instanceof WP_Post || $job->post_type !== CODRUFESTIVAL_JOB_POST_TYPE || $job->post_status !== 'publish') {
        return codrufestival_careers_error('codrufestival_careers_job_closed', $messages['submitError'], 404);
    }

    $name = sanitize_text_field(codrufestival_careers_string_param($request->get_param('name')));
    $email = sanitize_email(codrufestival_careers_string_param($request->get_param('email')));
    $phone = sanitize_text_field(codrufestival_careers_string_param($request->get_param('phone')));
    $social_input = $request->get_param('social_links');
    $social_rows = array_slice(array_values(is_array($social_input) ? $social_input : array()), 0, CODRUFESTIVAL_CAREERS_MAX_SOCIAL_LINKS);
    $social_links = array();
    $errors = array();

    if ($name === '' || mb_strlen($name) > 200) {
        $errors['name'] = $name === '' ? $messages['required'] : $messages['tooLong'];
    }

    if (!is_email($email)) {
        $errors['email'] = $messages['invalidEmail'];
    }

    if (!preg_match('/^[+()\d\s.-]{6,40}$/', $phone)) {
        $errors['phone'] = $messages['invalidPhone'];
    }

    foreach ($social_rows as $index => $row) {
        $row = codrufestival_careers_string_param($row);

        if ($row === '') {
            continue;
        }

        $url = codrufestival_careers_normalize_url($row);

        if ($url === '') {
            $errors['social_links.' . $index . '.url'] = $messages['invalidUrl'];
            continue;
        }

        $social_links[] = $url;
    }

    if (!$social_links && !array_filter(array_keys($errors), static fn(string $key): bool => strpos($key, 'social_links.') === 0)) {
        $errors['social_links.0.url'] = $messages['required'];
    }

    if (codrufestival_careers_string_param($request->get_param('consent')) === '') {
        $errors['consent'] = $messages['consentRequired'];
    }

    $files = $request->get_file_params();
    $cv = $files['cv'] ?? null;
    $cv_error = codrufestival_careers_cv_error($cv);

    if ($cv_error !== null) {
        $errors['cv'] = $messages[$cv_error];
    }

    $validated = codrufestival_careers_validate_answers($job->ID, $request->get_param('answers'), $messages);
    $errors += $validated['errors'];

    if ($errors) {
        return codrufestival_careers_error('codrufestival_careers_invalid', reset($errors), 422, $errors);
    }

    $applicant = array('name' => $name, 'email' => $email, 'phone' => $phone, 'social_links' => array_values(array_unique($social_links)));

    if (!codrufestival_careers_send_application($job, $applicant, $validated['answers'], $cv)) {
        return codrufestival_careers_error('codrufestival_careers_send_failed', $messages['submitError'], 502);
    }

    return $response;
}

function codrufestival_careers_register_rest_route(): void
{
    register_rest_route(CODRUFESTIVAL_CAREERS_NAMESPACE, CODRUFESTIVAL_CAREERS_ROUTE, array(
        'methods' => 'POST',
        'callback' => 'codrufestival_careers_handle_application',
        'permission_callback' => '__return_true',
    ));
}

add_action('rest_api_init', 'codrufestival_careers_register_rest_route');
