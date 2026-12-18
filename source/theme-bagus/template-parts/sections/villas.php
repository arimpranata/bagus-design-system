<?php
/**
 * Villas: cards with photo gallery, amenity icon list and Read More / Book Now.
 * Desktop: 3 + 2 grid (like the original layout). Phones: swipeable cards; the
 * card photo opens the full gallery in the lightbox (no nested swipe areas).
 *
 * Also used by the [bagus_section name="villas"] shortcode on inner pages.
 *
 * @package Bagus
 */

$d = $args['data'];
?>
<section class="villas section<?php echo count( $d['items'] ) <= 3 ? ' villas--few' : ''; ?>" id="villas" aria-labelledby="villas-title">
	<div class="wrap">
		<?php bagus_heading( '', $d['title'], 'h2', 'villas-title', 'center' ); ?>
		<p class="swipe-hint" aria-hidden="true"><span><?php echo esc_html( sprintf( /* translators: %d: number of villa types */ _n( 'Swipe to explore %d villa', 'Swipe to explore all %d villas', count( $d['items'] ), 'bagus' ), count( $d['items'] ) ) ); ?></span><?php echo bagus_icon( 'arrow-right' ); // phpcs:ignore ?></p>
		<?php
		$slides = array();
		foreach ( $d['items'] as $i => $v ) {
			ob_start();
			?>
			<article class="villa-card<?php echo empty( $v['images'] ) ? ' villa-card--nomedia' : ''; ?>" id="villa-<?php echo (int) $i; ?>" aria-labelledby="villa-<?php echo (int) $i; ?>-name">
				<?php $v['images'] = array_slice( (array) ( $v['images'] ?? array() ), 0, 10 ); // At most 10 photos per villa card. ?>
				<?php if ( $v['images'] ) : ?>
				<div class="villa-card__media">
					<?php
					$photos = array();
					foreach ( $v['images'] as $j => $img ) {
						$full     = bagus_image_attrs( $img[0], 'full' )['src'];
						$photos[] = '<figure class="media-slide"><a href="' . esc_url( $full ) . '" data-lightbox-item aria-label="' . esc_attr__( 'View larger image', 'bagus' ) . '">'
							. bagus_img( $img[0], $img[1], array( 'sizes' => '(min-width: 1024px) 33vw, 86vw' ) + ( $j ? array( 'fetchpriority' => 'low' ) : array() ), 'bagus-wide' )
							. '</a></figure>';
					}
					/* translators: %s: villa name */
					bagus_carousel( sprintf( __( '%s photos', 'bagus' ), $v['name'] ), $photos, array( 'variant' => 'media', 'lightbox' => true ) );
					?>
					<span class="villa-card__count" aria-hidden="true"><?php echo bagus_icon( 'expand' ); // phpcs:ignore ?><?php echo count( $v['images'] ); ?></span>
				</div>
				<?php endif; ?>
				<?php
				// Room size ("28 m2", "Villa size 83 sqm") becomes the badge; the rest are amenities.
				$size  = '';
				$feats = array();
				foreach ( (array) $v['features'] as $f ) {
					if ( ! $size && preg_match( '/(\d+(?:[.,]\d+)?)\s*(?:m2|m²|sqm|sq\.?\s*m)\b/i', $f, $m ) ) {
						$size = $m[1] . ' m²';
						continue;
					}
					$feats[] = trim( preg_replace( '/\s+/', ' ', $f ) );
				}
				$feats  = array_values( array_unique( array_filter( $feats ) ) );
				$is_id  = 0 === strpos( get_locale(), 'id' );
				$more_n = max( 0, count( $feats ) - 4 );
				?>
				<div class="villa-card__body">
					<div class="villa-card__top">
						<h3 class="villa-card__name" id="villa-<?php echo (int) $i; ?>-name"><a href="<?php echo esc_url( $v['url'] ); ?>"><?php echo esc_html( $v['name'] ); ?></a></h3>
						<?php if ( $size ) : ?>
							<span class="villa-card__size"><?php echo esc_html( $size ); ?></span>
						<?php endif; ?>
					</div>
					<?php if ( $feats ) : ?>
						<p class="villa-card__highlights">
							<?php foreach ( array_slice( $feats, 0, 3 ) as $k => $f ) : ?>
								<?php if ( $k ) : ?><span class="villa-card__dot" aria-hidden="true">•</span><?php endif; ?>
								<span class="<?php echo $k ? '' : 'is-lead'; ?>"><?php echo $k ? '' : bagus_icon( bagus_feature_icon( $f ) ); // phpcs:ignore ?><?php echo esc_html( $f ); ?></span>
							<?php endforeach; ?>
						</p>
					<?php endif; ?>
					<?php if ( ! empty( $v['text'] ) ) : ?>
						<p class="villa-card__text"><?php echo esc_html( wp_trim_words( $v['text'], 22 ) ); ?></p>
					<?php endif; ?>
					<?php if ( $feats ) : ?>
						<ul class="villa-card__amenities" id="villa-<?php echo (int) $i; ?>-amenities">
							<?php foreach ( $feats as $k => $f ) : ?>
								<li<?php echo $k > 3 ? ' class="is-more" hidden' : ''; ?> title="<?php echo esc_attr( $f ); ?>"><?php echo bagus_icon( 'check' ); // phpcs:ignore ?><span><?php echo esc_html( $f ); ?></span></li>
							<?php endforeach; ?>
						</ul>
						<?php if ( $more_n ) : ?>
							<button type="button" class="villa-card__more" aria-expanded="false" aria-controls="villa-<?php echo (int) $i; ?>-amenities" data-more="<?php echo esc_attr( sprintf( $is_id ? '+ %d fasilitas lainnya' : '+ %d more amenities', $more_n ) ); ?>" data-less="<?php echo esc_attr( $is_id ? 'Tampilkan lebih sedikit' : 'Show less' ); ?>"><span><?php echo esc_html( sprintf( $is_id ? '+ %d fasilitas lainnya' : '+ %d more amenities', $more_n ) ); ?></span><?php echo bagus_icon( 'chevron-down' ); // phpcs:ignore ?></button>
						<?php endif; ?>
					<?php endif; ?>
					<div class="villa-card__actions">
						<a class="villa-card__link" href="<?php echo esc_url( $v['url'] ); ?>"><span><?php esc_html_e( 'Read More', 'bagus' ); ?></span><?php echo bagus_icon( 'arrow-right' ); // phpcs:ignore ?></a>
						<?php echo bagus_button( __( 'Book Now', 'bagus' ), $v['book'], 'primary' ); // phpcs:ignore ?>
					</div>
				</div>
			</article>
			<?php
			$slides[] = ob_get_clean();
		}
		bagus_carousel( $d['title'], $slides, array( 'variant' => 'villas', 'progress' => true, 'class' => count( $slides ) <= 3 ? 'carousel--few' : '' ) );
		?>
	</div>
</section>
