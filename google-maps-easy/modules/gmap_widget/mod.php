<?php
class gmap_widgetGmp extends moduleGmp
{
  public function init()
  {
    parent::init();
    // Modules are initialized on "init" with priority 5, WordPress runs "widgets_init" on "init" with priority 1:
    // waiting for it, the widget was never registered
    if (did_action('widgets_init')) {
      $this->registerWidget(true);
    } else {
      add_action('widgets_init', [$this, 'registerWidget']);
    }
    // The block widget editor offers the plugin's own block for maps: the classic widget is not offered again
    // through "Legacy Widget". Widgets already placed keep working and stay editable; the classic widget screen
    // (Classic Widgets plugin) still lists it (.claude/fix/shared/wp-widgets-check.md)
    add_filter('widget_types_to_hide_from_legacy_widget_block', [$this, 'hideFromLegacyWidgetBlock']);
  }
  public function hideFromLegacyWidgetBlock($types)
  {
    if (function_exists('register_block_type') && is_array($types)) {
      $types[] = 'gmpmapswidget'; // WP_Widget keeps the id base in lower case
    }
    return $types;
  }
  public function registerWidget($late = false)
  {
    global $wp_widget_factory;
    register_widget('gmpMapsWidget');
    // After "widgets_init" the factory does not register new widgets itself
    if ($late === true && isset($wp_widget_factory->widgets['gmpMapsWidget'])) {
      $wp_widget_factory->widgets['gmpMapsWidget']->_register();
    }
  }
}
/**
 * Maps widget class
 */
class gmpMapsWidget extends WP_Widget
{
  public function __construct()
  {
    $widgetOps = [
      'classname' => 'gmpMapsWidget',
      // The same sentence as the block description (.claude/fix/shared/wp-widgets-check.md)
      'description' => __('Display a Google Map with the markers and settings created in Easy Google Maps.', GMP_LANG_CODE),
    ];
    // The id base stays "gmpMapsWidget": widgets already placed keep working
    parent::__construct('gmpMapsWidget', __('Easy Google Maps by Supsystic', GMP_LANG_CODE), $widgetOps);
  }
  public function widget($args, $instance)
  {
    frameGmp::_()->getModule('gmap_widget')->getView()->displayWidget($instance);
  }
  public function form($instance)
  {
    frameGmp::_()->getModule('gmap_widget')->getView()->displayForm($instance, $this);
  }
  public function update($new_instance, $old_instance)
  {
    //frameGmp::_()->getModule('supsystic_promo')->getModel()->saveUsageStat('map.widget.update');
    $instance = [];
    $instance['id'] = !empty($new_instance['id']) ? absint($new_instance['id']) : 0;

    foreach (['width', 'height', 'map_center', 'zoom'] as $key) {
      if (isset($new_instance[$key]) && $new_instance[$key] !== '') {
        $instance[$key] = sanitize_text_field(wp_unslash($new_instance[$key]));
      }
    }

    if (!empty($new_instance['align']) && in_array($new_instance['align'], ['left', 'center', 'right', 'none'], true)) {
      $instance['align'] = $new_instance['align'];
    }

    $instance['display_as_img'] = !empty($new_instance['display_as_img']) ? 1 : 0;
    foreach (['img_width', 'img_height'] as $key) {
      if (isset($new_instance[$key]) && $new_instance[$key] !== '') {
        $instance[$key] = absint($new_instance[$key]);
      }
    }

    return $instance;
  }
}
