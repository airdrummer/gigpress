<!-- begin gigpress artist-list-end -->

<?php

	if( $atts['program_id'] or $atts['genres'] 
	    or !empty($srchstrgs) || !empty($selected_genres))
	{
		echo "<style type='text/css'>.hero-image { display: none; } </style>";
		echo "<div class='artist-list-end' >";
		echo "<a title='display all programs'"
            .    " alt='display all programs'"
            .  " style='float:right;top: 0.1em !important;'"
		    .  " class='viewall button'"
		    .   " href='" . get_permalink() . "'>"
		    .   "view all programs</a></div>";
	}
	
	include GIGPRESS_PLUGIN_DIR . '/scripts/showInfo.js';

	include GIGPRESS_PLUGIN_DIR . '/lib/details-popup.html';

?>
<!-- end gigpress artist-list-end -->
