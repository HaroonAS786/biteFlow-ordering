<?php
/**
 * BiteFlow child theme bootstrap.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_enqueue_scripts', function (): void {
    wp_enqueue_style(
        'biteflow-child',
        get_stylesheet_directory_uri() . '/assets/css/biteflow.css',
        [],
        '1.0.0'
    );
});

add_action('after_setup_theme', function (): void {
    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');
});

