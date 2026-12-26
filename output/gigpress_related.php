<?php

function gigpress_show_related_auto($content = '') {
	return gigpress_show_related(null, $content);
}

function gigpress_show_related( $args = [], $content = '' ) {
		
	global $is_excerpt, $wpdb, $gpo, $post;
	if( $is_excerpt == TRUE || !is_object($post) ) 
	{
		$is_excerpt = FALSE;
		return $content;
	} 
	else 
	{
		extract(shortcode_atts(array(
			'show-title-as' => 'title', // if related page title is the same as show, just link with button
			'scope'         => 'all',
			'sort'          => 'asc'
		), $args));
		
		$show_title_as = strtolower( sanitize_key($args['show-title-as']));
		$sort = gigpress_sanitize_sort(strtolower( sanitize_key($args['sort'])), $default = 'asc');

		// Date conditionals based on scope
		switch ( sanitize_key($args['scope'] )) 
		{
			case 'upcoming':
				$date_condition = ">= '" . GIGPRESS_NOW . "'";
				break;
			case 'past':
				$date_condition = "< '" . GIGPRESS_NOW . "'";
				break;
			case 'all':
			default:
				$date_condition = "IS NOT NULL";
		}		
		
		$artists_table = GIGPRESS_ARTISTS;
		$venues_table  = GIGPRESS_VENUES;
		$shows_table   = GIGPRESS_SHOWS;
		$tours_table   = GIGPRESS_TOURS;

		$shows = $wpdb->get_results(
			$wpdb->prepare(
				"
				SELECT * 
					FROM {$artists_table} AS a,
					     {$venues_table} as v,
					     {$shows_table} AS s 
					     LEFT JOIN {$tours_table} AS t 
					         ON s.show_tour_id = t.tour_id 
					WHERE show_related = %d 
					  AND show_expire {$date_condition}
					  AND show_status != 'deleted' 
					  AND s.show_artist_id = a.artist_id 
					  AND s.show_venue_id = v.venue_id 
					  ORDER BY show_date {$sort}, show_expire {$sort}, show_time {$sort}",
				$post->ID
			)
		);
	
		if ( $shows ) 
		{
			$shows_markup = [];
			$count = 0;
			$total_shows = count($shows);

			ob_start();
			foreach ($shows as $show) 
			{
				$count++;
				$showdata = gigpress_prepare($show, 'related');						
				include gigpress_template('related');
				if ( $gpo['output_schema_json'] == 'y' ) {
					$show_markup = gigpress_json_ld($showdata);
					array_push($shows_markup,$show_markup);
				}
			}
			$giginfo = ob_get_clean();
			
			if ( $gpo['related_position'] == "before" ) 
				$output = $giginfo . $content;
			else
				$output = $content . $giginfo;
			
			if ( ! empty( $shows_markup ) ) 
			{
				$output .= '<script type="application/ld+json">';
				if ( ! defined( "JSON_UNESCAPED_SLASHES" ) ) 
				{
					require_once( GIGPRESS_PLUGIN_DIR . 'lib/upgrade.php' );
					$output .= up_json_encode($shows_markup, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
				} 
				else
					$output .= json_encode($shows_markup, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

				$output .= '</script>';
			}
			
			return $output;
							
		} 
		else
			return $content;
	}
}
