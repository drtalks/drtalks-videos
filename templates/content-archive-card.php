<?php
/**
 * Single archive video card.
 *
 * Override: copy to yourtheme/drtalks-videos/content-archive-card.php
 *
 * Available variables:
 *
 * @var int    $post_id
 * @var string $title
 * @var string $permalink
 * @var string $thumbnail
 * @var string $duration      Pre-formatted MM:SS string (may be empty).
 * @var string $expert_name
 * @var string $expert_photo  URL (may be empty).
 * @var array  $guests        Each item: ['name'=>string,'photo_url'=>string,...].
 * @var string $title_tag     Heading tag for the title: h2 on the video page, h3 in a row under another heading.
 * @var bool   $external      True when the card opens the video on DrTalks.com (the video page is turned off).
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Themes that override this file from an older version call it without these.
$drtalks_title_tag = isset( $title_tag ) && in_array( $title_tag, [ 'h2', 'h3', 'h4' ], true ) ? $title_tag : 'h2';
$drtalks_external  = ! empty( $external );

// Build a flat list of all people: host first, then guests.
$drtalks_people = [];
if ( ! empty( $expert_name ) ) {
	$drtalks_people[] = [
		'name'  => $expert_name,
		'photo' => $expert_photo,
	];
}
foreach ( (array) $guests as $drtalks_guest ) {
	$drtalks_people[] = [
		'name'  => isset( $drtalks_guest['name'] )      ? (string) $drtalks_guest['name']      : '',
		'photo' => isset( $drtalks_guest['photo_url'] ) ? (string) $drtalks_guest['photo_url'] : '',
	];
}

// Avatar stack: show up to 4, badge for the rest.
$drtalks_max_avatars   = 4;
$drtalks_visible       = array_slice( $drtalks_people, 0, $drtalks_max_avatars );
$drtalks_extra_count   = count( $drtalks_people ) - count( $drtalks_visible );

// Combined names label: "John Doe & Jane Doe & Dr. Smith"
$drtalks_all_names = array_filter( array_column( $drtalks_people, 'name' ) );
if ( count( $drtalks_all_names ) === 1 ) {
	$drtalks_names_label = reset( $drtalks_all_names );
} elseif ( count( $drtalks_all_names ) === 2 ) {
	$drtalks_names_label = implode( ' & ', $drtalks_all_names );
} elseif ( count( $drtalks_all_names ) > 2 ) {
	$drtalks_first_two   = array_slice( $drtalks_all_names, 0, 2 );
	$drtalks_names_label = implode( ' & ', $drtalks_first_two ) . ' & ' . ( count( $drtalks_all_names ) - 2 ) . ' more';
} else {
	$drtalks_names_label = '';
}
?>
<article class="drtalks-video-card">
	<a href="<?php echo esc_url( $permalink ); ?>" class="drtalks-card-link"<?php echo $drtalks_external ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>

		<div class="drtalks-card-thumbnail">
			<?php if ( $thumbnail ) : ?>
			<img src="<?php echo esc_url( $thumbnail ); ?>"
				alt=""
				loading="lazy">
			<?php else : ?>
			<div class="drtalks-card-thumbnail-placeholder"></div>
			<?php endif; ?>
			<?php if ( $duration ) : ?>
			<span class="drtalks-card-duration"><span class="drtalks-sr-only"><?php esc_html_e( 'Length:', 'drtalks-videos' ); ?> </span><?php echo esc_html( $duration ); ?></span>
			<?php endif; ?>
		</div>

		<div class="drtalks-card-body">
			<<?php echo esc_html( $drtalks_title_tag ); ?> class="drtalks-card-title"><?php echo esc_html( $title ); ?></<?php echo esc_html( $drtalks_title_tag ); ?>>

			<?php if ( ! empty( $drtalks_people ) ) : ?>
			<div class="drtalks-card-people">
				<div class="drtalks-card-avatars">
					<?php foreach ( $drtalks_visible as $drtalks_person ) :
						$drtalks_pname  = $drtalks_person['name'];
						$drtalks_pphoto = $drtalks_person['photo'];
					?>
					<?php if ( $drtalks_pphoto ) : ?>
					<img class="drtalks-card-avatar"
						src="<?php echo esc_url( $drtalks_pphoto ); ?>"
						alt="<?php echo esc_attr( $drtalks_pname ); ?>"
						loading="lazy"
						title="<?php echo esc_attr( $drtalks_pname ); ?>">
					<?php else : ?>
					<span class="drtalks-card-avatar drtalks-card-avatar--initials"
						aria-hidden="true"
						title="<?php echo esc_attr( $drtalks_pname ); ?>">
						<?php echo esc_html( mb_strtoupper( mb_substr( $drtalks_pname, 0, 1 ) ) ); ?>
					</span>
					<?php endif; ?>
					<?php endforeach; ?>
					<?php if ( $drtalks_extra_count > 0 ) : ?>
					<span class="drtalks-card-avatar drtalks-card-avatar--more">+<?php echo (int) $drtalks_extra_count; ?></span>
					<?php endif; ?>
				</div>
				<?php if ( $drtalks_names_label ) : ?>
				<span class="drtalks-card-people-names"><?php echo esc_html( $drtalks_names_label ); ?></span>
				<?php endif; ?>
			</div>
			<?php endif; ?>
		</div>

	</a>
</article>
