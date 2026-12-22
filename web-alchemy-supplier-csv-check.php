<?php
/**
 * Plugin Name: Web Alchemy Supplier CSV Check
 * Description: Check the structure of a supplier CSV and preview its rows without importing products.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: Web Alchemy
 * Author URI: https://www.webalchemy.online/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: web-alchemy-supplier-csv-check
 */

defined( 'ABSPATH' ) || exit;

if ( is_admin() ) {
	require_once __DIR__ . '/includes/class-wasc-reader.php';
	require_once __DIR__ . '/includes/pro-comparison.php';

	final class WASC_Supplier_CSV_Admin {
		private static $result = null;

		public static function register() {
			$hook = add_management_page(
				__( 'Supplier CSV Check', 'web-alchemy-supplier-csv-check' ),
				__( 'Supplier CSV Check', 'web-alchemy-supplier-csv-check' ),
				'manage_options',
				'web-alchemy-supplier-csv-check',
				array( self::class, 'render' )
			);
			if ( $hook ) {
				add_action( 'load-' . $hook, array( self::class, 'load' ) );
			}
		}

		private static function error( $message ) {
			self::$result = new WP_Error( 'wasc_upload', $message );
		}

		public static function load() {
			wp_register_style( 'wasc-admin', false, array(), '1.0.0' );
			wp_enqueue_style( 'wasc-admin' );
			wp_add_inline_style(
				'wasc-admin',
				'.wasc-main{max-width:72rem}.wasc-upload input{max-width:100%}.wasc-preview{max-width:100%;overflow-x:auto}.wasc-preview:focus-visible{outline:2px solid #2271b1;outline-offset:2px}.wasc-preview th,.wasc-preview td{min-width:7rem;white-space:pre-wrap;overflow-wrap:anywhere}.wasc-preview th[scope=row]{min-width:3rem}'
			);

			if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
				return;
			}
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You cannot check CSV files.', 'web-alchemy-supplier-csv-check' ), '', array( 'response' => 403 ) );
			}
			check_admin_referer( 'wasc_check_csv' );

			if ( ! isset( $_FILES['wasc_csv']['name'], $_FILES['wasc_csv']['tmp_name'], $_FILES['wasc_csv']['error'] )
				|| ! is_string( $_FILES['wasc_csv']['name'] )
				|| ! is_string( $_FILES['wasc_csv']['tmp_name'] )
				|| ! is_int( $_FILES['wasc_csv']['error'] )
			) {
				self::error( __( 'Choose a CSV file.', 'web-alchemy-supplier-csv-check' ) );
				return;
			}
			if ( UPLOAD_ERR_OK !== $_FILES['wasc_csv']['error'] ) {
				self::error( __( 'The file did not upload. Check the upload size limit and try again.', 'web-alchemy-supplier-csv-check' ) );
				return;
			}

			$name = sanitize_file_name( wp_unslash( $_FILES['wasc_csv']['name'] ) );
			if ( 'csv' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
				self::error( __( 'Choose a file with the .csv extension.', 'web-alchemy-supplier-csv-check' ) );
				return;
			}
			// PHP supplies the temporary path; it must still identify an HTTP upload.
			$tmp = $_FILES['wasc_csv']['tmp_name']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Do not alter the verified temporary path.
			if ( ! is_uploaded_file( $tmp ) ) {
				self::error( __( 'This file is not a valid upload.', 'web-alchemy-supplier-csv-check' ) );
				return;
			}
			$size = filesize( $tmp );
			if ( false === $size || $size > WASC_CSV_Reader::MAX_BYTES ) {
				self::error( __( 'The CSV file must be 10 MiB or smaller.', 'web-alchemy-supplier-csv-check' ) );
				return;
			}

			// Read only the PHP upload stream; do not move it to the Media Library or retain a copy.
			$stream = fopen( $tmp, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV requires a stream from the verified PHP upload.
			if ( ! $stream ) {
				self::error( __( 'The CSV file could not be opened.', 'web-alchemy-supplier-csv-check' ) );
				return;
			}
			try {
				self::$result = WASC_CSV_Reader::inspect( $stream );
			} finally {
				fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the verified PHP upload stream.
			}
		}

		public static function render() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			$limit = min( wp_max_upload_size(), WASC_CSV_Reader::MAX_BYTES );
			?>
			<div class="wrap wasc-main">
				<h1><?php esc_html_e( 'Supplier CSV Check', 'web-alchemy-supplier-csv-check' ); ?></h1>
				<form action="<?php echo esc_url( admin_url( 'tools.php?page=web-alchemy-supplier-csv-check' ) ); ?>" method="post" enctype="multipart/form-data" class="wasc-upload">
					<?php wp_nonce_field( 'wasc_check_csv' ); ?>
					<p><label for="wasc_csv"><?php esc_html_e( 'Supplier CSV file', 'web-alchemy-supplier-csv-check' ); ?></label></p>
					<input type="file" name="wasc_csv" id="wasc_csv" accept=".csv,text/csv" aria-describedby="wasc-file-hint" required>
					<p id="wasc-file-hint" class="description">
						<?php
						/* translators: %s: Maximum accepted file size, e.g. 10 MB. */
						printf( esc_html__( 'UTF-8, comma or semicolon separator, maximum %s.', 'web-alchemy-supplier-csv-check' ), esc_html( size_format( $limit ) ) );
						?>
					</p>
					<?php submit_button( __( 'Check CSV', 'web-alchemy-supplier-csv-check' ), 'primary', 'wasc_submit' ); ?>
				</form>
				<?php
				if ( is_wp_error( self::$result ) ) {
					wp_admin_notice( esc_html( self::$result->get_error_message() ), array( 'type' => 'error', 'attributes' => array( 'role' => 'alert' ) ) );
				} elseif ( is_array( self::$result ) ) {
					self::render_result( self::$result );
				}
				?>
				<p><a href="<?php echo esc_url( wasc_pro_comparison_url() ); ?>"><?php esc_html_e( 'Compare Free and Pro', 'web-alchemy-supplier-csv-check' ); ?></a></p>
			</div>
			<?php
		}

		private static function render_result( $result ) {
			$headers = $result['headers'];
			$sample  = $result['sample'];
			?>
			<h2 id="wasc-result-title"><?php esc_html_e( 'CSV preview', 'web-alchemy-supplier-csv-check' ); ?></h2>
			<p><?php esc_html_e( 'The CSV structure passed. No products were imported or changed.', 'web-alchemy-supplier-csv-check' ); ?></p>
			<p>
				<?php
				printf(
					/* translators: 1: Number of rows. 2: Number of columns. 3: CSV separator name. */
					esc_html__( 'Data rows: %1$s. Columns: %2$s. Separator: %3$s.', 'web-alchemy-supplier-csv-check' ),
					esc_html( number_format_i18n( $result['rows'] ) ),
					esc_html( number_format_i18n( count( $headers ) ) ),
					';' === $result['delimiter']
						? esc_html__( 'semicolon', 'web-alchemy-supplier-csv-check' )
						: esc_html__( 'comma', 'web-alchemy-supplier-csv-check' )
				);
				?>
			</p>
			<p>
				<?php
				printf(
					/* translators: %s: Number of rows in the preview. */
					esc_html( _n( 'Showing the first %s data row.', 'Showing the first %s data rows.', count( $sample ), 'web-alchemy-supplier-csv-check' ) ),
					esc_html( number_format_i18n( count( $sample ) ) )
				);
				?>
			</p>
			<div class="wasc-preview" role="region" aria-labelledby="wasc-result-title" tabindex="0">
				<table class="widefat striped">
					<thead><tr>
						<th scope="col"><?php esc_html_e( 'Record', 'web-alchemy-supplier-csv-check' ); ?></th>
						<?php foreach ( $headers as $label ) : ?>
							<th scope="col"><?php echo esc_html( $label ); ?></th>
						<?php endforeach; ?>
					</tr></thead>
					<tbody>
						<?php foreach ( $sample as $record => $cells ) : ?>
							<tr>
								<th scope="row"><?php echo esc_html( number_format_i18n( $record ) ); ?></th>
								<?php foreach ( $cells as $cell ) : ?>
									<td><?php echo esc_html( $cell ); ?></td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php
		}
	}

	add_action( 'admin_menu', array( WASC_Supplier_CSV_Admin::class, 'register' ) );
}
