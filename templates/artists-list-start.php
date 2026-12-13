<!-- begin gigpress artist-list-start-->
<?php

	if ($atts['genres']) // shortcode or query arg
	{
	 	echo "<h3 class=ctr>" . $selected_genres . "</h3>";
	}
	else if(!empty($srchstrgs) || !empty($selected_genres)) 
	{
		$n = count($programs);
		if ( $n > 0 )
			foreach($programs as $program) 
				if (in_array($program->artist_id, $excluded_ids))
						--$n;
		$srchstrgs = preg_replace('/^-\s*/', 'not ', $srchstrgs);
	    echo '<div class="aligncenter matching matched-names" title="search terms">';
		echo ($n ? $n . " program" . ($n >1 ? "s" : '')
			     : "no programs")
		  . " matching '" . implode("' " . strtolower($logic) . " '",
					                array_merge($srchstrgs, $selected_genres))
				    . "'";
	 	echo '<button class="top-viewall" style="float:right;top: 0.1em !important;" onclick="openSearch(\'genre\');">';
        echo "search again</button>";
        echo "</div><br class=clear-both>";
	}
?>
<!-- end gigpress artist-list-start-->
