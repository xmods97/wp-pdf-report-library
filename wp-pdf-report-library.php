<?php
/**
 * Plugin Name: PDF Report Library
 * Description: Automatically collects PDF files from posts, groups them by year and displays a report library.
 * Version: 1.0.0
 * Author: Open Source Contributors
 * Plugin URI: https://github.com/xmods97/wp-pdf-report-library
 * Update URI: https://github.com/xmods97/wp-pdf-report-library
 * Text Domain: wp-pdf-report-library
 */

if (!defined('ABSPATH')) {
    exit;
}

final class WP_PDF_Report_Library {
    const VERSION = '1.0.0';
    const SHORTCODE = 'pdf_report_library';

    public static function init() {
        add_shortcode(self::SHORTCODE, array(__CLASS__, 'render_shortcode'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'register_assets'));
        add_filter('pre_set_site_transient_update_plugins', array(__CLASS__, 'check_for_updates'));
        add_filter('plugins_api', array(__CLASS__, 'plugin_information'), 20, 3);
        add_filter('upgrader_source_selection', array(__CLASS__, 'normalise_update_folder'), 10, 4);
    }

    public static function register_assets() {
        $base = plugin_dir_url(__FILE__);

        wp_register_style(
            'wp-pdf-report-library',
            $base . 'assets/wp-pdf-report-library.css',
            array(),
            self::VERSION
        );

        wp_register_script(
            'wp-pdf-report-library',
            $base . 'assets/wp-pdf-report-library.js',
            array(),
            self::VERSION,
            true
        );
    }

    public static function render_shortcode($atts) {
        $atts = shortcode_atts(
            array(
                'category'       => '',
                'category_ids'   => '',
                'years'          => '',
                'posts_per_page' => '-1',
                'open_year'      => 'latest',
                'show_empty'     => 'no',
            ),
            $atts,
            self::SHORTCODE
        );

        $query_args = array(
            'post_type'              => 'post',
            'post_status'            => 'publish',
            'posts_per_page'         => max(-1, (int) $atts['posts_per_page']),
            'orderby'                => 'date',
            'order'                  => 'DESC',
            'no_found_rows'          => true,
            'ignore_sticky_posts'    => true,
            'update_post_meta_cache' => false,
        );

        if ($atts['category'] !== '') {
            $query_args['category_name'] = sanitize_text_field($atts['category']);
        }

        if ($atts['category_ids'] !== '') {
            $ids = array_filter(array_map('absint', preg_split('/[\s,]+/', $atts['category_ids'])));
            if ($ids) {
                $query_args['category__in'] = $ids;
            }
        }

        $allowed_years = self::parse_years($atts['years']);
        $query = new WP_Query($query_args);
        $reports = array();

        foreach ($query->posts as $post) {
            $files = self::extract_pdf_files($post);
            if (!$files && $atts['show_empty'] !== 'yes') {
                continue;
            }

            $year = self::detect_year($post);
            if ($allowed_years && !in_array($year, $allowed_years, true)) {
                continue;
            }

            if (!isset($reports[$year])) {
                $reports[$year] = array();
            }

            $reports[$year][] = array(
                'id'        => $post->ID,
                'title'     => get_the_title($post),
                'permalink' => get_permalink($post),
                'files'     => $files,
            );
        }

        if (!$reports) {
            return '<p class="pdf-report-library-empty">PDF-звіти не знайдено.</p>';
        }

        krsort($reports, SORT_NUMERIC);
        wp_enqueue_style('wp-pdf-report-library');
        wp_enqueue_script('wp-pdf-report-library');

        $open_year = self::resolve_open_year($atts['open_year'], array_keys($reports));
        $instance = wp_unique_id('pdf-report-library-');

        ob_start();
        ?>
        <div class="pdf-report-library" id="<?php echo esc_attr($instance); ?>">
            <?php foreach ($reports as $year => $year_reports) :
                $is_open = ((string) $year === (string) $open_year);
                $panel_id = $instance . '-year-' . $year;
            ?>
                <section class="pdf-report-library__year<?php echo $is_open ? ' is-open' : ''; ?>">
                    <button
                        class="pdf-report-library__year-button"
                        type="button"
                        aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>"
                        aria-controls="<?php echo esc_attr($panel_id); ?>"
                    >
                        <span><?php echo esc_html($year); ?></span>
                        <span class="pdf-report-library__chevron" aria-hidden="true"></span>
                    </button>

                    <div
                        class="pdf-report-library__year-panel"
                        id="<?php echo esc_attr($panel_id); ?>"
                        <?php echo $is_open ? '' : 'hidden'; ?>
                    >
                        <?php foreach ($year_reports as $report) : ?>
                            <article class="pdf-report-library__report">
                                <h3 class="pdf-report-library__title">
                                    <?php echo esc_html($report['title']); ?>
                                </h3>

                                <?php if (!$report['files']) : ?>
                                    <a class="pdf-report-library__post-link" href="<?php echo esc_url($report['permalink']); ?>">
                                        Відкрити запис
                                    </a>
                                <?php else : ?>
                                    <div class="pdf-report-library__files">
                                        <?php foreach ($report['files'] as $index => $file) :
                                            $viewer_id = $instance . '-pdf-' . $report['id'] . '-' . $index;
                                        ?>
                                            <div class="pdf-report-library__file">
                                                <div class="pdf-report-library__file-row">
                                                    <span class="pdf-report-library__file-name">
                                                        <?php echo esc_html($file['label']); ?>
                                                    </span>

                                                    <div class="pdf-report-library__actions">
                                                        <button
                                                            class="pdf-report-library__view"
                                                            type="button"
                                                            aria-expanded="false"
                                                            aria-controls="<?php echo esc_attr($viewer_id); ?>"
                                                            data-pdf="<?php echo esc_url($file['url']); ?>"
                                                        >
                                                            Переглянути
                                                        </button>
                                                        <a
                                                            class="pdf-report-library__download"
                                                            href="<?php echo esc_url($file['url']); ?>"
                                                            target="_blank"
                                                            rel="noopener"
                                                        >
                                                            Завантажити PDF
                                                        </a>
                                                    </div>
                                                </div>

                                                <div
                                                    class="pdf-report-library__viewer"
                                                    id="<?php echo esc_attr($viewer_id); ?>"
                                                    hidden
                                                ></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
        <?php

        return ob_get_clean();
    }

