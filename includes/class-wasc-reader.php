<?php
/**
 * Bounded, read-only CSV parser for a local upload.
 */

defined( 'ABSPATH' ) || exit;

final class WASC_CSV_Reader {
	const MAX_BYTES   = 10485760;
	const MAX_ROWS    = 5000;
	const MAX_COLUMNS = 100;
	const MAX_FIELD   = 65536;
	const SAMPLE_SIZE = 8;

	public static function inspect( $stream ) {
		// Parse both dialects rather than counting separators inside quoted headers.
		$start   = "\xEF\xBB\xBF" === fread( $stream, 3 ) ? 3 : 0; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Read the optional BOM from a local CSV stream.
		$columns = array();
		$after   = $start;
		$dialect = ',';
		foreach ( array( ',', ';' ) as $delimiter ) {
			fseek( $stream, $start );
			$fields = fgetcsv( $stream, 0, $delimiter, '"', '' );
			if ( is_array( $fields ) && count( $fields ) > count( $columns ) ) {
				$columns = $fields;
				$after   = ftell( $stream );
				$dialect = $delimiter;
			}
		}
		fseek( $stream, $after );

		if ( ! $columns || count( $columns ) > self::MAX_COLUMNS ) {
			return new WP_Error( 'wasc_header_count', __( 'The CSV needs a header with 1 to 100 columns.', 'web-alchemy-supplier-csv-check' ) );
		}
		foreach ( $columns as $column ) {
			if ( ! self::valid_text( $column ) ) {
				return new WP_Error( 'wasc_header_text', __( 'Every column name must be UTF-8 text of at most 64 KiB.', 'web-alchemy-supplier-csv-check' ) );
			}
		}
		$columns = array_map( 'trim', $columns );
		if ( in_array( '', $columns, true ) || count( array_unique( $columns ) ) !== count( $columns ) ) {
			return new WP_Error( 'wasc_header_names', __( 'Column names must be nonempty and unique.', 'web-alchemy-supplier-csv-check' ) );
		}

		$total  = 0;
		$record = 1;
		$sample = array();
		while ( false !== ( $row = fgetcsv( $stream, 0, $dialect, '"', '' ) ) ) {
			++$record;
			if ( 1 === count( $row ) && '' === trim( (string) $row[0], " \t\r\n" ) ) {
				continue;
			}
			if ( ++$total > self::MAX_ROWS ) {
				return new WP_Error( 'wasc_row_limit', __( 'The CSV can contain at most 5,000 data rows.', 'web-alchemy-supplier-csv-check' ) );
			}
			if ( count( $row ) !== count( $columns ) ) {
				return new WP_Error(
					'wasc_row_width',
					sprintf(
						/* translators: 1: CSV record number (header counts as 1). 2: Expected field count. 3: Actual field count. */
						__( 'Record %1$d: expected %2$d fields, found %3$d.', 'web-alchemy-supplier-csv-check' ),
						$record,
						count( $columns ),
						count( $row )
					)
				);
			}
			foreach ( $row as $cell ) {
				if ( ! self::valid_text( $cell ) ) {
					return new WP_Error(
						'wasc_row_text',
						sprintf(
							/* translators: %d: CSV record number (header counts as 1). */
							__( 'Record %d contains a field that is not valid UTF-8 text or exceeds 64 KiB.', 'web-alchemy-supplier-csv-check' ),
							$record
						)
					);
				}
			}
			if ( count( $sample ) < self::SAMPLE_SIZE ) {
				$sample[ $record ] = array_map( array( self::class, 'preview_text' ), $row );
			}
		}
		if ( ! $total ) {
			return new WP_Error( 'wasc_empty', __( 'The CSV has a header but no data rows.', 'web-alchemy-supplier-csv-check' ) );
		}

		return array(
			'delimiter' => $dialect,
			'headers'   => array_map( array( self::class, 'preview_text' ), $columns ),
			'rows'      => $total,
			'sample'    => $sample,
		);
	}

	private static function valid_text( $value ) {
		return is_string( $value ) && strlen( $value ) <= self::MAX_FIELD
			&& false === strpos( $value, "\0" ) && 1 === preg_match( '//u', $value );
	}

	private static function preview_text( $value ) {
		if ( strlen( $value ) > 160 && preg_match( '/\A.{160}/us', $value, $prefix ) && $prefix[0] !== $value ) {
			return $prefix[0] . '...';
		}
		return $value;
	}
}
