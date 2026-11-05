<?php
/**
 * Server-side render for drtalks/video block.
 *
 * DrTalks_Block::render() holds the attribute handling; this file only escapes
 * its output with a scoped allow-list that keeps the player <iframe> intact.
 *
 * Note: DrTalks_Block::register() passes `render_callback`, which takes
 * precedence over this file in register_block_type_from_metadata(), so this
 * template is a fallback for registrations that rely on block.json alone.
 *
 * @var array $attributes
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo wp_kses( DrTalks_Block::render( (array) $attributes ), drtalks_block_allowed_html() );
