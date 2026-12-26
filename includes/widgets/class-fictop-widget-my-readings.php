<?php
/**
 * Widget: how much the reader read
 *
 * @package Fictopolis
 * @since 1.0.83
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fictop_Widget_My_Readings extends Fictop_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'fictop_widget_my_readings',
			__( 'Fictopolis: my readings', 'fictopolis' ),
			__( 'Chapters, stories and words that the person read. It hides from who read nothing yet.', 'fictopolis' ),
			__( 'My readings', 'fictopolis' )
		);
	}

	/**
	 * Get what the widget shows.
	 *
	 * @param array $settings Settings.
	 * @return string HTML.
	 */
	protected function get_content( $settings ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		$user_id = fictop_get_effective_current_user_id();
		$totals  = $user_id ? Fictop_Member_Stats::get_reading_totals( $user_id ) : array( 'chapters' => 0 );
		if ( ! $totals['chapters'] ) {
			return '';
		}

		$html = '<dl class="fictop-widget-numbers">';
		foreach (
			array(
				'chapters' => __( 'chapters', 'fictopolis' ),
				'stories'  => __( 'finished stories', 'fictopolis' ),
				'words'    => __( 'words', 'fictopolis' ),
			) as $key => $label
		) {
			$html .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( number_format_i18n( $totals[ $key ] ) ) . '</dd></div>';
		}

		return $html . '</dl>';
	}
}