    private static function extract_pdf_files($post) {
        $content = (string) $post->post_content;
        $files = array();

        $patterns = array(
            '/<(?:a|object|embed)\b[^>]*(?:href|data|src)\s*=\s*(["\'])(.*?)\1/isu',
            '/https?:\/\/[^\s<>"\']+?\.pdf(?:\?[^\s<>"\']*)?/iu',
        );

        foreach ($patterns as $pattern_index => $pattern) {
            if (!preg_match_all($pattern, $content, $matches, PREG_SET_ORDER)) {
                continue;
            }

            foreach ($matches as $match) {
                $candidate = $pattern_index === 0 ? $match[2] : $match[0];
                $candidate = html_entity_decode($candidate, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $candidate = trim($candidate, " \t\n\r\0\x0B.,;:)]}");

                if (stripos(wp_parse_url($candidate, PHP_URL_PATH) ?: '', '.pdf') === false) {
                    continue;
                }

                $url = esc_url_raw($candidate);
                if (!$url) {
                    continue;
                }

                $key = self::normalise_url_key($url);
                if (isset($files[$key])) {
                    continue;
                }

                $files[$key] = array(
                    'url'   => $url,
                    'label' => self::pdf_label($url, count($files) + 1),
                );
            }
        }

        return array_values($files);
    }

    private static function normalise_url_key($url) {
        $decoded = rawurldecode($url);
        $decoded = preg_replace('/[?#].*$/', '', $decoded);
        return strtolower($decoded);
    }

    private static function pdf_label($url, $number) {
        $path = wp_parse_url($url, PHP_URL_PATH);
        $name = $path ? wp_basename(rawurldecode($path)) : '';
        $name = preg_replace('/\.pdf$/iu', '', $name);
        $name = str_replace(array('_', '-'), ' ', $name);
        $name = trim(preg_replace('/\s+/u', ' ', $name));

        return $name !== '' ? $name : sprintf('PDF-документ %d', $number);
    }

    private static function detect_year($post) {
        $sources = array(get_the_title($post));
        $categories = get_the_category($post->ID);

        foreach ($categories as $category) {
            $sources[] = $category->name;
            $sources[] = $category->slug;
        }

        foreach ($sources as $source) {
            if (preg_match('/\b(20\d{2})\b/u', (string) $source, $match)) {
                return (int) $match[1];
            }
        }

        return (int) get_the_date('Y', $post);
    }

    private static function parse_years($value) {
        if ($value === '') {
            return array();
        }

        preg_match_all('/20\d{2}/', $value, $matches);
        return array_values(array_unique(array_map('intval', $matches[0])));
    }

    private static function resolve_open_year($value, $years) {
        if ($value === 'none') {
            return '';
        }

        if ($value === 'latest' || $value === '') {
            return (string) reset($years);
        }

        return preg_match('/^20\d{2}$/', (string) $value) ? (string) $value : '';
    }

    public static function check_for_updates($transient) {
        if (!is_object($transient) || empty($transient->checked)) {
            return $transient;
        }

        $manifest = self::get_update_manifest();
        $plugin_file = plugin_basename(__FILE__);

        if ($manifest && !empty($manifest['version']) && version_compare(self::VERSION, $manifest['version'], '<')) {
            $transient->response[$plugin_file] = (object) array(
                'id'           => 'github.com/xmods97/wp-pdf-report-library',
                'slug'         => 'wp-pdf-report-library',
                'plugin'       => $plugin_file,
                'new_version'  => sanitize_text_field($manifest['version']),
                'url'          => 'https://github.com/xmods97/wp-pdf-report-library',
                'package'      => 'https://github.com/xmods97/wp-pdf-report-library/archive/refs/heads/main.zip',
                'tested'       => isset($manifest['tested']) ? sanitize_text_field($manifest['tested']) : '',
                'requires_php' => isset($manifest['requires_php']) ? sanitize_text_field($manifest['requires_php']) : '7.4',
            );
        }

        return $transient;
    }

    public static function plugin_information($result, $action, $args) {
        if ($action !== 'plugin_information' || empty($args->slug) || $args->slug !== 'wp-pdf-report-library') {
            return $result;
        }

        $manifest = self::get_update_manifest();
        if (!$manifest) {
            return $result;
        }

        return (object) array(
            'name'          => 'PDF Report Library',
            'slug'          => 'wp-pdf-report-library',
            'version'       => sanitize_text_field($manifest['version']),
            'author'        => 'Open Source Contributors',
            'homepage'      => 'https://github.com/xmods97/wp-pdf-report-library',
            'requires'      => isset($manifest['requires']) ? sanitize_text_field($manifest['requires']) : '5.8',
            'requires_php'  => isset($manifest['requires_php']) ? sanitize_text_field($manifest['requires_php']) : '7.4',
            'tested'        => isset($manifest['tested']) ? sanitize_text_field($manifest['tested']) : '',
            'download_link' => 'https://github.com/xmods97/wp-pdf-report-library/archive/refs/heads/main.zip',
            'sections'      => array(
                'description' => 'Automatically collects PDF files from WordPress posts and groups them by year.',
                'changelog'   => isset($manifest['changelog']) ? wp_kses_post($manifest['changelog']) : '',
            ),
        );
    }

    public static function normalise_update_folder($source, $remote_source, $upgrader, $hook_extra) {
        if (empty($hook_extra['plugin']) || $hook_extra['plugin'] !== plugin_basename(__FILE__) || !is_dir($source)) {
            return $source;
        }

        $desired = trailingslashit($remote_source) . 'wp-pdf-report-library';
        if (untrailingslashit($source) === untrailingslashit($desired)) {
            return $source;
        }

        global $wp_filesystem;
        if (!$wp_filesystem || !$wp_filesystem->move($source, $desired, true)) {
            return new WP_Error('pdf_report_library_update_folder', 'Unable to prepare the plugin update folder.');
        }

        return trailingslashit($desired);
    }

    private static function get_update_manifest() {
        $cache_key = 'wp_pdf_report_library_update_manifest';
        $cached = get_site_transient($cache_key);

        if (is_array($cached)) {
            return $cached;
        }

        $response = wp_remote_get(
            'https://raw.githubusercontent.com/xmods97/wp-pdf-report-library/main/update.json',
            array('timeout' => 8, 'user-agent' => 'WordPress/PDF-Report-Library')
        );

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return array();
        }

        $manifest = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($manifest) || empty($manifest['version'])) {
            return array();
        }

        set_site_transient($cache_key, $manifest, 6 * HOUR_IN_SECONDS);
        return $manifest;
    }
}

WP_PDF_Report_Library::init();
