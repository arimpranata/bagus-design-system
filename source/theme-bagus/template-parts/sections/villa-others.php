<?php
/**
 * Other room types, shown at the end of a room / villa page.
 *
 * @package Bagus
 */

$items = (array) ( $args['items'] ?? array() );
if ( ! $items ) {
	return;
}
$is_id = 0 === strpos( get_locale(), 'id' );
?>
<section class="villa-others alignfull" aria-labelledby="villa-others-title">
	<div class="wrap">
		<h2 class="villa-others__title" id="villa-others-title"><?php echo esc_html( $is_id ? 'Tipe Kamar Lainnya' : 'Other Room Types' ); ?></h2>
		<ul class="villa-others__list">
			<?php foreach ( $items as $v ) : ?>
				<?php
				$img  = (array) ( $v['images'][0] ?? array() );
				$size = '';
				foreach ( (array) ( $v['features'] ?? array() ) as $f ) {
					if ( preg_match( '/(\d+(?:[.,]\d+)?)\s*(?:m2|m²|sqm|sq\.?\s*m)\b/i', $f, $m ) ) {
						$size = $m[1] . ' m²';
						break;
					}
				}
				?>
				<li class="villa-others__item">
					<a class="villa-others__link" href="<?php echo esc_url( $v['url'] ?? '#' ); ?>">
						<span class="villa-others__media">
							<?php if ( ! empty( $img[0] ) ) : ?>
								<?php echo bagus_img( $img[0], $v['name'], array( 'sizes' => '(min-width: 1024px) 30vw, 80vw' ), 'bagus-wide' ); // phpcs:ignore ?>
							<?php endif; ?>
						</span>
						<span class="villa-others__name"><?php echo esc_html( $v['name'] ); ?></span>
						<?php if ( $size ) : ?>
							<span class="villa-others__size"><?php echo esc_html( $size ); ?></span>
						<?php endif; ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
