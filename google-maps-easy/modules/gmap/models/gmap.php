<?php
class gmapModelGmp extends modelGmp
{
  function __construct()
  {
    $this->_setTbl('maps');
  }
  public function getAllMaps($d = [], $withMarkers = false, $markersWithGroups = false, $withShapes = false, $withHeatmap = false)
  {
    if (isset($d['limitFrom']) && isset($d['limitTo'])) {
      frameGmp::_()->getTable('maps')->limitFrom($d['limitFrom'])->limitTo($d['limitTo']);
    }
    if (isset($d['orderBy']) && !empty($d['orderBy'])) {
      frameGmp::_()->getTable('maps')->orderBy($d['orderBy']);
    }

    global $wpdb;
    $maps = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}gmp_maps", ARRAY_A);
    if ($maps && isset($d['simple']) && $d['simple']) {
      return $maps;
    }
    $markerModule = frameGmp::_()->getModule('marker');
    foreach ($maps as &$map) {
      $map['html_options'] = utilsGmp::unserialize($map['html_options']);
      $map['params'] = utilsGmp::unserialize($map['params']);
      if ($withMarkers) {
        $map['markers'] = $markerModule->getModel()->getMapMarkers($map['id'], $markersWithGroups);
      }
      if ($withShapes && frameGmp::_()->getModule('shape')) {
        $map['shapes'] = frameGmp::_()->getModule('shape')->getModel()->getMapShapes($map['id']);
      }
      if ($withHeatmap && frameGmp::_()->getModule('heatmap')) {
        $map['heatmap'] = frameGmp::_()->getModule('heatmap')->getModel()->getByMapId($map['id']);
      }
      $map = $this->_afterSimpleGet($map);
    }
    return $maps;
  }
  private function _afterSimpleGet($map)
  {
    if ($map['params'] && isset($map['params']['map_stylization'])) {
      $map['params']['map_stylization_data'] = $this->getModule()->getStylizationByName($map['params']['map_stylization']);
    }
    if ($map['params'] && isset($map['params']['center_on_cur_user_pos_icon'])) {
      $icon_data = frameGmp::_()->getModule('icons')->getModel()->getIconFromId($map['params']['center_on_cur_user_pos_icon']);
      $map['params']['center_on_cur_user_pos_icon_path'] = !empty($icon_data['path']) ? $icon_data['path'] : '';
    }
    // "Hide Close Button" is a PRO option of the Rounded Edges info window, and new maps get it turned on: without PRO,
    // or with another appearance (where the option is not shown), the info windows keep their close button
    if (is_array($map['params']) && !empty($map['params']['marker_infownd_hide_close_btn'])) {
      $isRoundedWnd = isset($map['params']['marker_infownd_type']) && $map['params']['marker_infownd_type'] === 'rounded_edges';
      if (!$isRoundedWnd || !frameGmp::_()->getModule('supsystic_promo')->isPro()) {
        $map['params']['marker_infownd_hide_close_btn'] = 0;
      }
    }
    // This is for posibility to show multy maps with same ID on one page
    $map['original_id'] = $map['id'];
    $map['view_id'] = $map['id'] . '_' . mt_rand(1, 99999);
    $map['view_html_id'] = 'google_map_easy_' . $map['view_id'];

    $map['params']['view_id'] = $map['view_id'];
    $map['params']['view_html_id'] = $map['view_html_id'];
    $map['params']['id'] = $map['id'];
    $map = apply_filters('gmp_after_simple_get', $map);
    return $map;
  }
  public function getParamsList()
  {
    $mapOptKeys = dispatcherGmp::applyFilters('mapParamsKeys', [
      'width_units',
      'adapt_map_to_screen_height',
      'selectors',
      'type' /*used "map_type" insted - as this was already nulled*/,
      'map_type',
      'map_display_mode',
      'mapId',
      'map_center',
      'language',
      'enable_zoom',
      'enable_mouse_zoom' /*we used "mouse_wheel_zoom" insted of this - same reason as prev. one*/,
      'mouse_wheel_zoom',
      'zoom_type',
      'zoom',
      'zoom_mobile',
      'zoom_min',
      'zoom_max',
      'type_control',
      'zoom_control',
      'dbl_click_zoom',
      'street_view_control',
      'pan_control',
      'overview_control',
      'draggable',
      'map_stylization',
      'marker_title_color',
      'marker_title_size',
      'marker_title_size_units',
      'marker_desc_size',
      'marker_desc_size_units',
      'hide_marker_tooltip',
      'center_on_cur_marker_infownd',
      'marker_infownd_type',
      'marker_infownd_hide_close_btn',
      'marker_infownd_width',
      'marker_infownd_width_units',
      'marker_infownd_height',
      'marker_infownd_height_units',
      'marker_infownd_bg_color',
      'marker_clasterer',
      'marker_clasterer_icon',
      'marker_clasterer_icon_width',
      'marker_clasterer_icon_height',
      'marker_clasterer_grid_size',
      'marker_filter_color',
      'marker_filter_button_title',
      'marker_filter_show_all_parents',
      // Maybe PRO params - but let them be here - to avoid dublications
      'markers_list_type',
      'markers_list_loop',
      'markers_list_color',
      'markers_list_autoplay',
      'markers_list_hide_empty_block',
      'markers_list_collapse',
      'is_static',
    ]);
    return $mapOptKeys;
  }
  public function getHtmlOptionsList()
  {
    return ['width', 'height' /*, 'align', 'margin', 'border_width', 'border_color'*/];
  }
  public function prepareParams($params)
  {
    $htmlKeys = $this->getHtmlOptionsList();
    $htmlOpts = [];
    foreach ($htmlKeys as $k) {
      $htmlOpts[$k] = isset($params[$k]) ? $params[$k] : null;
    }
    $mapOptKeys = $this->getParamsList();
    $mapOpts = [];
    foreach ($mapOptKeys as $k) {
      $mapOpts[$k] = isset($params[$k]) ? $params[$k] : null;
    }
    $insert = [
      'title' => trim($params['title']),
      'html_options' => utilsGmp::serialize($htmlOpts),
      'params' => utilsGmp::serialize($mapOpts),
      'create_date' => date('Y-m-d H:i:s'),
    ];
    return $insert;
  }
  private function _validateSaveMap($map)
  {
    if (empty($map['title'])) {
      $this->pushError(__('Please enter Map Name'), 'map_opts[title]', GMP_LANG_CODE);
    }
    return !$this->haveErrors();
  }
  public function updateMap($params)
  {
    $data = $this->prepareParams($params);
    if ($this->_validateSaveMap($data)) {
      // dispatcherGmp::doAction('beforeMapUpdate', $params['id'], $data);
      global $wpdb;
      $tableName = $wpdb->prefix . 'gmp_maps';
      // Options of modules that are not active now (PRO deactivated) are not in the keys list:
      // keep them, a save without PRO erased KML layers, directions, custom controls and other PRO settings
      $savedParams = utilsGmp::unserialize($wpdb->get_var($wpdb->prepare("SELECT params FROM {$tableName} WHERE id = %d", $params['id'])));
      if (is_array($savedParams)) {
        $newParams = utilsGmp::unserialize($data['params']);
        $data['params'] = utilsGmp::serialize(array_merge(array_diff_key($savedParams, array_flip($this->getParamsList())), $newParams));
      }
      $data_update = utilsGmp::encodeEmojiForTable($tableName, ['title' => $data['title'], 'html_options' => $data['html_options'], 'params' => $data['params']]);
      $data_where = ['id' => $params['id']];
      $res = $wpdb->update($tableName, $data_update, $data_where);
      if ($res) {
        dispatcherGmp::doAction('afterMapUpdate', $params['id'], $data);
      }
      if ($res === false) {
        // The save failed without a word before (the admin got no message and kept the old data)
        $this->pushError(__('The map could not be saved.', GMP_LANG_CODE) . ($wpdb->last_error ? ' ' . $wpdb->last_error : ''));
        return false;
      }
      // 0 rows: saved without changes
      return true;
    }
    return false;
  }
  public function saveNewMap($params)
  {
    if (!empty($params)) {
      $insertData = $this->prepareParams($params);
      if ($this->_validateSaveMap($insertData)) {
        global $wpdb;
        $tableName = $wpdb->prefix . 'gmp_maps';
        $title = $insertData['title'];
        $html_options = $insertData['html_options'];
        $params = $insertData['params'];
        $create_date = $insertData['create_date'];
        $res = $wpdb->insert(
          $tableName,
          utilsGmp::encodeEmojiForTable($tableName, [
            'title' => $title,
            'html_options' => $html_options,
            'params' => $params,
            'create_date' => $create_date,
          ]),
        );
        $newMapId = $res ? $wpdb->insert_id : 0;
        if ($newMapId) {
          dispatcherGmp::doAction('afterMapInsert', $newMapId, $params);
          return $newMapId;
        } else {
          $this->pushError(frameGmp::_()->getTable('maps')->getErrors());
          $this->pushError(__('The map could not be saved.', GMP_LANG_CODE) . ($wpdb->last_error ? ' ' . $wpdb->last_error : ''));
        }
      }
    } else {
      $this->pushError(__('Empty Params', GMP_LANG_CODE));
    }
    return false;
  }
  /**
   * Everything stored per map. Shapes, heatmaps and routes tables belong to PRO
   * features but may hold rows even while PRO is inactive, so clean them directly.
   */
  private function _removeMapData($mapId)
  {
    global $wpdb;
    frameGmp::_()->getModule('marker')->getModel()->removeMarkersFromMap($mapId);
    foreach (['gmp_shapes', 'gmp_heatmaps', 'gmp_routes'] as $table) {
      if (dbGmp::exist($table)) {
        $wpdb->delete($wpdb->prefix . $table, ['map_id' => $mapId]);
      }
    }
  }
  public function remove($mapId)
  {
    $mapId = (int) $mapId;
    if (!empty($mapId)) {
      global $wpdb;
      $this->_removeMapData($mapId);
      $tableName = $wpdb->prefix . 'gmp_maps';
      $data_where = ['id' => $mapId];
      return $res = $wpdb->delete($tableName, $data_where);
    } else {
      $this->pushError(__('Invalid Map ID', GMP_LANG_CODE));
    }
    return false;
  }
  public function removeGroup($ids)
  {
    $ids = array_map('intval', $ids);
    global $wpdb;
    foreach ($ids as $id) {
      $this->_removeMapData($id);
      $tableName = $wpdb->prefix . 'gmp_maps';
      $data_where = [
        'id' => $id,
      ];
      $res = $wpdb->delete($tableName, $data_where);
    }
    if ($res) {
      return true;
    }
  }
  public function cloneMapGroup($ids)
  {
    if (!is_array($ids)) {
      $ids = [$ids];
    }

    $ids = array_filter(array_map('intval', $ids)); // Remove all empty values

    if (!empty($ids)) {
      foreach ($ids as $id) {
        global $wpdb;
        $map = $wpdb->get_row("SELECT * FROM {$wpdb->prefix}gmp_maps AS toe_m WHERE " . $wpdb->prepare('id = %s', $id), ARRAY_A);
        if ($map) {
          $mapId = $map['id'];
          $map = $this->prepareDataToClone($map, false, true);

          global $wpdb;
          $tableName = $wpdb->prefix . 'gmp_maps';
          // Reset for every map: a failed insert must not copy markers into the previous clone
          $clonedMapId = 0;
          $res = $wpdb->insert($tableName, [
            'title' => $map['title'],
            'html_options' => $map['html_options'],
            'params' => $map['params'],
            'create_date' => $map['create_date'],
          ]);
          if ($res) {
            $clonedMapId = $wpdb->insert_id;
          }

          if ($clonedMapId) {
            // Markers
            $markers = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}gmp_markers WHERE " . $wpdb->prepare('map_id = %s', $mapId) . ' ORDER BY sort_order ASC', ARRAY_A);
            if ($markers) {
              foreach ($markers as $marker) {
                $sourceMarkerId = (int) $marker['id'];
                $marker = $this->prepareDataToClone($marker, $clonedMapId, true);

                $tableName = $wpdb->prefix . 'gmp_markers';
                $dbMarkerRes = $wpdb->insert(
                  $tableName,
                  array_merge(
                    [
                      'title' => $marker['title'],
                      'description' => $marker['description'],
                      'icon' => $marker['icon'],
                      'address' => $marker['address'],
                      'coord_x' => $marker['coord_x'],
                      'coord_y' => $marker['coord_y'],
                      'params' => $marker['params'],
                      'map_id' => $clonedMapId,
                      'marker_group_id' => $marker['marker_group_id'],
                      'create_date' => $marker['create_date'],
                      'sort_order' => $marker['sort_order'],
                    ],
                    // Columns of newer versions, copied when the table has them
                    array_intersect_key($marker, array_flip(['period_from', 'period_to', 'user_id', 'kml_source'])),
                  ),
                );
                if ($dbMarkerRes) {
                  $dbMarkerResId = $wpdb->insert_id;
                  // All categories of the marker: marker_group_id keeps only the first one
                  $groupIds = $wpdb->get_col($wpdb->prepare("SELECT groups_id FROM {$wpdb->prefix}gmp_marker_groups_relation WHERE marker_id = %d", $sourceMarkerId));
                  foreach ((array) $groupIds as $groupId) {
                    $wpdb->insert($wpdb->prefix . 'gmp_marker_groups_relation', ['marker_id' => $dbMarkerResId, 'groups_id' => (int) $groupId]);
                  }
                }

                if (!$dbMarkerRes) {
                  $this->pushError(__('Database error detected', GMP_LANG_CODE));
                  return false; // To break foreach cycle
                }
              }
            }
            // Shapes
            if (frameGmp::_()->getModule('shape') && ($shapes = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}gmp_shapes WHERE " . $wpdb->prepare('map_id = %s', $mapId) . ' ORDER BY sort_order ASC', ARRAY_A))) {
              foreach ($shapes as $shape) {
                $shape = $this->prepareDataToClone($shape, $clonedMapId);

                global $wpdb;
                $tableName = $wpdb->prefix . 'gmp_shapes';
                $dbRes = $wpdb->insert(
                  $tableName,
                  array_merge(
                    [
                      'title' => $shape['title'],
                      'description' => $shape['description'],
                      'coords' => $shape['coords'],
                      'type' => $shape['type'],
                      'map_id' => $shape['map_id'],
                      'params' => $shape['params'],
                      'sort_order' => $shape['sort_order'],
                    ],
                    // Columns of newer versions (PRO), copied when the table has them
                    array_intersect_key($shape, array_flip(['period_from', 'period_to', 'kml_source'])),
                  ),
                );
                if ($dbRes) {
                  $dbResId = $wpdb->insert_id;
                }
                if (!$dbRes) {
                  $this->pushError(__('Database error detected', GMP_LANG_CODE));
                  return false; // To break foreach cycle
                }
              }
            }
            // Heatmap layer
            if (frameGmp::_()->getModule('heatmap') && ($heatmap = $wpdb->get_row("SELECT * FROM {$wpdb->prefix}gmp_heatmaps WHERE " . $wpdb->prepare('map_id = %s', $mapId), ARRAY_A))) {
              $heatmap = $this->prepareDataToClone($heatmap, $clonedMapId);

              // Not through the table class: its queries go to dbGmp, which does not run them, the heatmap was never copied
              if (!$wpdb->insert($wpdb->prefix . 'gmp_heatmaps', $heatmap)) {
                $this->pushError(__('Database error detected', GMP_LANG_CODE));
              }
            }
          } else {
            $this->pushError(__('Database error detected', GMP_LANG_CODE));
          }
        } else {
          $this->pushError(__('Invalid Map ID', GMP_LANG_CODE));
        }
      }
    } else {
      $this->pushError(__('Invalid ID', GMP_LANG_CODE));
    }

    // A map without markers, figures or heatmap pushed an empty error, and this returned haveErrors():
    // "Done" came from those empty errors and real errors were shown as "Done" too
    return !$this->haveErrors();
  }
  public function prepareDataToClone($data, $newMapId = false, $date = false)
  {
    unset($data['id']);
    if ($newMapId) {
      $data['map_id'] = $newMapId;
    } // We do not need to set map id for maps
    if ($date) {
      $data['create_date'] = date('Y-m-d H:i:s');
    }
    // We need to set date here only for maps amd markers
    else {
      unset($data['create_date']);
    }
    foreach ($data as &$d) {
      //$d = addslashes($d);
    }
    return $data;
  }
  public function getMapByTitle($title)
  {
    global $wpdb;
    // The table class queries go to dbGmp::get(), which is a stub
    $map = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}gmp_maps WHERE title = %s", $title), ARRAY_A);
    if (!empty($map)) {
      $map['html_options'] = utilsGmp::unserialize($map['html_options']);
      $map['params'] = utilsGmp::unserialize($map['params']);
      $map = $this->_afterSimpleGet($map);
      return $map;
    }
    return false;
  }
  public function getMapById($id = false, $withMarkers = true, $withGroups = false, $withShapes = true, $withHeatmap = true, $byUserId = false)
  {
    if (!$id) {
      return false;
    }
    global $wpdb;
    $map = $wpdb->get_row("SELECT * FROM {$wpdb->prefix}gmp_maps AS toe_m WHERE " . $wpdb->prepare('id = %s', $id), ARRAY_A);
    if (!empty($map)) {
      if ($withMarkers) {
        $map['markers'] = frameGmp::_()->getModule('marker')->getModel()->getMapMarkers($map['id'], $withGroups, $byUserId);
      }
      if ($withShapes && frameGmp::_()->getModule('shape')) {
        $map['shapes'] = frameGmp::_()->getModule('shape')->getModel()->getMapShapes($map['id']);
      }
      if ($withHeatmap && frameGmp::_()->getModule('heatmap')) {
        $map['heatmap'] = frameGmp::_()->getModule('heatmap')->getModel()->getByMapId($map['id']);
      }
      $map['html_options'] = utilsGmp::unserialize($map['html_options']);
      $map['params'] = utilsGmp::unserialize($map['params']);
      $map = $this->_afterSimpleGet($map);
      return $map;
    } else {
      $this->pushError(__('Invalid Map ID', GMP_LANG_CODE));
    }
    return false;
  }
  public function existsId($id)
  {
    if ($id) {
      global $wpdb;
      // Through the table class it was always false (dbGmp::get() is a stub): CSV import added existing maps again
      return (bool) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}gmp_maps WHERE id = %d", $id));
    }
    return false;
  }
  public function constructMapOptions()
  {
    $params = [];
    $params['zoom'] = [];
    for ($i = 0; $i < 22; $i++) {
      $params['zoom'][$i] = $i;
    }
    $params['type'] = [
      'ROADMAP' => 'Map',
      'TERRAIN' => 'Relief',
      'HYBRID' => 'Hybrid',
      'SATELLITE' => 'Satellite',
    ];
    $params['language'] = [
      'ar' => 'ARABIC',
      'bg' => 'BULGARIAN',
      'cs' => 'CZECH',
      'da' => 'DANISH',
      'de' => 'GERMAN',
      'el' => 'GREEK',
      'en' => 'ENGLISH',
      'en-AU' => 'ENGLISH (AUSTRALIAN)',
      'en-GB' => 'ENGLISH (GREAT BRITAIN)',
      'es' => 'SPANISH',
      'fa' => 'FARSI',
      'fil' => 'FILIPINO',
      'fr' => 'FRENCH',
      'hi' => 'HINDI',
      'hu' => 'HUNGARIAN',
      'id' => 'INDONESIAN',
      'it' => 'ITALIAN',
      'ja' => 'JAPANESE',
      'kn' => 'KANNADA',
      'ko' => 'KOREAN',
      'lv' => 'LATVIAN',
      'nl' => 'DUTCH',
      'no' => 'NORWEGIAN',
      'pt' => 'PORTUGUESE',
      'pt-BR' => 'PORTUGUESE (BRAZIL)',
      'pt-PT' => 'PORTUGUESE (PORTUGAL)',
      'rm' => 'ROMANSCH',
      'ru' => 'RUSSIAN',
      'sv' => 'SWEDISH',
      'zh-CN' => 'CHINESE (SIMPLIFIED)',
      'zh-TW' => 'CHINESE (TRADITIONAL)',
    ];
    $params['align'] = ['top' => 'top', 'right' => 'right', 'bottom' => 'bottom', 'left' => 'left'];
    $params['display_mode'] = ['map' => 'Display Map', 'popup' => 'Display Map Icon'];
    return $params;
  }
  public function getCount($d = [])
  {
    global $wpdb;
    return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}gmp_maps");
  }
  public function resortMarkers($d = [])
  {
    $mapId = isset($d['map_id']) ? (int) $d['map_id'] : 0;
    $markersList = isset($d['markers_list']) ? $d['markers_list'] : false;
    if (!$markersList && $mapId) {
      $markersList = frameGmp::_()->getModule('marker')->getModel()->getMapMarkersIds($mapId);
    }
    if ($markersList) {
      $i = 1;
      foreach ($markersList as $mId) {
        global $wpdb;
        $tableName = $wpdb->prefix . 'gmp_markers';
        $data_update = ['sort_order' => $i++];
        $data_where = ['id' => $mId];
        $res = $wpdb->update($tableName, $data_update, $data_where);
      }
    }
    return true;
  }
  public function resortShapes($d = [])
  {
    if (!frameGmp::_()->getModule('shape')) {
      return true;
    } // Why always true?
    $mapId = isset($d['map_id']) ? (int) $d['map_id'] : 0;
    $shapesList = isset($d['shapes_list']) ? $d['shapes_list'] : false;
    if (!$shapesList && $mapId) {
      $shapesList = frameGmp::_()->getModule('shape')->getModel()->getMapShapesIds($mapId);
    }
    if ($shapesList) {
      global $wpdb;
      $i = 1;
      // As for markers: through the table class nothing was saved, dragged figures went back after reload
      foreach ($shapesList as $mId) {
        $wpdb->update($wpdb->prefix . 'gmp_shapes', ['sort_order' => $i++], ['id' => (int) $mId]);
      }
    }
    return true;
  }
  /**
   * A bounded, sortable page for the native admin maps list.
   */
  public function getAdminListPage($search = '', $page = 1, $perPage = 20, $sort = 'id', $direction = 'desc')
  {
    global $wpdb;

    $search = trim((string) $search);
    $page = max(1, (int) $page);
    $perPage = in_array((int) $perPage, [10, 20, 50, 100], true) ? (int) $perPage : 20;
    $sortColumns = [
      'id' => 'm.id',
      'title' => 'm.title',
      'create_date' => 'm.create_date',
      'markers' => 'COALESCE(mc.marker_count, 0)',
    ];
    $sort = isset($sortColumns[$sort]) ? $sort : 'id';
    $direction = strtolower($direction) === 'asc' ? 'asc' : 'desc';
    $where = '';
    $params = [];

    if ($search !== '') {
      $like = '%' . $wpdb->esc_like($search) . '%';
      $where = ' WHERE (m.title LIKE %s OR CAST(m.id AS CHAR) LIKE %s)';
      $params = [$like, $like];
    }

    $mapsTable = $wpdb->prefix . 'gmp_maps';
    $markersTable = $wpdb->prefix . 'gmp_markers';
    $countSql = "SELECT COUNT(*) FROM {$mapsTable} m{$where}";
    $total = (int) $wpdb->get_var($params ? $wpdb->prepare($countSql, $params) : $countSql);
    $page = min($page, max(1, (int) ceil($total / $perPage)));
    $offset = ($page - 1) * $perPage;
    $order = $sortColumns[$sort] . ' ' . strtoupper($direction);
    $sql = "SELECT m.id, m.title, m.create_date, COALESCE(mc.marker_count, 0) AS marker_count
      FROM {$mapsTable} m
      LEFT JOIN (SELECT map_id, COUNT(*) AS marker_count FROM {$markersTable} GROUP BY map_id) mc ON mc.map_id = m.id
      {$where}
      ORDER BY {$order}, m.id DESC
      LIMIT %d OFFSET %d";
    $rows = $wpdb->get_results($wpdb->prepare($sql, array_merge($params, [$perPage, $offset])), ARRAY_A);

    foreach ($rows as &$row) {
      $row['id'] = (int) $row['id'];
      $row['marker_count'] = (int) $row['marker_count'];
      $row['marker_preview'] = $wpdb->get_col($wpdb->prepare(
        "SELECT title FROM {$markersTable} WHERE map_id = %d ORDER BY sort_order ASC, id ASC LIMIT 2",
        $row['id']
      ));
      $row['created_label'] = !empty($row['create_date'])
        ? date_i18n(get_option('date_format'), strtotime($row['create_date']))
        : '';
    }
    unset($row);

    return [
      'rows' => $rows,
      'page' => $page,
      'perPage' => $perPage,
      'sort' => $sort,
      'dir' => $direction,
      'recordsTotal' => $total,
    ];
  }

  public function getTotalCountBySearch($search)
  {
    global $wpdb;
    if (!empty($search)) {
      $count = (int) $wpdb->get_var("SELECT COUNT(*) AS total FROM {$wpdb->prefix}gmp_maps WHERE " . $wpdb->prepare('(id = %s OR title = %s)', $search, $search));
    } else {
      $count = (int) $wpdb->get_var("SELECT COUNT(*) AS total FROM {$wpdb->prefix}gmp_maps");
    }
    return $count;
  }
  public function getListForTblBySearch($search, $limitStart, $rowsLimit, $sort = 'desc', $sidx = 'id')
  {
    global $wpdb;
    $sort = strtolower($sort);
    $sortF = '';
    switch ($sort) {
      case 'desc':
        $sortF = 'DESC';
        break;
      case 'asc':
        $sortF = 'ASC';
        break;
    }
    $sidx = strtolower($sidx);
    $sidxF = '';
    switch ($sidx) {
      case 'id':
        $sidxF = 'id';
        break;
      case 'title':
        $sidxF = 'title';
        break;
      case 'create_date':
        $sidxF = 'create_date';
        break;
    }
    $order = $wpdb->prepare(' ORDER BY %1s %1s', $sidxF, $sortF);
    $limit = $wpdb->prepare(' LIMIT %1s,%1s', (int) $limitStart, (int) $rowsLimit);

    if (!empty($search)) {
      $data = $wpdb->get_results("SELECT id, title, create_date FROM {$wpdb->prefix}gmp_maps WHERE " . $wpdb->prepare(' (id = %s OR title = %s) ', $search, $search) . $order . $limit, ARRAY_A);
    } else {
      $data = $wpdb->get_results("SELECT id, title, create_date FROM {$wpdb->prefix}gmp_maps " . $order . $limit, ARRAY_A);
    }
    return $data;
  }
}
