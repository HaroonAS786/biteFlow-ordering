<?php
/**
 * Plugin Name: BiteFlow Restaurant Core
 * Description: Restaurant menu cards, reservation lead capture, opening hours, WhatsApp order CTA, and WooCommerce-friendly food metadata for BiteFlow Ordering demos.
 * Version: 1.0.0
 * Author: BiteFlow Ordering
 * License: GPL-2.0-or-later
 * Text Domain: biteflow-restaurant-core
 */

if (!defined('ABSPATH')) {
    exit;
}

const BITEFLOW_FOOD_META = [
    '_biteflow_price' => 'Demo Price',
    '_biteflow_prep_time' => 'Prep Time',
    '_biteflow_spice_level' => 'Spice Level',
    '_biteflow_dietary' => 'Dietary Labels',
    '_biteflow_addons' => 'Suggested Add-ons',
    '_biteflow_featured' => 'Featured Dish',
    '_biteflow_special' => 'Today Special',
];

add_action('init', 'biteflow_register_content_types');
add_action('add_meta_boxes', 'biteflow_add_meta_boxes');
add_action('save_post', 'biteflow_save_food_meta');
add_action('wp_enqueue_scripts', 'biteflow_enqueue_assets');
add_shortcode('biteflow_food_grid', 'biteflow_food_grid_shortcode');
add_shortcode('biteflow_featured_dishes', 'biteflow_featured_dishes_shortcode');
add_shortcode('biteflow_reservation_form', 'biteflow_reservation_form_shortcode');
add_shortcode('biteflow_opening_hours', 'biteflow_opening_hours_shortcode');
add_shortcode('biteflow_whatsapp_order', 'biteflow_whatsapp_order_shortcode');
add_action('admin_post_biteflow_reservation', 'biteflow_handle_reservation');
add_action('admin_post_nopriv_biteflow_reservation', 'biteflow_handle_reservation');

