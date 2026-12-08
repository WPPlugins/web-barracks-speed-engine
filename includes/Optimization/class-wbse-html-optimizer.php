<?php
/**
 * Conservative HTML whitespace removal.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine\Optimization;

defined( 'ABSPATH' ) || exit;

/**
 * Collapses whitespace outside elements whose contents are sensitive.
 */
class HtmlOptimizer {

	/**
	 * Minify HTML without rewriting script, style, pre, textarea, or code.
	 *
	 * @param string $html Document.
	 * @return string
	 */
	public static function minify( $html ) {
		if ( ! is_string( $html ) || '' === $html ) {
			return (string) $html;
		}

		$parts = preg_split(
			'#(<(?:script|style|pre|textarea|code)\b[^>]*>.*?</(?:script|style|pre|textarea|code)>)#is',
			$html,
			-1,
			PREG_SPLIT_DELIM_CAPTURE
		);

		if ( ! is_array( $parts ) ) {
			return $html;
		}

		$strip_comments = apply_filters( 'wbse_html_strip_comments', true );

		$output = '';

		foreach ( $parts as $index => $part ) {
			if ( 1 === $index % 2 ) {
				$output .= $part;
				continue;
			}

			if ( $strip_comments ) {
				// Strip HTML comments except conditional IE comments
				$part = preg_replace( '/<!--(?!\s*(?:\[if [^\]]+]|<!|>))(?:(?!-->).)*-->/s', '', (string) $part );
			}

			$part    = preg_replace( '/[ \t]*\n[ \t]*/', "\n", (string) $part );
			$part    = preg_replace( '/[ \t]{2,}/', ' ', (string) $part );
			$part    = preg_replace( '/>\s+</', '><', (string) $part );
			$output .= (string) $part;
		}

		$result = trim( (string) $output );

		return (string) apply_filters( 'wbse_html_minification_result', $result, $html );
	}
}
