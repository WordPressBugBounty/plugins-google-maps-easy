<?php
if (empty($this->currentMap)) {
  return;
} ?>
<style type="text/css" id="gmpMapStyles_<?php echo esc_attr($this->currentMap['view_id']); ?>">
	#<?php echo esc_attr($this->currentMap['view_html_id']); ?> {
        width: <?php echo esc_attr($this->htmlOptions['width_full']); ?>;
        height: <?php echo esc_attr($this->htmlOptions['height_full']); ?>;
		<?php if (!empty($this->htmlOptions['align']) && $this->htmlOptions['align'] !== 'center') { ?>
			float: <?php echo esc_attr($this->htmlOptions['align']); ?>;
		<?php } ?>
		<?php if (!empty($this->htmlOptions['border'])) { ?>
			border: <?php echo esc_attr($this->htmlOptions['border']); ?>;
		<?php } ?>
		<?php if (!empty($this->htmlOptions['margin'])) { ?>
			margin: <?php echo esc_attr($this->htmlOptions['margin']); ?>;
		<?php } ?>
    }
	#gmapControlsNum_<?php echo esc_attr($this->currentMap['view_id']); ?> {
		width:<?php echo $this->htmlOptions['width_units'] === '%' ? '100%' : esc_attr($this->htmlOptions['width_full']); ?>
	}
	.gmpMapDetailsContainer#gmpMapDetailsContainer_<?php echo esc_attr($this->currentMap['view_id']); ?> {
		height:<?php echo esc_attr($this->htmlOptions['height_full']); ?>;
	}
	.gmp_MapPreview#<?php echo esc_attr($this->currentMap['view_html_id']); ?> {
		/*position:absolute;*/
		width: 100%;
	}
	#mapConElem_<?php echo esc_attr($this->currentMap['view_id']); ?>{
		width: <?php echo esc_attr($this->htmlOptions['width_full']); ?>;
		<?php
  // Alignment (shortcode/block/widget "align"): the float above is on the inner map, which always fills this
  // container, so nothing moved. The container carries the width, so it is placed instead, without wrapping text.
  if (!empty($this->htmlOptions['align']) && $this->htmlOptions['align'] === 'left') { ?>
			margin-left: 0; margin-right: auto;
		<?php } elseif (!empty($this->htmlOptions['align']) && $this->htmlOptions['align'] === 'right') { ?>
			margin-left: auto; margin-right: 0;
		<?php } elseif (!empty($this->htmlOptions['align']) && $this->htmlOptions['align'] === 'center') { ?>
			margin-left: auto; margin-right: auto;
		<?php } ?>
	}
    .gm-style .gm-style-iw-c{
        padding: 12px!important;
    }
	<?php if (isset($this->currentMap['params']['infownd_title_color'])) { ?>
		#<?php echo esc_attr($this->currentMap['view_html_id']); ?> .gmpInfoWindowtitle {
			color: <?php echo esc_attr($this->currentMap['params']['infownd_title_color']); ?> !important;
			font-size: <?php echo esc_attr($this->currentMap['params']['infownd_title_size']); ?>px !important;
		}
	<?php } ?>
    <?php // "Hide Tooltips of Markers" is done in core.marker.js (markers get no title): hiding .gm-style-iw-t here hid every info window of the page ?>
</style>
