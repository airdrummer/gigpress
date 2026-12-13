<?php

require_once WP_PLUGIN_DIR . '/gigpress/admin/handlers.php';

function gp_add_query_vars($qVars) // shortcode atts are lowercase
{
    $qVars[] = "artist";
    $qVars[] = "program_id";
    $qVars[] = "exclude";
    $qVars[] = "artist_order";
    $qVars[] = "genres";
    $qVars[] = "gp_artist_genres";
    $qVars[] = "logic";
    $qVars[] = "condensed";
    $qVars[] = "search";
    $qVars[] = "search_note";
    return $qVars;
}
// hook add_query_vars function into query_vars
add_filter('query_vars', 'gp_add_query_vars');

function gp_query_atts( $atts ) // query params override shortcode atts
{
    global $wp_query;
    $atts = (array)$atts;
    $out  = array();
    foreach($atts as $name => $default) 
        $out[$name] = $wp_query->query_vars[$name] ?? $default;
    return $out;
}

function gp_normalize_search_string($search_string)
{
    $search_string = wp_unslash((string) $search_string);
    // Handle double-slashed query_vars (e.g. \"this and that\")
    $search_string = str_replace('\"', '"', $search_string);
    // Decode HTML entities (&quot;, &#8220;, etc.) and normalize curly quotes
    $search_string = html_entity_decode($search_string, ENT_QUOTES, 'UTF-8');
    $search_string = str_replace(array("\u{201C}", "\u{201D}"), '"', $search_string);
    return sanitize_text_field($search_string);
}

function gp_parse_search_terms($search_string)
{
    $search_string = gp_normalize_search_string($search_string);
    $terms = array();
    // Extract phrases in quotes OR individual words
    // PREG_SET_ORDER keeps the match groups tied to the specific hit
    preg_match_all('/"([^"]+)"|(\S+)/', $search_string, $matches, PREG_SET_ORDER);

    foreach ($matches as $match) 
    {
        // Index 1 is the inner content of " "
        // Index 2 is the standalone word
        $term = !empty($match[1]) ? $match[1] : $match[2];
        if ($term !== '')
            $terms[] = $term;
    }

    return $terms;
}

function gigpress_programs($atts = null, $content = null) 
{
    global $wpdb;
    
    $atts = gp_query_atts( // url query params
                shortcode_atts(
                    array(
                        'artist'           => FALSE,
                        'program_id'       => FALSE,
                        'exclude'          => FALSE,
                        'artist_order'     => 'alpha',
                        'logic'            => 'OR',
                        'condensed'        => 0, // >0 = hide program descr.div
                        'genres'           => FALSE,
                        'gp_artist_genres' => array(),
                        'search'           => FALSE,
                        'search_note'      => FALSE
                    ), 
                    $atts,
                    'gigpress_programs'));

    if (!empty($atts['search']))
        $atts['search'] = gp_normalize_search_string($atts['search']);

    if($atts['artist'])
        $atts['program_id'] = $atts['artist'];
    if($atts['program_id'])
        $atts['program_id'] = absint($atts['program_id']);

    $excluded_ids    = $atts['exclude'] 
                            ? explode(",", sanitize_text_field($atts['exclude'])) 
                            : array();
    $selected_genres = $atts['genres']  
                            ? explode(",", sanitize_text_field($atts['genres'])) 
                            : array();
    $logic           = ($atts['logic'] && strtoupper($atts['logic']) === 'AND') 
                            ? 'AND' 
                            : 'OR';
    $condensed       = intval($atts['condensed']);

    ob_start(); // here b/c $content
    
    include gigpress_template('artists-search-form');

    $query       = "SELECT * FROM " . GIGPRESS_ARTISTS;
    $where_parts = array();
    $params      = array();
    $srchstrgs   = []; // list-start/end logic

    $has_search      = !empty($atts['search']);
    $has_genre_ids   = !empty($atts['gp_artist_genres']) && is_array($atts['gp_artist_genres']);
    $has_genre_slugs = !empty($atts['genres']);

    if ( $has_search || $has_genre_ids || $has_genre_slugs )
    {
        if ( $has_search )
        {
            $search_notes = !empty($atts['search_note']);
            $srchstrgs    = gp_parse_search_terms($atts['search']);

            foreach ( $srchstrgs as $srchstrg ) 
            {
                $like = '%' . $wpdb->esc_like( $srchstrg ) . '%';
                $where_parts[] = "(artist_name LIKE %s"
                                 . ($search_notes
                                    ? " OR program_notes LIKE %s)"
                                    : ")");
                $params[] = $like;
                if ( $search_notes ) 
                    $params[] = $like;
            }
        }

        if ( $has_genre_ids )
        {
            $selected_genre_ids = array_filter(array_map('absint', $atts['gp_artist_genres']));
            if ( !empty($selected_genre_ids) )
            {
                $genres     = gigpress_get_genre_terms($selected_genre_ids);
                $artist_ids = gigpress_get_genre_artist_ids($genres, $logic);
                if ( empty($artist_ids) )
                    $artist_ids = [0];

                $format        = implode( ',', array_fill( 0, count( $artist_ids ), '%d' ) );
                $where_parts[] = "(artist_id IN ($format))";
                $params        = array_merge($params, $artist_ids);

                $selected_genres = wp_list_pluck($genres, 'name'); // list-start/end logic
            }
            else
                $selected_genres = []; // list-start/end logic

            $atts['genres'] = false; // list-start/end logic
        }
        else if ( $has_genre_slugs )
        {
            $genres          = gigpress_genre_slugs_to_genres($selected_genres);
            $selected_genres = gigpress_genre_string( $genres, " $logic ");
            $artist_ids      = gigpress_get_genre_artist_ids($genres, $logic);
            if ( empty($artist_ids) )
                $artist_ids = [0];

            $format        = implode( ',', array_fill( 0, count( $artist_ids ), '%d' ) );
            $where_parts[] = "(artist_id IN ($format))";
            $params        = array_merge($params, $artist_ids);
        }
        else
            $selected_genres = []; // list-start/end logic

        $atts['program_id'] = false; // list-start/end logic

        if ( !empty($where_parts) )
            $query .= " WHERE " . implode(" $logic ", $where_parts);
    }
    else if ( $atts['program_id'] )
    {
        $query .= ' WHERE artist_id = %d';
        $params[] = $atts['program_id'];
        $selected_genres = [];    // list-start/end logic
        $atts['genres']  = false; // list-start/end logic
    }
    else
        echo $content;

    $query .= " ORDER BY " 
                . ( $atts['artist_order'] == 'alpha'
                     ? "artist_alpha" 
                     : "artist_order")
                . " ASC";
    if ( !empty($params) )
        $query = $wpdb->prepare( $query, ...$params );
    $programs = $wpdb->get_results($query);

    include gigpress_template('artists-list-start');
    
    if ( count($programs) > 0 )
    {
        foreach($programs as $program) 
        {
            if (in_array($program->artist_id, $excluded_ids))
                continue;

            $showdata = array();
            $showdata['artist']        = $program->artist_name;
            $showdata['artist_id']     = $program->artist_id;
            $showdata['artist_url']    = $program->artist_url;
            $showdata['program_notes'] = $program->program_notes;
            $showdata['genres']        = gigpress_artist_genre_string($program->artist_id);
    
            include gigpress_template('artists-list');

            echo '<hr style="margin-top:1em; clear:both;">';
        }
    }
    
    include gigpress_template('artists-list-end');
    
    echo('<!-- Generated by GigPress ' . GIGPRESS_VERSION . ' gigpress_programs -->
    ');
    
    return ob_get_clean();    
}