register_activation_hook(__FILE__, function (): void {
    biteflow_register_content_types();
    biteflow_seed_terms();
    flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function (): void {
    flush_rewrite_rules();
});

function biteflow_register_content_types(): void
{
    register_post_type('biteflow_food_item', [
        'labels' => [
            'name' => __('Demo Food Items', 'biteflow-restaurant-core'),
            'singular_name' => __('Demo Food Item', 'biteflow-restaurant-core'),
            'add_new_item' => __('Add New Food Item', 'biteflow-restaurant-core'),
            'edit_item' => __('Edit Food Item', 'biteflow-restaurant-core'),
        ],
        'public' => true,
        'has_archive' => 'demo-menu',
        'menu_icon' => 'dashicons-food',
        'rewrite' => ['slug' => 'food-item'],
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions'],
        'show_in_rest' => true,
    ]);

    register_post_type('biteflow_reservation', [
        'labels' => [
            'name' => __('Reservations', 'biteflow-restaurant-core'),
            'singular_name' => __('Reservation', 'biteflow-restaurant-core'),
        ],
        'public' => false,
        'show_ui' => true,
        'menu_icon' => 'dashicons-calendar-alt',
        'supports' => ['title', 'editor', 'custom-fields'],
    ]);

    register_taxonomy('biteflow_food_category', ['biteflow_food_item'], [
        'labels' => [
            'name' => __('Food Categories', 'biteflow-restaurant-core'),
            'singular_name' => __('Food Category', 'biteflow-restaurant-core'),
        ],
        'public' => true,
        'hierarchical' => true,
        'rewrite' => ['slug' => 'food-category'],
        'show_admin_column' => true,
        'show_in_rest' => true,
    ]);
}

function biteflow_seed_terms(): void
{
    $categories = [
        'Starters',
        'Mains',
        'Pizza and Flatbreads',
        'Burgers and Sandwiches',
        'Bowls and Salads',
        'Desserts',
        'Drinks',
        'Family Meals',
        'Todays Specials',
    ];

    foreach ($categories as $category) {
        if (!term_exists($category, 'biteflow_food_category')) {
            wp_insert_term($category, 'biteflow_food_category');
        }
    }
}

function biteflow_add_meta_boxes(): void
{
    add_meta_box(
        'biteflow_food_details',
        __('BiteFlow Food Details', 'biteflow-restaurant-core'),
        'biteflow_render_food_meta_box',
        'biteflow_food_item',
        'normal',
        'high'
    );

    add_meta_box(
        'biteflow_food_details',
        __('BiteFlow Food Details', 'biteflow-restaurant-core'),
        'biteflow_render_food_meta_box',
        'product',
        'normal',
        'default'
    );
}

function biteflow_render_food_meta_box(WP_Post $post): void
{
    wp_nonce_field('biteflow_save_food_meta', 'biteflow_food_meta_nonce');

    echo '<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;">';
    foreach (BITEFLOW_FOOD_META as $key => $label) {
        $value = get_post_meta($post->ID, $key, true);
        $type = $key === '_biteflow_price' ? 'number' : 'text';

        echo '<label style="display:grid;gap:6px;font-weight:600;">';
        echo esc_html($label);

        if (in_array($key, ['_biteflow_featured', '_biteflow_special'], true)) {
            printf(
                '<select name="%1$s"><option value="">No</option><option value="1" %2$s>Yes</option></select>',
                esc_attr($key),
                selected($value, '1', false)
            );
        } else {
            printf(
                '<input type="%1$s" name="%2$s" value="%3$s" style="width:100%%;" />',
                esc_attr($type),
                esc_attr($key),
                esc_attr($value)
            );
        }

        echo '</label>';
    }
    echo '</div>';
}

function biteflow_save_food_meta(int $post_id): void
{
    if (!isset($_POST['biteflow_food_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['biteflow_food_meta_nonce'])), 'biteflow_save_food_meta')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    foreach (array_keys(BITEFLOW_FOOD_META) as $key) {
        $raw = isset($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
        update_post_meta($post_id, $key, sanitize_text_field($raw));
    }
}

function biteflow_enqueue_assets(): void
{
    wp_enqueue_style(
        'biteflow-restaurant-core',
        plugin_dir_url(__FILE__) . 'assets/css/biteflow-restaurant-core.css',
        [],
        '1.0.0'
    );
}

function biteflow_food_grid_shortcode(array $atts): string
{
    $atts = shortcode_atts([
        'limit' => 8,
        'category' => '',
        'featured' => '',
        'special' => '',
    ], $atts, 'biteflow_food_grid');

    $post_type = post_type_exists('product') ? 'product' : 'biteflow_food_item';
    $args = [
        'post_type' => $post_type,
        'post_status' => 'publish',
        'posts_per_page' => absint($atts['limit']),
    ];

    $meta_query = [];

    if ($atts['featured'] === 'true') {
        $meta_query[] = [
            'key' => '_biteflow_featured',
            'value' => '1',
        ];
    }

    if ($atts['special'] === 'true') {
        $meta_query[] = [
            'key' => '_biteflow_special',
            'value' => '1',
        ];
    }

    if ($meta_query) {
        $args['meta_query'] = $meta_query;
    }

    if ($atts['category'] !== '') {
        $taxonomy = $post_type === 'product' ? 'product_cat' : 'biteflow_food_category';
        $args['tax_query'] = [[
            'taxonomy' => $taxonomy,
            'field' => 'slug',
            'terms' => sanitize_title($atts['category']),
        ]];
    }

    return biteflow_render_food_grid($args);
}

function biteflow_featured_dishes_shortcode(array $atts): string
{
    $atts = shortcode_atts(['limit' => 4], $atts, 'biteflow_featured_dishes');

    return biteflow_food_grid_shortcode([
        'limit' => $atts['limit'],
        'featured' => 'true',
    ]);
}

function biteflow_render_food_grid(array $args): string
{
    $query = new WP_Query($args);

    if (!$query->have_posts()) {
        return '<p>' . esc_html__('No dishes found.', 'biteflow-restaurant-core') . '</p>';
    }

    ob_start();
    echo '<div class="biteflow-food-grid">';
    while ($query->have_posts()) {
        $query->the_post();
        biteflow_render_food_card(get_the_ID(), $args['post_type']);
    }
    echo '</div>';
    wp_reset_postdata();

    return (string) ob_get_clean();
}

function biteflow_render_food_card(int $post_id, string $post_type): void
{
    $price = biteflow_get_food_price($post_id, $post_type);
    $prep_time = get_post_meta($post_id, '_biteflow_prep_time', true);
    $dietary = get_post_meta($post_id, '_biteflow_dietary', true);
    $add_url = $post_type === 'product' ? add_query_arg('add-to-cart', $post_id, home_url('/cart/')) : get_permalink($post_id);
    ?>
    <article class="biteflow-food-card">
        <a class="biteflow-food-card__media" href="<?php echo esc_url(get_permalink($post_id)); ?>">
            <?php if (has_post_thumbnail($post_id)) : ?>
                <?php echo get_the_post_thumbnail($post_id, 'large', ['class' => 'biteflow-food-card__image']); ?>
            <?php else : ?>
                <span class="biteflow-food-card__placeholder"><?php esc_html_e('Dish Image', 'biteflow-restaurant-core'); ?></span>
            <?php endif; ?>
        </a>
        <div class="biteflow-food-card__body">
            <?php if ($dietary) : ?><div class="biteflow-food-card__badge"><?php echo esc_html($dietary); ?></div><?php endif; ?>
            <h3><a href="<?php echo esc_url(get_permalink($post_id)); ?>"><?php echo esc_html(get_the_title($post_id)); ?></a></h3>
            <p><?php echo esc_html(get_the_excerpt($post_id)); ?></p>
            <div class="biteflow-food-card__meta">
                <?php if ($price !== '') : ?><span><?php echo esc_html($price); ?></span><?php endif; ?>
                <?php if ($prep_time !== '') : ?><span><?php echo esc_html($prep_time); ?></span><?php endif; ?>
            </div>
            <a class="biteflow-button" href="<?php echo esc_url($add_url); ?>"><?php echo esc_html($post_type === 'product' ? __('Add to Cart', 'biteflow-restaurant-core') : __('View Dish', 'biteflow-restaurant-core')); ?></a>
        </div>
    </article>
    <?php
}

function biteflow_get_food_price(int $post_id, string $post_type): string
{
    if ($post_type === 'product') {
        $price = get_post_meta($post_id, '_price', true);
        if ($price !== '' && function_exists('wc_price')) {
            return wp_strip_all_tags(wc_price((float) $price));
        }

        if ($price !== '') {
            return '$' . number_format((float) $price, 2);
        }
    }

    $demo_price = get_post_meta($post_id, '_biteflow_price', true);
    return $demo_price !== '' ? '$' . number_format((float) $demo_price, 2) : '';
}

function biteflow_reservation_form_shortcode(array $atts): string
{
    $atts = shortcode_atts([
        'title' => __('Reserve a Table', 'biteflow-restaurant-core'),
    ], $atts, 'biteflow_reservation_form');

    $success = isset($_GET['biteflow_reservation']) && $_GET['biteflow_reservation'] === 'success';

    ob_start();
    if ($success) {
        echo '<div class="biteflow-form-success">' . esc_html__('Thanks. Your reservation request has been received.', 'biteflow-restaurant-core') . '</div>';
    }
    ?>
    <form class="biteflow-reservation-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
        <input type="hidden" name="action" value="biteflow_reservation" />
        <input type="hidden" name="source_url" value="<?php echo esc_url(get_permalink()); ?>" />
        <?php wp_nonce_field('biteflow_reservation', 'biteflow_reservation_nonce'); ?>
        <h3><?php echo esc_html($atts['title']); ?></h3>
        <div class="biteflow-form-grid">
            <label><?php esc_html_e('Full Name', 'biteflow-restaurant-core'); ?><input type="text" name="full_name" required /></label>
            <label><?php esc_html_e('Email', 'biteflow-restaurant-core'); ?><input type="email" name="email" required /></label>
            <label><?php esc_html_e('Phone', 'biteflow-restaurant-core'); ?><input type="tel" name="phone" required /></label>
            <label><?php esc_html_e('Date', 'biteflow-restaurant-core'); ?><input type="date" name="reservation_date" required /></label>
            <label><?php esc_html_e('Time', 'biteflow-restaurant-core'); ?><input type="time" name="reservation_time" required /></label>
            <label><?php esc_html_e('Party Size', 'biteflow-restaurant-core'); ?><input type="number" name="party_size" min="1" max="30" required /></label>
            <label><?php esc_html_e('Seating Preference', 'biteflow-restaurant-core'); ?>
                <select name="seating_preference">
                    <option value="No preference"><?php esc_html_e('No preference', 'biteflow-restaurant-core'); ?></option>
                    <option value="Indoor"><?php esc_html_e('Indoor', 'biteflow-restaurant-core'); ?></option>
                    <option value="Outdoor"><?php esc_html_e('Outdoor', 'biteflow-restaurant-core'); ?></option>
                    <option value="Window"><?php esc_html_e('Window', 'biteflow-restaurant-core'); ?></option>
                </select>
            </label>
            <label><?php esc_html_e('Occasion', 'biteflow-restaurant-core'); ?><input type="text" name="occasion" /></label>
        </div>
        <label><?php esc_html_e('Special Requests', 'biteflow-restaurant-core'); ?><textarea name="special_requests" rows="4"></textarea></label>
        <label class="biteflow-consent"><input type="checkbox" name="consent" value="1" required /> <?php esc_html_e('I agree to be contacted about this reservation.', 'biteflow-restaurant-core'); ?></label>
        <button type="submit"><?php esc_html_e('Request Reservation', 'biteflow-restaurant-core'); ?></button>
    </form>
    <?php
    return (string) ob_get_clean();
}

function biteflow_handle_reservation(): void
{
    if (!isset($_POST['biteflow_reservation_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['biteflow_reservation_nonce'])), 'biteflow_reservation')) {
        wp_die(esc_html__('Security check failed.', 'biteflow-restaurant-core'), '', ['response' => 403]);
    }

    $fields = [
        'full_name',
        'email',
        'phone',
        'reservation_date',
        'reservation_time',
        'party_size',
        'seating_preference',
        'occasion',
        'special_requests',
        'source_url',
    ];

    $data = [];
    foreach ($fields as $field) {
        $raw = isset($_POST[$field]) ? wp_unslash($_POST[$field]) : '';
        if ($field === 'email') {
            $data[$field] = sanitize_email($raw);
        } elseif ($field === 'special_requests') {
            $data[$field] = sanitize_textarea_field($raw);
        } elseif ($field === 'source_url') {
            $data[$field] = esc_url_raw($raw);
        } else {
            $data[$field] = sanitize_text_field($raw);
        }
    }

    if (!$data['full_name'] || !$data['email'] || !$data['phone'] || !$data['reservation_date'] || !$data['reservation_time']) {
        wp_die(esc_html__('Please complete all required fields.', 'biteflow-restaurant-core'), '', ['response' => 400]);
    }

    $reservation_id = wp_insert_post([
        'post_type' => 'biteflow_reservation',
        'post_status' => 'private',
        'post_title' => sprintf('%s - %s %s', $data['full_name'], $data['reservation_date'], $data['reservation_time']),
        'post_content' => $data['special_requests'],
    ]);

    if ($reservation_id && !is_wp_error($reservation_id)) {
        foreach ($data as $key => $value) {
            update_post_meta($reservation_id, '_' . $key, $value);
        }
    }

    $subject = sprintf(__('New table reservation from %s', 'biteflow-restaurant-core'), $data['full_name']);
    $message = biteflow_format_email_lines($data);
    wp_mail(get_option('admin_email'), $subject, $message);
    wp_mail($data['email'], __('We received your reservation request', 'biteflow-restaurant-core'), __('Thanks. We received your reservation request and will confirm availability shortly.', 'biteflow-restaurant-core'));

    $redirect = add_query_arg('biteflow_reservation', 'success', $data['source_url'] ?: home_url('/table-reservation/'));
    wp_safe_redirect($redirect);
    exit;
}

function biteflow_format_email_lines(array $data): string
{
    $lines = [];
    foreach ($data as $key => $value) {
        $label = ucwords(str_replace('_', ' ', $key));
        $lines[] = $label . ': ' . $value;
    }

    return implode("\n", $lines);
}

function biteflow_opening_hours_shortcode(): string
{
    $hours = [
        'Monday' => '11:00 AM - 10:00 PM',
        'Tuesday' => '11:00 AM - 10:00 PM',
        'Wednesday' => '11:00 AM - 10:00 PM',
        'Thursday' => '11:00 AM - 10:00 PM',
        'Friday' => '11:00 AM - 11:00 PM',
        'Saturday' => '10:00 AM - 11:00 PM',
        'Sunday' => '10:00 AM - 9:00 PM',
    ];

    ob_start();
    echo '<div class="biteflow-hours"><h3>' . esc_html__('Opening Hours', 'biteflow-restaurant-core') . '</h3><ul>';
    foreach ($hours as $day => $time) {
        echo '<li><span>' . esc_html($day) . '</span><strong>' . esc_html($time) . '</strong></li>';
    }
    echo '</ul></div>';

    return (string) ob_get_clean();
}

function biteflow_whatsapp_order_shortcode(array $atts): string
{
    $atts = shortcode_atts([
        'number' => '15550000000',
        'text' => __('Hi, I would like to place an order.', 'biteflow-restaurant-core'),
        'label' => __('WhatsApp Order', 'biteflow-restaurant-core'),
    ], $atts, 'biteflow_whatsapp_order');

    $number = preg_replace('/[^0-9]/', '', $atts['number']);
    $url = 'https://wa.me/' . $number . '?text=' . rawurlencode($atts['text']);

    return '<a class="biteflow-whatsapp" href="' . esc_url($url) . '" target="_blank" rel="noopener">' . esc_html($atts['label']) . '</a>';
}
