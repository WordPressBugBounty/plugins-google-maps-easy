<?php
if (empty($this->data['width'])) {
  $this->data['width'] = '100%';
}
if (empty($this->data['img_width'])) {
  $this->data['img_width'] = 175;
}
if (empty($this->data['img_height'])) {
  $this->data['img_height'] = 175;
}
?>
<div class="gmpWidgetRow gmpMapRow">
	<div class="gmpWidgetRowCell gmpFirstCell">
		<label for="<?php echo esc_attr($this->widget->get_field_id('id')); ?>"><?php _e('Select map', GMP_LANG_CODE); ?>:</label>
	</div>
	<div class="gmpWidgetRowCell gmpLastCell">
		<?php echo htmlGmp::wpKsesHtml(
    htmlGmp::selectbox($this->widget->get_field_name('id'), [
      'attrs' => 'id="' . esc_attr($this->widget->get_field_id('id')) . '"',
      'value' => isset($this->data['id']) ? esc_attr($this->data['id']) : 0,
      'options' => $this->mapsOpts,
    ]),
  ); ?>
		<?php if (count($this->mapsOpts) <= 1 && current_user_can(frameGmp::_()->getModule('adminmenu')->getMainCap())) { ?>
			<p><a href="<?php echo esc_url(frameGmp::_()->getModule('options')->getTabUrl('gmap_add_new')); ?>" target="_blank"><?php echo esc_html__('Create a map in Easy Google Maps', GMP_LANG_CODE); ?></a></p>
		<?php } ?>
	</div>
</div>
<div class="gmpWidgetRow">
	<div class="gmpWidgetRowCell gmpFirstCell">
		<label for="<?php echo esc_attr($this->widget->get_field_id('width')); ?>"><?php _e('Widget Map width', GMP_LANG_CODE); ?>:</label>
	</div>
	<div class="gmpWidgetRowCell gmpLastCell">
		<?php echo htmlGmp::wpKsesHtml(
    htmlGmp::text($this->widget->get_field_name('width'), [
      'attrs' => 'id="' . esc_attr($this->widget->get_field_id('width')) . '"',
      'value' => isset($this->data['width']) ? esc_attr($this->data['width']) : '100%',
    ]),
  ); ?>
		<i class="supsystic-info"><?php _e('in % or px, for example, 100% or 200px', GMP_LANG_CODE); ?></i>
	</div>
</div>
<div class="gmpWidgetRow">
	<div class="gmpWidgetRowCell gmpFirstCell">
		<label for="<?php echo esc_attr($this->widget->get_field_id('height')); ?>"><?php _e('Widget Map height', GMP_LANG_CODE); ?>:</label>
	</div>
	<div class="gmpWidgetRowCell gmpLastCell">
		<?php echo htmlGmp::wpKsesHtml(
    htmlGmp::text($this->widget->get_field_name('height'), [
      'attrs' => 'id="' . esc_attr($this->widget->get_field_id('height')) . '"',
      'value' => isset($this->data['height']) ? esc_attr($this->data['height']) : '',
    ]),
  ); ?>
		<i class="supsystic-info"><?php _e('in px, for example, 200 or 400', GMP_LANG_CODE); ?></i>
	</div>
</div>
<div class="gmpWidgetRow">
	<div class="gmpWidgetRowCell gmpFirstCell">
		<label for="<?php echo esc_attr($this->widget->get_field_id('align')); ?>"><?php _e('Alignment', GMP_LANG_CODE); ?>:</label>
	</div>
	<div class="gmpWidgetRowCell gmpLastCell">
		<?php echo htmlGmp::wpKsesHtml(
    htmlGmp::selectbox($this->widget->get_field_name('align'), [
      'attrs' => 'id="' . esc_attr($this->widget->get_field_id('align')) . '"',
      'value' => isset($this->data['align']) ? esc_attr($this->data['align']) : '',
      'options' => [
        '' => esc_html__('Default', GMP_LANG_CODE),
        'left' => esc_html__('Left', GMP_LANG_CODE),
        'center' => esc_html__('Center', GMP_LANG_CODE),
        'right' => esc_html__('Right', GMP_LANG_CODE),
        'none' => esc_html__('None', GMP_LANG_CODE),
      ],
    ]),
  ); ?>
	</div>
