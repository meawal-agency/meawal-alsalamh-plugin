<?php
/**
 * دوال مساعدة: قراءة ملفات موثوقة وتنقية CSS المحفوظ.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * قراءة ملف محلي من مجلد البلجن فقط (بدون الاعتماد فقط على file_get_contents على استضافات تقيّده).
 *
 * @param string $path مسار مطلق داخل ALSALAMH_PLUGIN_DIR.
 * @return string
 */
function alsalamh_plugin_read_local_file( $path ) {
	$path = wp_normalize_path( $path );
	$base = wp_normalize_path( ALSALAMH_PLUGIN_DIR );

	if ( strpos( $path, $base ) !== 0 ) {
		return '';
	}

	if ( ! is_readable( $path ) ) {
		return '';
	}

	if ( function_exists( 'file_get_contents' ) ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- قراءة ملف ثابت داخل البلجن فقط.
		$data = @file_get_contents( $path );
		if ( false !== $data && is_string( $data ) ) {
			return $data;
		}
	}

	$fp = @fopen( $path, 'rb' );
	if ( ! $fp ) {
		return '';
	}

	$data = '';
	while ( ! feof( $fp ) ) {
		$chunk = fread( $fp, 8192 );
		if ( false === $chunk ) {
			break;
		}
		$data .= $chunk;
	}
	fclose( $fp );

	return $data;
}

/**
 * تنقية CSS عند الحفظ: لا نستخدم wp_strip_all_tags لأنها تفسد محتوى CSS صالحاً (مثل > في selectors أو content).
 * المحتوى يُدخل من مدير له صلاحية manage_options.
 */
function alsalamh_plugin_sanitize_css( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}

	$value = str_replace( "\0", '', $value );
	$value = wp_check_invalid_utf8( $value, true );

	return $value;
}

/**
 * تنقية رقم واتساب: أرقام فقط مع تحويل شائع للأرقام السعودية المحلية إلى صيغة دولية.
 *
 * @param mixed $value القيمة من الحقل.
 * @return string أرقام فقط (بدون +) أو سلسلة فارغة إن لم يُدخل شيء صالح.
 */
function alsalamh_plugin_sanitize_whatsapp_phone( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}

	$value = str_replace( "\0", '', $value );
	$value = wp_check_invalid_utf8( $value, true );
	$digits = preg_replace( '/\D+/', '', $value );

	if ( ! is_string( $digits ) || '' === $digits ) {
		return '';
	}

	if ( 0 === strpos( $digits, '966', 0 ) ) {
		return $digits;
	}

	if ( strlen( $digits ) >= 10 && '0' === $digits[0] && '5' === $digits[1] ) {
		return '966' . substr( $digits, 1 );
	}

	if ( strlen( $digits ) === 9 && '5' === $digits[0] ) {
		return '966' . $digits;
	}

	return $digits;
}
