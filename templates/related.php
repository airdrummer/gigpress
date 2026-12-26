 <!-- start related -->
<?php 
	$date_mysql_format = '%Y-%m-%d';
	$monthnames = array("0", "january", "february", "march", "april", "may", "june", "july", "august", "september", "october", "november", "december");
    $eventdtarray = explode("-", $showdata['date_mysql']);
    $yr  = $eventdtarray['0'];
    $mo  = intval($eventdtarray['1']);
    $day = intval($eventdtarray['2']);
    $monthname = $monthnames[$mo];
?>
<div class="gigpress-related-show <?php echo $showdata['status']; ?>">
<?php 
if ( $count == 1 ) //only output title on 1st date
{
	echo '<a title="click to view full program info" 
	            href="/programs-repertoire/?condensed=0&program_id=' . $showdata['artist_id'] . '">';
    if ($show_title_as == 'button' )
        echo '<button class="top-viewall floatright">view program info</button>';
    else
	   	echo '<h2 class="progtitle">'.  bc_bankhead($showdata['artist']). '</h2>';
	echo '</a>';
	
	if($showdata['tour']) 
	{ 
			if($gpo['tour_label'] != '')
  				echo wptexturize($gpo['tour_label']). ':';
		    echo '<div class=floatright>' . $showdata['tour'] . '</div>'; 
    }
}
?>
	<hr class=cb>
	<div class="info-left gig-info" style='margin-top: -1em;' >
	    <div class=gig-date >
    		<?php echo $day . ' ' . $monthname . ' ' . $yr; if($showdata['end_date']) : ?> - <?php echo $showdata['end_date'];  endif;  if($showdata['time']) : ?>,
    		<?php echo $showdata['time']; endif;?>
	    </div>  
	    <br>
	    <div class=gig-venue>
            <?php echo $showdata['venue']; ?>,<br>
            <?php if(!empty($showdata['address'])) :  echo $showdata['address'] . '<br>'; endif; ?>
            <?php echo $showdata['city'] .', '. $showdata['state']; ?>
		    <?php if(!empty($gpo['display_country'])
		 		    | $showdata['country'] != 'United States' ) : 
		 			echo ' <br>'. $showdata['country']; 
		 	      endif; ?> 
	    </div>
	</div>
<?php if ($gpo['related_heading'] && $count == 1) : ?>
    <div class="info-right">
    	<?php if($showdata['venue_phone']) : ?>	
    			<?php _e("Venue phone", "gigpress"); ?>: <?php echo $showdata['venue_phone']; ?>
    	<?php endif; ?>
    
    	<?php if($showdata['price']) : ?>		<br>
    			<?php _e("Admission", "gigpress"); ?>: <?php echo $showdata['price']; ?>
    	<?php endif; ?>	
    
    	<?php if($showdata['admittance']) : ?>	<br>
    			<?php _e("Age restrictions", "gigpress"); ?>: <?php echo $showdata['admittance']; ?>
    	<?php endif; ?>
    
    	<?php if($showdata['ticket_phone']) : ?>	<br>
    			<?php _e("Box office", "gigpress"); ?>: <?php echo $showdata['ticket_phone']; ?>
    	<?php endif; ?>
    
    	<?php if($showdata['external_link']) : ?>	
    		<br><!-- start external_link -->
    		<div class="info-right external-link">
    			<?php echo $showdata['external_link']; ?>
    		</div> <!-- end external_link -->
    	<?php endif; ?>
    </div>
<?php endif; ?>

<?php if($showdata['notes']) : ?>	<!-- start gig-note -->
	<div class="gig-note" style="display:block;" id="gignote-<?php echo $showdata['id']; ?>" >
			<?php echo $showdata['notes']; ?>
		</div>
	<br class=cb> <!-- end gig-note -->
<?php endif; ?>

<?php if($showdata['date_mysql'] >= GIGPRESS_NOW) :  ?> <!--Only show these links if this show is in the future --- $scope != 'past' dont cut it -->
	<div class="gig-info info-right tc-links" style="text-align:center; margin-top:-2em;" > <!-- start tix/cal links in right div -->
		<?php if($showdata['ticket_link']) : echo $showdata['ticket_link'] . '<br>'; endif; ?>   <!-- ticket_link -->
		<?php echo $showdata['gcal']; ?>
		<?php echo $showdata['ical']; ?>
	</div> <!-- end tix/cal links right -->
<?php endif; ?> 

</div>
<br>
