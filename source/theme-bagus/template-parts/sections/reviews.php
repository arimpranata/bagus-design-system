<?php
/**
 * Guest reviews: swipeable quote cards over a parallax image.
 *
 * @package Bagus
 */

$d     = $args['data'];
$sites = bagus_data( 'review_sites' );
$more  = '';
foreach ( (array) $sites as $s ) {
	if ( 'Tripadvisor' === $s['label'] && $s['url'] ) {
		$more = $s['url'];
	}
}
?>
<section class="reviews section" id="reviews" aria-labelledby="reviews-title">
	<?php if ( ! empty( $d['image'] ) ) : ?>
		<div class="reviews__bg" aria-hidden="true" data-parallax="0.12"><?php echo bagus_img( $d['image'], '', array( 'sizes' => '100vw' ), 'full' ); // phpcs:ignore ?></div>
	<?php endif; ?>
	<div class="wrap">
		<?php bagus_heading( '', $d['title'], 'h2', 'reviews-title', 'center' ); ?>
		<?php
		$slides = array();
		$items  = (array) $d['items'];
		// Newest review first (left).
		usort( $items, fn( $a, $b ) => strtotime( (string) ( $b['date'] ?? '' ) ) <=> strtotime( (string) ( $a['date'] ?? '' ) ) );
		foreach ( $items as $r ) {
			$lang     = ! empty( $r['lang'] ) ? ' lang="' . esc_attr( $r['lang'] ) . '"' : '';
			$slides[] = '<figure class="review">'
				. '<span class="review__quote">' . bagus_icon( 'quote' ) . '</span>'
				. '<p class="review__title">' . esc_html( $r['title'] ) . '</p>'
				. '<blockquote class="review__text"' . $lang . '><p>' . esc_html( $r['text'] ) . '</p></blockquote>'
				. '<figcaption class="review__meta"><span class="review__avatar" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( $r['author'], 0, 1 ) ) ) . '</span>'
				. '<span><strong>' . esc_html( $r['author'] ) . '</strong>'
				. '<time datetime="' . esc_attr( $r['date'] ) . '">' . esc_html( date_i18n( get_option( 'date_format' ), strtotime( $r['date'] ) ) ) . '</time></span>'
				. ( ! empty( $r['source'] ) ? '<span class="review__source review__source--' . esc_attr( $r['source'] ) . '">'
					. ( ! empty( $r['rating'] ) ? '<span class="review__stars" role="img" aria-label="' . esc_attr( sprintf( /* translators: %d: stars */ __( '%d out of 5 stars', 'bagus' ), (int) $r['rating'] ) ) . '">' . str_repeat( '★', (int) $r['rating'] ) . '</span>' : '' )
					. ( ! empty( $r['url'] ) ? '<a href="' . esc_url( $r['url'] ) . '" target="_blank" rel="noopener nofollow">' : '<span>' )
					. esc_html( 'google' === $r['source'] ? 'Google' : 'Tripadvisor' )
					. ( ! empty( $r['url'] ) ? '</a>' : '</span>' ) . '</span>' : '' )
				. '</figcaption>'
				. '</figure>';
		}
		bagus_carousel( $d['title'], $slides, array( 'variant' => 'reviews' ) );
		?>
		<?php if ( $more ) : ?>
			<p class="center"><?php echo bagus_button( __( 'Write a review', 'bagus' ), $more, 'light' ); // phpcs:ignore ?></p>
		<?php endif; ?>
	</div>
</section>
