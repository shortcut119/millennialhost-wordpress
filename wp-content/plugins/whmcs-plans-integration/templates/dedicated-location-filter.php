<?php
/**
 * Dedicated server Location filter buttons. Driven by Whmcs_Location_Registry (admin settings).
 * Use shortcode [whmcs_dedicated_location_filter]. Structure matches dedicated-script.js expectations.
 *
 * @var array  $dedicated_locations From Whmcs_Location_Registry::get_locations('dedicated')
 * @var string $uploads_url         Base URL for flag images
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$loc_count = count( $dedicated_locations );
$show_more = $loc_count > 3;
$expand_svg = '<svg class="skyrise_company-city-filter-expand-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"></path></svg>';
?>
<div class="whmcs-dedicated-location-filter">
	<button type="button" class="skyrise_company-city-filter-btn active" data-city-filter="usa-all">All</button>
	<?php
	$btn_index = 0;
	foreach ( $dedicated_locations as $loc_key => $loc ) :
		$label = ! empty( $loc['country'] ) ? $loc['country'] : ( ! empty( $loc['city'] ) ? $loc['city'] : str_replace( '_', ' ', $loc_key ) );
		$flag = ! empty( $loc['flag'] ) ? $loc['flag'] : $loc_key;
		$flag_ext = ( strpos( $flag, '.' ) !== false ) ? '' : '.png';
		$flag_url = esc_url( $uploads_url . '/' . $flag . $flag_ext );
		$hidden = $show_more && $btn_index >= 3 ? ' city-filter-hidden-tab' : '';
		?>
		<button type="button" class="skyrise_company-city-filter-btn<?php echo esc_attr( $hidden ); ?>" data-city-filter="<?php echo esc_attr( $loc_key ); ?>">
			<img src="<?php echo $flag_url; ?>" alt="<?php echo esc_attr( $label ); ?>" class="skyrise_company-city-filter-flag" loading="lazy" aria-hidden="true">
			<?php echo esc_html( $label ); ?>
		</button>
		<?php
		$btn_index++;
	endforeach;
	?>
	<?php if ( $show_more ) : ?>
	<button type="button" class="skyrise_company-city-filter-show-more" id="skyrise_company-city-filter-showMore" aria-expanded="false">
		Tap to show more <?php echo $expand_svg; ?>
	</button>
	<?php endif; ?>
</div>
