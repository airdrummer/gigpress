<div id=gp-artist-search-form class="filter-form gamma gig-pup">
<details id="filter-form" >
    <summary title="-- match titles/text ">search</summary>

    <form method="get" action="<?php echo esc_url( get_permalink() ); ?>" class="gp-artist-search-form">
<?php
        $form_keys = array('search', 'search_note', 'logic', 'gp_artist_genres', 'genres');
        foreach ($_GET as $key => $val) 
        {
            if (!in_array($key, $form_keys, true) && is_scalar($val)) 
            {
                echo '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr(wp_unslash($val)) . '">';
            }
        }
?>
    
        <input type="text" name="search" style="width:100%;"
               value="<?php echo esc_attr($atts['search'] ?: ''); ?>"
               placeholder='      enclose "phrase in quotes"'>    <br>
        <label>
            <input type="checkbox"
                   name="search_note"
                   value="1"
                   <?php checked($atts['search_note'] ?: '', '1'); ?> >
             search&nbsp;description&nbsp;too
        </label>
    <br>
        <select name="logic">
            <option value="OR" <?php selected(strtoupper($atts['logic'] ?: 'OR'), 'OR'); ?> >
                Match ANY word or genre
            </option>
            <option value="AND" <?php selected(strtoupper($atts['logic'] ?: 'OR'), 'AND'); ?> >
                Match ALL words and genres
            </option>
        </select>
    <br>
        <details id="genre-filter" open=""><summary>by genre</summary>
<?php
        gigpress_genre_checkboxes($atts['program_id'], false); 
?>
        </details>
        <button type="submit">Search</button>
        <br>
        <a href="<?php echo esc_url( get_permalink() ); ?>" class="clear-button">Clear all</a>
  </form>
</details>
</div>
<script>
    function openSearch(tax_tags) 
    {
        document.getElementById("filter-form").open = true;
        tax_tags.split(',').forEach(
            function(currentString) 
            {
                document.getElementById(currentString + "-filter").open = true;
            });
    }
    document.addEventListener("DOMContentLoaded", function() 
    {
        const ff  = document.querySelector('.filter-form');
        const hdr = document.querySelector('#masthead');
        if (ff && hdr) 
            hdr.appendChild(ff);
        else
            console.warn("filter-form not found");
    });
</script>
<style>
    .site-header .search-form 
    {
        display: none;
    }
</style>