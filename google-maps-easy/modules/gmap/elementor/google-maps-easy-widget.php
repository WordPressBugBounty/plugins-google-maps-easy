<?php
namespace Elementor;

if (!defined('ABSPATH')) {
  exit();
}

class Widget_Google_Maps_Easy_Gmp extends Widget_Base
{
  public function get_name()
  {
    return 'easy_google_maps_by_supsystic';
  }

  public function get_title()
  {
    // The "Supsystic" panel category says the brand
    return esc_html__('Easy Google Maps', GMP_LANG_CODE);
  }

  public function get_icon()
  {
    // The Supsystic icon as a font-like glyph (CSS: gmapGmp::printElementorIconStyle())
    return 'supsystic-el-icon';
  }

  public function get_categories()
  {
    return ['supsystic'];
  }

  public function get_keywords()
  {
    return ['map', 'maps', 'google maps', 'easy google maps', 'supsystic'];
  }

  public function is_reload_preview_required()
  {
    return true;
  }

  // The map scripts are added to the editor preview by gmapGmp::enqueueBuilderPreviewAssets(); on the site they are
  // enqueued by the map itself. Only handles that already exist are listed, so Elementor never queues unknown ones.
  public function get_script_depends()
  {
    return array_values(array_filter(['google_maps_api', 'coreGmp', 'core.gmap', 'core.marker', 'frontend.gmap'], function ($handle) {
      return wp_script_is($handle, 'registered');
    }));
  }

  public function get_style_depends()
  {
    return wp_style_is('core.gmap', 'registered') ? ['core.gmap'] : [];
  }

  protected function register_controls()
  {
    $this->start_controls_section('section_google_maps_easy', [
      'label' => esc_html__('Map', GMP_LANG_CODE),
    ]);

    $this->add_control('map_id', [
      'label' => esc_html__('Select Map', GMP_LANG_CODE),
      'type' => Controls_Manager::SELECT,
      'options' => $this->getMapsOptions(),
      'default' => $this->getDefaultMapId(),
    ]);

    // "Edit this map · Create a map" under the map select, as in CES; only for users who can manage the plugin.
    // One line per map, shown by its condition, so the edit link always points to the selected map.
    if (current_user_can(\frameGmp::_()->getModule('adminmenu')->getMainCap())) {
      $gmap = \frameGmp::_()->getModule('gmap');
      $create = '<a href="' . esc_url(\frameGmp::_()->getModule('options')->getTabUrl('gmap_add_new')) . '" target="_blank">' . esc_html__('Create a map', GMP_LANG_CODE) . '</a>';
      $this->add_control('gmp_links_none', [
        'type' => Controls_Manager::RAW_HTML,
        'raw' => $create,
        'condition' => ['map_id' => ''],
      ]);
      foreach (array_keys($this->getMapsOptions()) as $id) {
        if ((string) $id === '') {
          continue;
        }
        $this->add_control('gmp_links_' . (int) $id, [
          'type' => Controls_Manager::RAW_HTML,
          'raw' => '<a href="' . esc_url($gmap->getEditMapLink((int) $id)) . '" target="_blank">' . esc_html__('Edit this map', GMP_LANG_CODE) . '</a> · ' . $create,
          'condition' => ['map_id' => (string) $id],
        ]);
      }
    }

    $this->add_control('width', [
      'label' => esc_html__('Width', GMP_LANG_CODE),
      'type' => Controls_Manager::TEXT,
      'placeholder' => '100%',
    ]);

    $this->add_control('height', [
      'label' => esc_html__('Height', GMP_LANG_CODE),
      'type' => Controls_Manager::NUMBER,
      'min' => 50,
      'step' => 10,
    ]);

    $this->add_control('align', [
      'label' => esc_html__('Alignment', GMP_LANG_CODE),
      'type' => Controls_Manager::SELECT,
      'options' => [
        '' => esc_html__('Default', GMP_LANG_CODE),
        'left' => esc_html__('Left', GMP_LANG_CODE),
        'center' => esc_html__('Center', GMP_LANG_CODE),
        'right' => esc_html__('Right', GMP_LANG_CODE),
        'none' => esc_html__('None', GMP_LANG_CODE),
      ],
      'default' => '',
    ]);

    $this->end_controls_section();
  }

  protected function render()
  {
    $settings = $this->get_settings_for_display();
    $mapId = !empty($settings['map_id']) ? (int) $settings['map_id'] : 0;

    if (!$mapId) {
      if (isset(Plugin::$instance->editor) && Plugin::$instance->editor->is_edit_mode()) {
        echo '<div class="elementor-alert elementor-alert-info">' . esc_html__('Select an Easy Google Maps map to display it here.', GMP_LANG_CODE) . '</div>';
      }
      return;
    }

    $params = ['id' => $mapId];
    foreach (['width', 'height', 'align'] as $key) {
      if (isset($settings[$key]) && $settings[$key] !== '') {
        $params[$key] = sanitize_text_field($settings[$key]);
      }
    }

    echo \frameGmp::_()->getModule('gmap')->drawMapFromShortcode($params);
  }

  private function getMapsOptions()
  {
    $mapsModule = \frameGmp::_()->getModule('gmap');
    return $mapsModule ? $mapsModule->getMapsOptionsForSelect() : ['' => esc_html__('Select a map', GMP_LANG_CODE)];
  }

  private function getDefaultMapId()
  {
    $mapsModule = \frameGmp::_()->getModule('gmap');
    return $mapsModule ? $mapsModule->getDefaultMapId() : '';
  }
}
