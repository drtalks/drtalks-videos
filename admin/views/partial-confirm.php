<?php
/**
 * The one confirmation dialog every screen shares. Filled in by app.js.
 *
 * @package DrTalksVideos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="drtv drtv-modal" id="drtv-confirm" hidden>
	<div class="drtv-dialog" role="dialog" aria-modal="true" aria-labelledby="drtv-confirm-title">
		<h2 class="drtv-h2" id="drtv-confirm-title"></h2>
		<p id="drtv-confirm-body"></p>
		<div class="drtv-row drtv-row--end">
			<button type="button" class="drtv-btn" id="drtv-confirm-no"></button>
			<button type="button" class="drtv-btn drtv-btn--danger" id="drtv-confirm-yes"></button>
		</div>
	</div>
</div>
