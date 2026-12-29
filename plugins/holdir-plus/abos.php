<?php // Alte Links auf die frühere Seite „Abos“ führen zu HolDir Plus, solange es keine eigene Seite „Abos“ gibt.
if (!defined('ABSPATH')) exit;
add_action('template_redirect', function () {
    $p = get_page_by_path('abos'); if (hdp_url() && !($p && $p->post_status === 'publish') && preg_match('~^/abos/?$~', (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH))) { wp_safe_redirect(hdp_url(), 301); exit; }
}, 1);
