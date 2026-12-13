<?php
/**
 * Guest bios block — one card per guest.
 *
 * Override: copy to yourtheme/drtalks-videos/partials/guests.php
 *
 * Available variables:
 *
 * @var array $m Video meta from drtalks_get_video_meta(). $m['guests'] is a list
 *               of guests, each: { slug, name, photo_url, bio, credentials, title }.
 *               Renders nothing when there are no guests.
 * @var bool  $anchor True on single video pages: gives each guest card an id
 *               (drtalks-guest-1, drtalks-guest-2, ...) so the names line under
 *               the title can jump to it.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$drtalks_guests = isset( $m['guests'] ) && is_array( $m['guests'] ) ? $m['guests'] : [];
if ( empty( $drtalks_guests ) ) {
	return;
}
?>
<div class="drtalks-guest-bios">
	<h2 class="drtalks-expert-heading drtalks-guest-heading">
		<?php echo esc_html( _n( 'Guest', 'Guests', count( $drtalks_guests ), 'drtalks-videos' ) ); ?>
	</h2>
	<?php foreach ( array_values( $drtalks_guests ) as $drtalks_guest_i => $drtalks_guest ) : ?>
		<?php if ( empty( $drtalks_guest['name'] ) ) { continue; } ?>
	<div class="drtalks-expert-card drtalks-guest-card"<?php if ( ! empty( $anchor ) ) : ?> id="<?php echo esc_attr( 'drtalks-guest-' . ( $drtalks_guest_i + 1 ) ); ?>"<?php endif; ?>>
		<?php if ( ! empty( $drtalks_guest['photo_url'] ) ) : ?>
		<img src="<?php echo esc_url( $drtalks_guest['photo_url'] ); ?>" alt="<?php echo esc_attr( $drtalks_guest['name'] ); ?>" class="drtalks-expert-photo">
		<?php endif; ?>
		<div class="drtalks-expert-info">
			<p class="drtalks-expert-name"><?php echo esc_html( $drtalks_guest['name'] ); ?></p>
			<?php if ( ! empty( $drtalks_guest['title'] ) ) : ?>
			<p class="drtalks-expert-title"><?php echo esc_html( $drtalks_guest['title'] ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $drtalks_guest['credentials'] ) ) : ?>
			<p class="drtalks-expert-credentials"><?php echo esc_html( $drtalks_guest['credentials'] ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $drtalks_guest['bio'] ) ) : ?>
			<div class="drtalks-expert-bio-text"><?php echo nl2br( esc_html( $drtalks_guest['bio'] ) ); ?></div>
			<?php endif; ?>
			<?php if ( ! empty( $drtalks_guest['slug'] ) ) : ?>
			<a href="<?php echo esc_url( 'https://drtalks.com/experts/' . rawurlencode( $drtalks_guest['slug'] ) ); ?>" class="drtalks-expert-profile-link" target="_blank" rel="noopener noreferrer">
				<?php /* translators: %s: guest name. */ printf( esc_html__( 'More from %s on DrTalks', 'drtalks-videos' ), esc_html( $drtalks_guest['name'] ) ); ?>
			</a>
			<?php endif; ?>
		</div>
	</div>
	<?php endforeach; ?>
</div>
