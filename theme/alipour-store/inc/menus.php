<?php
/** Lightweight footer menu walker.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

class Alipour_Menu_Walker extends Walker_Nav_Menu {
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul class="site-footer__list">';
	}
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$title   = apply_filters( 'the_title', $item->title, $item->ID );
		$target  = ! empty( $item->target ) ? ' target="' . esc_attr( $item->target ) . '"' : '';
		$rel     = ! empty( $item->xfn ) ? ' rel="' . esc_attr( $item->xfn ) . '"' : '';
		$current = ! empty( $item->current ) ? ' aria-current="page"' : '';
		$output .= '<li><a class="site-footer__link" href="' . esc_url( $item->url ) . '"' . $target . $rel . $current . '>' . esc_html( $title ) . '</a>';
	}
}
