<?php
/**
 * Lightweight nav menu walker with clean markup and ARIA support.
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Minimal walker: list items with accessible links, no extra wrappers.
 */
class Mobile_Store_Nav_Walker extends Walker_Nav_Menu {

	/**
	 * Start an element output.
	 *
	 * @param string    $output            Used to append additional content.
	 * @param WP_Post   $data_object       Menu item data object.
	 * @param int       $depth             Depth of menu item.
	 * @param stdClass  $args              Menu arguments.
	 * @param int       $current_object_id Optional. ID of the current menu item.
	 * @return void
	 */
	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		$classes = empty( $data_object->classes ) ? array() : (array) $data_object->classes;

		$class_names = implode( ' ', array_filter( apply_filters( 'nav_menu_css_class', $classes, $data_object, $args, $depth ) ) );

		$output .= '<li' . ( $class_names ? ' class="' . esc_attr( $class_names ) . '"' : '' ) . '>';

		$atts          = array();
		$atts['href']  = ! empty( $data_object->url ) ? $data_object->url : '';
		$atts['class'] = 'ms-menu__link';

		if ( $data_object->current ) {
			$atts['aria-current'] = 'page';
		}

		$attributes = '';
		foreach ( $atts as $attr => $value ) {
			if ( ! empty( $value ) ) {
				$value       = ( 'href' === $attr ) ? esc_url( $value ) : esc_attr( $value );
				$attributes .= ' ' . $attr . '="' . $value . '"';
			}
		}

		$title = apply_filters( 'the_title', $data_object->title, $data_object->ID );

		$item_output  = isset( $args->before ) ? $args->before : '';
		$item_output .= '<a' . $attributes . '>';
		$item_output .= ( isset( $args->link_before ) ? $args->link_before : '' ) . esc_html( $title ) . ( isset( $args->link_after ) ? $args->link_after : '' );
		$item_output .= '</a>';
		$item_output .= isset( $args->after ) ? $args->after : '';

		$output .= apply_filters( 'walker_nav_menu_start_el', $item_output, $data_object, $depth, $args );
	}
}
