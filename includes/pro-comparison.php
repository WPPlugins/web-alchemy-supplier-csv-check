<?php
/**
 * Native read-only Free and Pro comparison for Web Alchemy Supplier CSV Check.
 * No checkout, license checks, tracking, or installation is performed here.
 */

defined( 'ABSPATH' ) || exit;

function wasc_pro_comparison_url() {
    return admin_url( 'plugins.php?page=web-alchemy-supplier-csv-check-compare' );
}

function wasc_pro_comparison_menu() {
    add_submenu_page(
        'plugins.php',
        __( 'Compare Free and Pro', 'web-alchemy-supplier-csv-check' ),
        __( 'Compare Free and Pro', 'web-alchemy-supplier-csv-check' ),
        'manage_options',
        'web-alchemy-supplier-csv-check-compare',
        'wasc_pro_comparison_page'
    );
    // Keep the page reachable from this plugin's action link without adding a menu entry.
    remove_submenu_page( 'plugins.php', 'web-alchemy-supplier-csv-check-compare' );
}

function wasc_pro_comparison_links( $links ) {
    if ( current_user_can( 'manage_options' ) ) {
        $links['wa_compare_pro'] = sprintf(
            '<a href="%s">%s</a>',
            esc_url( wasc_pro_comparison_url() ),
            esc_html__( 'Compare Free and Pro', 'web-alchemy-supplier-csv-check' )
        );
    }
    return $links;
}

function wasc_pro_comparison_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    ?>
    <div class="wrap">
        <h1>Web Alchemy Supplier CSV Check: <?php esc_html_e( 'Free and Pro', 'web-alchemy-supplier-csv-check' ); ?></h1>
        <h2><?php esc_html_e( 'Free', 'web-alchemy-supplier-csv-check' ); ?></h2>
        <ul class="ul-disc">
            <li><?php esc_html_e( 'Check a local supplier CSV for a consistent set of columns and valid UTF-8 text.', 'web-alchemy-supplier-csv-check' ); ?></li>
            <li><?php esc_html_e( 'See the separator, row count and a preview before using your usual importer.', 'web-alchemy-supplier-csv-check' ); ?></li>
        </ul>
        <p><?php esc_html_e( 'The free features remain available without an account or license key.', 'web-alchemy-supplier-csv-check' ); ?></p>
        <h2>WA Product Feeds: <?php esc_html_e( 'separate paid plugin', 'web-alchemy-supplier-csv-check' ); ?></h2>
        <ul class="ul-disc">
            <li><?php esc_html_e( 'Map and import products from CSV, XML and XLSX in WooCommerce.', 'web-alchemy-supplier-csv-check' ); ?></li>
            <li><?php esc_html_e( 'Manage suppliers, schedule imports and generate public or private product feeds.', 'web-alchemy-supplier-csv-check' ); ?></li>
        </ul>
        <p><a class="button button-primary" href="<?php echo esc_url( 'https://www.webalchemy.online/produkty/wa-product-feeds/' ); ?>"><?php esc_html_e( 'View the paid plugin', 'web-alchemy-supplier-csv-check' ); ?></a></p>
        <h2><?php esc_html_e( 'Install Pro after purchase', 'web-alchemy-supplier-csv-check' ); ?></h2>
        <ol>
            <li><?php esc_html_e( 'Download the separate Pro ZIP from your Web Alchemy account.', 'web-alchemy-supplier-csv-check' ); ?></li>
            <li><?php esc_html_e( 'In WordPress, open Plugins, select Add Plugin and then Upload Plugin. Select the Pro ZIP and activate the plugin.', 'web-alchemy-supplier-csv-check' ); ?></li>
            <li><?php esc_html_e( 'Use the individual license issued for that purchase in the Pro plugin settings.', 'web-alchemy-supplier-csv-check' ); ?></li>
        </ol>
        <p><?php esc_html_e( 'Both plugins can be installed together. Free does not import or store a file, change product data or pass settings to Pro. Extract the purchased delivery archive and upload only the plugin ZIP inside its install directory.', 'web-alchemy-supplier-csv-check' ); ?></p>
    </div>
    <?php
}

if ( is_admin() ) {
    add_action( 'admin_menu', 'wasc_pro_comparison_menu' );
    add_filter(
        'plugin_action_links_' . plugin_basename( dirname( __DIR__ ) . '/web-alchemy-supplier-csv-check.php' ),
        'wasc_pro_comparison_links'
    );
}