</div>
<div class="gmpWidgetRow">
	<div class="gmpWidgetRowCell gmpFirstCell">
		<label for="<?php echo esc_attr($this->widget->get_field_id('map_center')); ?>"><?php _e('Map Center', GMP_LANG_CODE); ?>:</label>
	</div>
	<div class="gmpWidgetRowCell gmpLastCell">
		<?php echo htmlGmp::wpKsesHtml(
    htmlGmp::text($this->widget->get_field_name('map_center'), [
      'attrs' => 'id="' . esc_attr($this->widget->get_field_id('map_center')) . '"',
      'value' => isset($this->data['map_center']) ? esc_attr($this->data['map_center']) : '',
    ]),
  ); ?>
		<i class="supsystic-info"><?php _e('Set coords, separated by semicolons or marker id', GMP_LANG_CODE); ?></i>
	</div>
</div>
<div class="gmpWidgetRow">
	<div class="gmpWidgetRowCell gmpFirstCell">
		<label for="<?php echo esc_attr($this->widget->get_field_id('zoom')); ?>"><?php _e('Map Zoom', GMP_LANG_CODE); ?>:</label>
	</div>
	<div class="gmpWidgetRowCell gmpLastCell">
		<?php echo htmlGmp::wpKsesHtml(
    htmlGmp::text($this->widget->get_field_name('zoom'), [
      'attrs' => 'id="' . esc_attr($this->widget->get_field_id('zoom')) . '"',
      'value' => isset($this->data['zoom']) ? esc_attr($this->data['zoom']) : '',
    ]),
  ); ?>
		<i class="supsystic-info"><?php _e('Set zoom level from 1 to 21', GMP_LANG_CODE); ?></i>
	</div>
</div>
<div class="gmpWidgetRow">
	<div class="gmpWidgetRowCell gmpFirstCell">
		<label for="<?php echo esc_attr($this->widget->get_field_id('display_as_img')); ?>"><?php _e('Display as image', GMP_LANG_CODE); ?></label>
	</div>
	<div class="gmpWidgetRowCell gmpLastCell">
		<?php echo htmlGmp::wpKsesHtml(
    htmlGmp::checkbox($this->widget->get_field_name('display_as_img'), [
      'attrs' => 'id="' . esc_attr($this->widget->get_field_id('display_as_img')) . '"',
      'checked' => !empty($this->data['display_as_img']),
    ]),
  ); ?>
		<br />
		<i class="supsystic-info"><?php _e('Map will be displayed as image at sidebar, on click - will be opened in popup', GMP_LANG_CODE); ?></i>
		<div class="gmpWidgetSuboptions" id="<?php echo esc_attr($this->widget->get_field_id('img_params_shell')); ?>" style="display: none;">
			<div class="gmpWidgetSuboptionsCell">
				<label for="<?php echo esc_attr($this->widget->get_field_id('img_width')); ?>"><?php _e('Image width (in px)', GMP_LANG_CODE); ?>:</label>
				<?php echo htmlGmp::wpKsesHtml(
      htmlGmp::text($this->widget->get_field_name('img_width'), [
        'attrs' => 'id="' . esc_attr($this->widget->get_field_id('img_width')) . '"',
        'value' => esc_attr($this->data['img_width']),
      ]),
    ); ?>
			</div>
			<div class="gmpWidgetSuboptionsCell">
				<label for="<?php echo esc_attr($this->widget->get_field_id('img_height')); ?>"><?php _e('Image height (in px)', GMP_LANG_CODE); ?>:</label>
				<?php echo htmlGmp::wpKsesHtml(
      htmlGmp::text($this->widget->get_field_name('img_height'), [
        'attrs' => 'id="' . esc_attr($this->widget->get_field_id('img_height')) . '"',
        'value' => esc_attr($this->data['img_height']),
      ]),
    ); ?>
			</div>
		</div>
	</div>
</div>
<script type="text/javascript">
	// <!--
	jQuery(function(){
		function checkOpenImgParams() {
			if(jQuery('#<?php echo esc_attr($this->widget->get_field_id('display_as_img')); ?>').is(':checked')) {
				jQuery('#<?php echo esc_attr($this->widget->get_field_id('img_params_shell')); ?>').show();
			} else {
				jQuery('#<?php echo esc_attr($this->widget->get_field_id('img_params_shell')); ?>').hide();
			}
		}
		checkOpenImgParams();
		jQuery('#<?php echo esc_attr($this->widget->get_field_id('display_as_img')); ?>').change(function(){
			checkOpenImgParams();
		});
	});
	// -->
</script>
