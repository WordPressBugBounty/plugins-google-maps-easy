<?php

class gmapViewGmp extends viewGmp
{
  //private $_gmapApiUrl = "https://maps.googleapis.com/maps/api/js?&sensor=false&=";
  private $_gmapApiUrl = '';
  private static $_mapsData;
  private $_mapsObj = [];
  private $_shortCodeHtmlParams = ['width', 'height', 'align'];
  private $_paramsCanNotBeEmpty = ['width', 'height'];
  private $_mapStyles = [];
  private $_displayColumns = [];
  // Used to compare rand IDs and original IDs on preview

  public function getApiUrl()
  {
    if (empty($this->_gmapApiUrl)) {
      $apiDomain = $this->getApiDomain();
      $urlParams = dispatcherGmp::applyFilters(
        'gApiUrlParams',
        [
          'key' => $this->getApiKey(),
          'v' => 'weekly',
        ],
      );
      $apiRegion = strtoupper(trim((string) frameGmp::_()->getModule('options')->get('api_region')));
      if ($apiRegion && preg_match('/^[A-Z]{2}$/', $apiRegion) && empty($urlParams['region'])) {
        $urlParams['region'] = $apiRegion;
      }
      if (!empty($urlParams['libraries'])) {
        $libraries = array_filter(array_map('trim', explode(',', $urlParams['libraries'])));
        $urlParams['libraries'] = implode(',', array_unique($libraries));
      }
      $this->_gmapApiUrl = $apiDomain . 'maps/api/js?' . http_build_query($urlParams);
    }
    return $this->_gmapApiUrl;
  }
  public function getApiDomain()
  {
    $apiDomain = 'https://maps.googleapis.com/';
    $allowedApiDomains = ['https://maps.googleapis.com/', 'https://maps.google.cn/'];

    $chosenApiDomain = frameGmp::_()->getModule('options')->get('api_domain');
    if ($chosenApiDomain && in_array($chosenApiDomain, $allowedApiDomains, true)) {
      $apiDomain = $chosenApiDomain;
    }
    return $apiDomain;
  }
  public function getApiKey()
  {
    $apiKey = '';

    if ($userApiKey = dispatcherGmp::applyFilters('gRewriteApiKey', frameGmp::_()->getModule('options')->get('user_api_key'))) {
      $apiKey = trim($userApiKey);
    }
    return $apiKey;
  }
  public function addMapData($params)
  {
    if (empty(self::$_mapsData)) {
      self::$_mapsData = [];
    }
    if (!empty($params)) {
      self::$_mapsData[] = $params;
    }
  }
  public function getMapData()
  {
    return self::$_mapsData;
  }
  public function getMapsObj()
  {
    if (empty($this->_mapsObj)) {
      $mapsInPosts = $this->getModule()->getMapsInPosts();

      foreach ($mapsInPosts as $mapId) {
        $mapObj = frameGmp::_()->getModule('gmap')->getModel()->getMapById($mapId);

        if (empty($mapObj)) {
          continue;
        }

        $mapObj['isDisplayed'] = false;
        $this->_mapsObj[$mapObj['view_id']] = $mapObj;
      }
    }
    return $this->_mapsObj;
  }
  public function addMapStyles($mapViewId)
  {
    $mapObj = is_array($mapViewId) ? $mapViewId : $this->_mapsObj[$mapViewId];
    $mapsInPostsParams = $this->getModule()->_mapsInPostsParams;

    if (!empty($mapsInPostsParams) && !empty($mapsInPostsParams[$mapObj['view_id']])) {
      $mapObj = $this->applyShortcodeHtmlParams($mapObj, $mapsInPostsParams[$mapObj['view_id']]);
      $mapObj = $this->applyShortcodeMapParams($mapObj, $mapsInPostsParams[$mapObj['view_id']]);
    }
    $this->prepareMapHtmlParams($mapObj);
    $this->assign('currentMap', $mapObj);
    array_push($this->_mapStyles, $mapObj['view_id']);

    return parent::getContent('gmapMapStyles');
  }
  public function drawMap($params)
  {
    $mapObj = [];
    $mapMarkersGroupsList = [];
    // Maps found in the post's shortcodes are prepared (and styled in the head) in advance, one per shortcode.
    // Only the one prepared for these very parameters is used: blocks are rendered before shortcodes and are not
    // prepared, so "the first map with this id" gave a block the sizes and settings of a shortcode of the page.
    $postsParams = $this->getModule()->_mapsInPostsParams;
    $normalizeParams = function ($list) {
      $list = array_map('strval', array_filter((array) $list, 'is_scalar'));
      ksort($list);
      return $list;
    };

    foreach ($this->_mapsObj as $view_id => $map) {
      if ($map['id'] == $params['id'] && !$map['isDisplayed']) {
        if (isset($postsParams[$view_id]) && $normalizeParams($postsParams[$view_id]) != $normalizeParams($params)) {
          continue;
        }
        $this->_mapsObj[$view_id]['isDisplayed'] = true;
        $mapObj = $this->_mapsObj[$view_id];
        break;
      }
    }

    $byUserId = false;
    if (isset($params['user_id']) && !empty($params['user_id'])) {
      switch ($params['user_id']) {
        case 'logged_in_user':
          $byUserId = get_current_user_id();
          $byUserId = $byUserId == 0 ? false : $byUserId;
          break;
        default:
          $byUserId = (int) $params['user_id'];
          break;
      }
    }

    $mapObj = $mapObj ? $mapObj : frameGmp::_()->getModule('gmap')->getModel()->getMapById($params['id'], true, false, true, true, $byUserId);

    if (empty($mapObj)) {
      return isset($params['id']) ? sprintf(__('Map with ID %d not found', GMP_LANG_CODE), $params['id']) : __('Map not found', GMP_LANG_CODE);
    }
    $mapObj = $this->applyShortcodeHtmlParams($mapObj, $params);
    $mapObj = $this->applyShortcodeMapParams($mapObj, $params);

    if (!empty($mapObj['markers'])) {
      if (!empty($params['marker_show_description'])) {
        foreach ($mapObj['markers'] as $key => $marker) {
          if (isset($marker['params']['show_description'])) {
            unset($mapObj['markers'][$key]['params']['show_description']);
          }
          if ($marker['id'] == $params['marker_show_description']) {
            $mapObj['markers'][$key]['params']['show_description'] = 1;
          }
        }
      }

      if ($byUserId) {
        foreach ($mapObj['markers'] as $key => &$marker) {
          if (!is_null($marker['user_id']) && (int) $marker['user_id'] != $byUserId) {
            unset($mapObj['markers'][$key]);
          }
        }
        $mapObj['markers'] = array_values($mapObj['markers']);
      }

      if (!empty($params['marker_category'])) {
        $category = explode(',', $params['marker_category']);
        foreach ($mapObj['markers'] as $key => $marker) {
          if (count(array_intersect($marker['marker_group_ids'], $category)) > 0) {
            continue;
          }
          unset($mapObj['markers'][$key]);
        }
        $mapObj['markers'] = array_values($mapObj['markers']); // 'reindex' array
      }
    }
    if (isset($params['display_as_img']) && $params['display_as_img']) {
      $mapObj['params']['map_display_mode'] = 'popup';
      $mapObj['params']['img_width'] = isset($params['img_width']) ? $this->_cleanShortcodeValue('img_width', $params['img_width']) : 175;
      $mapObj['params']['img_height'] = isset($params['img_height']) ? $this->_cleanShortcodeValue('img_height', $params['img_height']) : 175;
    }
    if (isset($params['display_as_img']) && $params['display_as_img']) {
      $mapObj['params']['map_display_mode'] = 'popup';
    }
    if ($mapObj['params']['map_display_mode'] == 'popup') {
      // The image/popup mode itself is not drawn (gmapDrawMap.php): the map is a normal map at 100% width.
      // The admin styles loaded here (supsystic-ui.css, jQuery UI theme) restyled the whole page,
      // e.g. table{table-layout:fixed} squeezed every theme table, so they are not loaded on the site any more.
      frameGmp::_()->getModule('templates')->loadFontAwesome();
    }
    if (empty($mapObj['params']['map_display_mode'])) {
      $mapObj['params']['map_display_mode'] = 'map';
    }
    if ($mapMarkersGroupsList) {
      $mapObj['marker_groups'] = frameGmp::_()->getModule('marker_groups')->getModel()->getMarkerGroupsByIds($mapMarkersGroupsList);
    }
    $mapVarTemp = isset($mapObj['params']['markers_list_type']) && !empty($mapObj['params']['markers_list_type']) ? $mapObj['params']['markers_list_type'] : '';
    $mapObj['params']['markers_list_type'] = isset($params['markers_list_type']) ? $this->_cleanShortcodeValue('markers_list_type', $params['markers_list_type']) : $mapVarTemp;

    $mapObj = dispatcherGmp::applyFilters('mapDataRender', $mapObj);
    // for Social Share integration
    $mapObj['params']['ss_html'] = $this->generateSocialSharingHtml($mapObj);
    $isPro = frameGmp::_()->getModule('supsystic_promo')->isPro();
    if ($isPro) {
      $routeData = frameGmp::_()->getModule('heatmap')->getModel()->getRouteByMapId($params['id']);
      if (!empty($routeData['json'])) {
        frameGmp::_()->addJSVar('frontend.router.js', 'gmpRouterJson', $routeData['json']);
        $mapObj['routes'] = 1;
      }
    }
    // Connect map assets
    $this->connectMapsAssets($mapObj['params']);
    $frontendGmapPath = $this->getModule()->getModPath() . 'js/frontend.gmap.js';
    $frontendGmapFile = $this->getModule()->getModDir() . 'js' . DS . 'frontend.gmap.js';
    frameGmp::_()->addScript('frontend.gmap', $frontendGmapPath, ['jquery'], filemtime($frontendGmapFile), true);
    // Add styles if they were not added yet
    $content = '';
    if (!in_array($mapObj['view_id'], $this->_mapStyles)) {
      $content .= $this->addMapStyles($mapObj);
    }
    $mapObj['params']['html_options'] = $this->htmlOptions; // have created in $this->addMapStyles function
    // Add map object to js
    $mapData = dispatcherGmp::applyFilters('mapDataToJs', $mapObj);
    $this->addMapData($mapData);

    $this->assign('markersDisplayType', $mapObj['params']['markers_list_type']);
    $this->assign('currentMap', $mapObj);

    if ($isPro) {
      frameGmp::_()->addScript('gmap.path.decoder', frameGmp::_()->getModule('heatmap')->getModPath() . 'js/path.decoder.js');
      // filemtime(): the file belongs to PRO, the default version is the free plugin's one
      frameGmp::_()->addScript('frontend.router.js', frameGmp::_()->getModule('heatmap')->getModPath() . 'js/frontend.router.js', [], filemtime(frameGmp::_()->getModule('heatmap')->getModDir() . 'js' . DS . 'frontend.router.js'));
      $apiKey = frameGmp::_()->getModule('options')->get('user_api_key');
      frameGmp::_()->addJSVar('frontend.router.js', 'gmpApiKey', $apiKey);
      $routeData = frameGmp::_()->getModule('heatmap')->getModel()->getRouteByMapId($params['id']);
      if (!empty($routeData['json'])) {
        frameGmp::_()->addJSVar('frontend.router.js', 'gmpRouterJson', $routeData['json']);
      }
      $this->assign('routeData', $routeData);
    }

    return $content . parent::getInlineContent('gmapDrawMap') . $this->getInlineMapDataJs($mapData);
  }
  private function getInlineMapDataJs($mapObj)
  {
    $jsonOptions = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    $mapJson = function_exists('wp_json_encode') ? wp_json_encode($mapObj, $jsonOptions) : json_encode($mapObj, $jsonOptions);
    if (empty($mapJson)) {
      return '';
    }
    return '<script type="text/javascript">(function(){var mapData=' .
      $mapJson .
      ';window.gmpAllMapsInfo=window.gmpAllMapsInfo||[];window.gmpAllMapsInfo.push(mapData);if(typeof window.gmpWaitForFrontendMaps==="function"){window.gmpWaitForFrontendMaps();}else if(typeof window.gmpInitPendingMaps==="function"){window.gmpInitPendingMaps();}}());</script>';
  }
  public function prepareMapHtmlParams($mapObj)
  {
    $htmlOptions = $mapObj['html_options'];
    $htmlOptions['width_units'] = isset($mapObj['params']['width_units']) ? $mapObj['params']['width_units'] : 'px';
    $htmlOptions['width'] = $htmlOptions['width_units'] === '%' && (int) $htmlOptions['width'] > 100 ? 100 : trim($htmlOptions['width']);
    if ($mapObj['params']['map_display_mode'] === 'popup') {
      $htmlOptions['width_units'] = '%';
      $htmlOptions['width'] = 100;
    }
    $htmlOptions['width_full'] = (int) $htmlOptions['width'] . $htmlOptions['width_units'];
    $htmlOptions['height'] = trim($mapObj['html_options']['height']);
    $htmlOptions['height_units'] = 'px';
    $htmlOptions['height_full'] = $htmlOptions['height'] . $htmlOptions['height_units'];
    if (!empty($htmlOptions['align'])) {
      $htmlOptions['align'] = trim($htmlOptions['align']);
    }
    if (!empty($htmlOptions['border_width']) && !empty($htmlOptions['border_color'])) {
      $htmlOptions['border_color'] = trim($htmlOptions['border_width']) . 'px solid ' . trim($htmlOptions['border_color']);
    }
    if (!empty($htmlOptions['margin'])) {
      $htmlOptions['margin'] = trim($htmlOptions['margin']) . 'px';
    }
    $this->assign('htmlOptions', $htmlOptions);

    return $mapObj;
  }
  /**
   * Attributes are set by whoever writes the post, also by users who may not publish HTML. They are numbers, words, colors
   * and plain texts, and some of them get into HTML and styles as they are: no tags and quotes, and only the characters of
   * a color, a size or a word where a style is made of them.
   */
  private function _cleanShortcodeValue($code, $value)
  {
    if (!is_string($value)) {
      return $value;
    }
    $value = str_replace(['<', '>', '`', '"'], ['', '', '', '&quot;'], wp_strip_all_tags($value));
    if (preg_match('/color|size|width|height|units|align|type|mode/', $code)) {
      $value = (string) preg_replace('/&quot;|[^\w\s.,%#()+\/-]/', '', $value);
    }
    return $value;
  }
  public function applyShortcodeHtmlParams($mapObj, $params)
  {
    // width="400px" / width="50%" (shortcode, block, widget): the unit was dropped and the map's own one used,
    // so a map set in % showed width="400px" at 100%. A number without a unit keeps the map's unit.
    if (isset($params['width']) && preg_match('/^\s*(\d+(?:\.\d+)?)\s*(px|%)\s*$/i', (string) $params['width'], $match)) {
      $params['width'] = $match[1];
      $mapObj['params']['width_units'] = strtolower($match[2]);
    }
    foreach ($this->_shortCodeHtmlParams as $code) {
      if (isset($params[$code])) {
        if (in_array($code, $this->_paramsCanNotBeEmpty) && empty($params[$code])) {
          continue;
        }
        $mapObj['html_options'][$code] = $this->_cleanShortcodeValue($code, $params[$code]);
      }
    }
    return $mapObj;
  }
  public function applyShortcodeMapParams($mapObj, $params)
  {
    $shortCodeMapParams = $this->getModel()->getParamsList();

    if (isset($params['map_center']) && is_string($params['map_center'])) {
      if (strpos($params['map_center'], ';')) {
        $centerXY = array_map('trim', explode(';', $params['map_center']));
        $params['map_center'] = [
          'coord_x' => $centerXY[0],
          'coord_y' => $centerXY[1],
        ];
      } elseif (is_numeric($params['map_center'])) {
        // Map center - is coords of one of it's marker
        $params['map_center'] = (int) trim($params['map_center']);
        $found = false;

        if (!empty($mapObj['markers'])) {
          foreach ($mapObj['markers'] as $marker) {
            if ($marker['id'] == $params['map_center']) {
              $params['map_center'] = [
                'coord_x' => $marker['coord_x'],
                'coord_y' => $marker['coord_y'],
              ];
              $found = true;
              break;
            }
          }
        }
        // If no marker with such ID were found - just unset it to prevent map broke
        if (!$found) {
          unset($params['map_center']);
        }
      } else {
        // If it is set, but not valid - just unset it to not break user map
        unset($params['map_center']);
      }
    }
    foreach ($shortCodeMapParams as $code) {
      // The list of the KML files comes only from the map: a text instead of the list broke the page
      if ($code === 'kml_file_url' && isset($params[$code]) && !is_array($params[$code])) {
        continue;
      }
      if (isset($params[$code])) {
        if (in_array($code, $this->_paramsCanNotBeEmpty) && empty($params[$code])) {
          continue;
        }
        $mapObj['params'][$code] = $this->_cleanShortcodeValue($code, $params[$code]);
      }
    }
    return $mapObj;
  }
  public function addMapDataToJs()
  {
    // No map drawn in this request (the Elementor preview gets its widgets by AJAX later): an empty list.
    // addJSVar() wraps a non-array value, so null became [null] and scripts reading map info failed on it.
    frameGmp::_()->addJSVar('frontend.gmap', 'gmpAllMapsInfo', !empty(self::$_mapsData) ? self::$_mapsData : []);
  }
  public function getDisplayColumns()
  {
    if (empty($this->_displayColumns)) {
      $this->_displayColumns = [
        'id' => ['label' => __('ID'), 'db' => 'id'],
        'title' => ['label' => __('Title'), 'db' => 'title'],
        'list_html_options' => ['label' => __('Html options'), 'db' => 'html_options'],
        'list_markers' => ['label' => __('Markers'), 'db' => 'markers'],
        'operations' => ['label' => __('Operations'), 'db' => 'operations'],
      ];
    }
    return $this->_displayColumns;
  }
  public function getListMarkers($map)
  {
    $this->assign('map', $map);
    return parent::getContent('gmapListMarkers');
  }
  public function getListOperations($map)
  {
    $this->assign('map', $map);
    $this->assign('editLink', $this->getModule()->getEditMapLink($map['id']));
    return parent::getContent('gmapListOperations');
  }
  public function getTabContent()
  {
    $list = $this->getModel()->getAdminListPage();
    frameGmp::_()->addScript('admin.gmap.list', $this->getModule()->getModPath() . 'js/admin.gmap.list.js', ['jquery'], GMP_VERSION_PLUGIN . '-native-list-4');
    frameGmp::_()->addJSVar('admin.gmap.list', 'gmpMapListConfig', [
      'listUrl' => uriGmp::mod('gmap', 'getAdminListPage', ['reqType' => 'ajax']),
      'removeUrl' => uriGmp::mod('gmap', 'removeGroup', ['reqType' => 'ajax']),
      'cloneUrl' => uriGmp::mod('gmap', 'cloneMapGroup', ['reqType' => 'ajax']),
      'nonce' => wp_create_nonce('gmp_nonce'),
      'initial' => [
        'page' => $list['page'],
        'perPage' => $list['perPage'],
        'sort' => $list['sort'],
        'dir' => $list['dir'],
        'recordsTotal' => $list['recordsTotal'],
      ],
      'labels' => [
        'of' => __('of', GMP_LANG_CODE),
        'maps' => __('maps', GMP_LANG_CODE),
        'confirmDelete' => __('Delete selected maps?', GMP_LANG_CODE),
        'confirmClone' => __('Clone selected maps?', GMP_LANG_CODE),
        'requestFailed' => __('The request failed. Please try again.', GMP_LANG_CODE),
        'deleted' => __('Maps deleted.', GMP_LANG_CODE),
        'cloned' => __('Maps cloned.', GMP_LANG_CODE),
      ],
    ]);
    frameGmp::_()->addStyle('admin.gmap.list', $this->getModule()->getModPath() . 'css/admin.gmap.list.css', [], GMP_VERSION_PLUGIN . '-native-list-6');

    $this->assign('addNewLink', frameGmp::_()->getModule('options')->getTabUrl('gmap_add_new'));
    $this->assign('list', $list);
    return parent::getContent('gmapAdmin');
  }
  public function getAdminListRows($maps)
  {
    $this->assign('maps', $maps);
    return parent::getContent('gmapAdminListRows');
  }
  public function getEditMap($id = 0)
  {
    $editMap = $id ? true : false;
    $isPro = frameGmp::_()->getModule('supsystic_promo')->isPro();
    $gMapApiParams = ['language' => ''];
    $markerLists = $this->getModule()->getMarkerLists();
    $positionsList = $this->getModule()->getControlsPositions();
    $customControlsUnit = $this->getModule()->getCustomControlsUnit();

    $allStylizationsList = $this->getModule()->getStylizationsList();
    $stylizationsForSelect = ['none' => __('None', GMP_LANG_CODE)];

    foreach ($allStylizationsList as $styleName => $json) {
      $stylizationsForSelect[$styleName] = $styleName; // JSON data will be attached on js side
    }
    frameGmp::_()->getModule('templates')->loadJqGrid();
    frameGmp::_()->addScript('jquery-ui-sortable');
    frameGmp::_()->addScript('wp.tabs', GMP_JS_PATH . 'wp.tabs.js');
    frameGmp::_()->addScript('admin.gmap', $this->getModule()->getModPath() . 'js/admin.gmap.js');
    $adminGmapEditPath = $this->getModule()->getModPath() . 'js/admin.gmap.edit.js';
    $adminGmapEditFile = $this->getModule()->getModDir() . 'js' . DS . 'admin.gmap.edit.js';
    frameGmp::_()->addScript('admin.gmap.edit', $adminGmapEditPath, [], filemtime($adminGmapEditFile));
    frameGmp::_()->addScript('admin.marker.edit', frameGmp::_()->getModule('marker')->getModPath() . 'js/admin.marker.edit.js', [], filemtime(frameGmp::_()->getModule('marker')->getModDir() . 'js' . DS . 'admin.marker.edit.js'));

    frameGmp::_()->addStyle('admin.gmap', $this->getModule()->getModPath() . 'css/admin.gmap.css', [], filemtime($this->getModule()->getModDir() . 'css' . DS . 'admin.gmap.css'));
    // Editor layout: group tabs, search, cards and switches over the same rows and fields
    frameGmp::_()->addScript('admin.gmap.settings-ui', $this->getModule()->getModPath() . 'js/admin.gmap.settings-ui.js', ['jquery'], GMP_VERSION_PLUGIN . '-mapui-3', true);
    frameGmp::_()->addStyle('admin.gmap.settings-ui', $this->getModule()->getModPath() . 'css/admin.gmap.settings-ui.css', [], GMP_VERSION_PLUGIN . '-mapui-4');
    frameGmp::_()->addJSVar('admin.gmap.settings-ui', 'gmpMapUi', $this->getModule()->getSettingsUiTexts());

    frameGmp::_()->addJSVar('admin.gmap.edit', 'gmpMapShortcode', GMP_SHORTCODE);
    frameGmp::_()->addJSVar('admin.gmap.edit', 'gmpAllStylizationsList', $allStylizationsList);
    frameGmp::_()->addJSVar('admin.gmap.edit', 'gmpMapEditTexts', [
      'copied' => __('JSON copied to clipboard', GMP_LANG_CODE),
      'noTheme' => __('Select a theme first', GMP_LANG_CODE),
      'libNotLoaded' => __('Google Maps did not load on this page, so the map preview is not shown. You can still change and save the map settings. Usually a browser extension (ad or privacy blocker), a cookie consent plugin or a plugin that delays or combines JavaScript blocks maps.googleapis.com: the browser console shows the error.', GMP_LANG_CODE),
    ]);
    frameGmp::_()->addJSVar('admin.gmap.edit', 'gmpMapsListUrl', frameGmp::_()->getModule('options')->getTabUrl('gmap'));

    // jqGrid tables urls
    $gmpMarkersTblDataUrl = uriGmp::mod('marker', 'getListForTbl', ['reqType' => 'ajax', 'map_id' => $id, '_wpnonce' => wp_create_nonce('gmp_nonce')]);
    frameGmp::_()->addJSVar('admin.gmap.edit', 'gmpMarkersTblDataUrl', $gmpMarkersTblDataUrl);
    frameGmp::_()->addJSVar('admin.marker.edit', 'gmpMarkersTblDataUrl', $gmpMarkersTblDataUrl);

    if ($isPro) {
      $gmpShapesTblDataUrl = uriGmp::mod('shape', 'getListForTbl', ['reqType' => 'ajax', 'map_id' => $id, '_wpnonce' => wp_create_nonce('gmp_nonce')]);
      frameGmp::_()->addJSVar('admin.gmap.edit', 'gmpShapesTblDataUrl', $gmpShapesTblDataUrl);
      frameGmp::_()->addJSVar('admin.shape.edit', 'gmpShapesTblDataUrl', $gmpShapesTblDataUrl);
    }
    if ($editMap) {
      $map = $this->getModel()->getMapById($id);
      $gMapApiParams = $map['params'];
      $mapMarkersGroupsList = [];
      $mapMarkersGroups = [];

      if ($map['markers'] && !empty($map['markers'])) {
        foreach ($map['markers'] as $marker) {
          if ($marker['marker_group_id']) {
            if (in_array($marker['marker_group_id'], $mapMarkersGroupsList)) {
              continue;
            }
            array_push($mapMarkersGroupsList, $marker['marker_group_id']);
          }
        }
      }
      if ($mapMarkersGroupsList) {
        $allMarkerGroupsList = frameGmp::_()->getModule('marker_groups')->getModel()->getAllMarkerGroups();

        foreach ($allMarkerGroupsList as $group) {
          if (in_array($group['id'], $mapMarkersGroupsList)) {
            array_push($mapMarkersGroups, $group);
          }
        }
        $map['marker_groups'] = $mapMarkersGroups;
      }

      $this->assign('map', $map);

      frameGmp::_()->addJSVar('admin.gmap.edit', 'gmpMainMap', $map);

      if ($isPro) {
        frameGmp::_()->addScript('gmap.path.decoder', frameGmp::_()->getModule('heatmap')->getModPath() . 'js/path.decoder.js');
        frameGmp::_()->addScript('admin.router.js', frameGmp::_()->getModule('heatmap')->getModPath() . 'js/admin.router.js', [], filemtime(frameGmp::_()->getModule('heatmap')->getModDir() . 'js' . DS . 'admin.router.js'));
        $apiKey = frameGmp::_()->getModule('options')->get('user_api_key');
        frameGmp::_()->addJSVar('admin.router.js', 'gmpApiKey', $apiKey);
        $routeData = frameGmp::_()->getModule('heatmap')->getModel()->getRouteByMapId($id);
        if (!empty($routeData['json'])) {
          frameGmp::_()->addJSVar('admin.router.js', 'gmpRouterJson', $routeData['json']);
        }
        $this->assign('routeData', $routeData);
      }
    }

    $this->connectMapsAssets($gMapApiParams, true);

    $this->assign('editMap', $editMap);
    $this->assign('isPro', $isPro);
    $this->assign(
      'icons',
      frameGmp::_()
        ->getModule('icons')
        ->getModel()
        ->getIcons(['fields' => 'id, path, title']),
    );
    $this->assign('countries', $this->getModule()->getCountriesList());
    $this->assign('stylizationsForSelect', $stylizationsForSelect);
    $this->assign('positionsList', $positionsList);
    $this->assign('customControlsUnit', $customControlsUnit);
    $this->assign('mainLink', frameGmp::_()->getModule('supsystic_promo')->getMainLink());
    $this->assign('markerLists', $markerLists);
    $this->assign(
      'markerGroupsForSelect',
      frameGmp::_()
        ->getModule('marker_groups')
        ->getModel()
        ->getMarkerGroupsForSelect(['0' => __('None', GMP_LANG_CODE)]),
    );
    $this->assign('viewId', $editMap ? $map['view_id'] : 'preview_id_' . mt_rand(1, 9999));
    $this->assign('promoModPath', frameGmp::_()->getModule('supsystic_promo')->getModPath());


    return parent::getContent('gmapEditMap');
  }
  public function connectMapsAssets($params, $forAdminArea = false)
  {
    if (!$forAdminArea && isset($params['is_static']) && (int) $params['is_static']) {
      // Maybe we will need some additional assets in future, for now - it's light as lighting :)
      if (frameGmp::_()->getModule('supsystic_promo')->isPro() && frameGmp::_()->getModule('add_map_options') && method_exists(frameGmp::_()->getModule('add_map_options'), 'connectStaticMapCore')) {
        frameGmp::_()->getModule('add_map_options')->connectStaticMapCore();
      }
    } else {
      $params['language'] = isset($params['language']) && !empty($params['language']) ? $params['language'] : utilsGmp::getLangCode2Letter();

      $coreGmapPath = $this->getModule()->getModPath() . 'js/core.gmap.js';
      $coreGmapFile = $this->getModule()->getModDir() . 'js' . DS . 'core.gmap.js';
      $coreMarkerPath = frameGmp::_()->getModule('marker')->getModPath() . 'js/core.marker.js';
      $coreMarkerFile = frameGmp::_()->getModule('marker')->getModDir() . 'js' . DS . 'core.marker.js';
      // A language code only: the value may come from a shortcode and is a part of the URL
      frameGmp::_()->addScript('google_maps_api', $this->getApiUrl() . '&language=' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $params['language']));
      frameGmp::_()->addScript('core.gmap', $coreGmapPath, [], filemtime($coreGmapFile));
      frameGmp::_()->addScript('core.marker', $coreMarkerPath, [], filemtime($coreMarkerFile));
      if ((isset($params['marker_clasterer']) && $params['marker_clasterer'] != 'none') || $forAdminArea) {
        //frameGmp::_()->addScript('core.markerclusterer', $this->getModule()->getModPath(). 'js/core.markerclusterer.min.js');
        $coreMarkerClustererPath = $this->getModule()->getModPath() . 'js/core.markerclusterer.js';
        $coreMarkerClustererFile = $this->getModule()->getModDir() . 'js' . DS . 'core.markerclusterer.js';
        frameGmp::_()->addScript('core.markerclusterer', $coreMarkerClustererPath, [], filemtime($coreMarkerClustererFile));
      }

      frameGmp::_()->addStyle('core.gmap', $this->getModule()->getModPath() . 'css/core.gmap.css', [], filemtime($this->getModule()->getModDir() . 'css' . DS . 'core.gmap.css'));

      dispatcherGmp::doAction('afterConnectMapAssets', $params, $forAdminArea);
    }
  }
  /**
   * PRO features that enqueue their files while the map HTML is drawn, not in connectMapsAssets(): the directions
   * button, the full screen / print buttons and the checkbox filter of the markers list. Builder previews draw maps by
   * AJAX / REST, so those files never reached the preview and the markers list failed on the missing directions code.
   * The same PRO calls are made here for a map with these options, and their HTML output is thrown away.
   */
  public function connectMapDrawAssets($params)
  {
    if (!is_array($params) || !frameGmp::_()->getModule('supsystic_promo')->isPro()) {
      return;
    }
    // The PRO templates read the view ids from both places (map and params), as drawMap() sets them
    $params['view_id'] = 'builder_preview';
    $params['view_html_id'] = 'google_map_easy_builder_preview';
    $map = ['id' => 0, 'view_id' => $params['view_id'], 'view_html_id' => $params['view_html_id'], 'params' => $params, 'markers' => [], 'html_options' => []];
    ob_start();
    try {
      $directions = frameGmp::_()->getModule('directions');
      if (!empty($params['enable_directions_btn']) && $directions && method_exists($directions, 'addDirectionsBtn')) {
        $directions->addDirectionsBtn($map);
      }
      $mapOptions = frameGmp::_()->getModule('add_map_options');
      if ((!empty($params['enable_full_screen_btn']) || !empty($params['enable_infownd_print_btn'])) && $mapOptions && method_exists($mapOptions, 'addMapBottomControls')) {
        $mapOptions->addMapBottomControls($map);
      }
      $markersList = frameGmp::_()->getModule('markers_list');
      if (isset($params['markers_list_type']) && $params['markers_list_type'] === 'slider_checkbox_table' && $markersList && method_exists($markersList, 'addMapFiltersHtml')) {
        $markersList->addMapFiltersHtml($map);
      }
    } catch (\Throwable $e) {
    }
    ob_end_clean();
  }
  /**
   * Block editor preview (as in Ultimate Maps): the block's map comes as HTML from ServerSideRender, without a page load.
   * Nothing of the maps is loaded up front: the editor gets the list of the scripts and styles of each map, and
   * js/builder.preview.js loads the list of a map only when that map shows up. A post without maps loads nothing more.
   * @return array ['assets' => [['t' => js|css, 'h', 'src', 'data', 'before', 'after'], ...], 'maps' => [map id => [asset index, ...]], 'all' => [...]]
   */
  public function getBuilderPreviewAssets()
  {
    global $wpdb;
    $wpScripts = wp_scripts();
    $wpStyles = wp_styles();
    $maps = [];
    foreach ((array) $wpdb->get_results("SELECT id, params FROM {$wpdb->prefix}gmp_maps", ARRAY_A) as $row) {
      $params = utilsGmp::unserialize($row['params']);
      $maps[(int) $row['id']] = is_array($params) ? $params : [];
    }
    if (empty($maps)) {
      $maps = [0 => []];
    }
    $isPro = frameGmp::_()->getModule('supsystic_promo')->isPro();
    $heatmap = $isPro ? frameGmp::_()->getModule('heatmap') : null;
    $customControls = $isPro ? frameGmp::_()->getModule('custom_controls') : null;
    $frontendGmapFile = $this->getModule()->getModDir() . 'js' . DS . 'frontend.gmap.js';
    $res = ['assets' => [], 'maps' => [], 'all' => []];
    $index = [];
    foreach ($maps as $id => $params) {
      $queued = ['css' => $wpStyles->queue, 'js' => $wpScripts->queue];
      frameGmp::_()->getModule('templates')->loadCoreJs(true, true);
      $this->connectMapsAssets($params);
      // The same PRO additions as drawMap() and the PRO map views make on the site
      if ($heatmap && is_file($heatmap->getModDir() . 'js' . DS . 'frontend.router.js')) {
        frameGmp::_()->addScript('gmap.path.decoder', $heatmap->getModPath() . 'js/path.decoder.js');
        frameGmp::_()->addScript('frontend.router.js', $heatmap->getModPath() . 'js/frontend.router.js', [], filemtime($heatmap->getModDir() . 'js' . DS . 'frontend.router.js'));
        frameGmp::_()->addJSVar('frontend.router.js', 'gmpApiKey', frameGmp::_()->getModule('options')->get('user_api_key'));
      }
      if ($customControls && !empty($params['enable_custom_map_controls'])) {
        $groupsOptions = frameGmp::_()->getModule('marker_groups')->getModel()->getMarkerGroupsOptions();
        frameGmp::_()->addJSVar('core.custom_controls', 'g_gmpGroupsOptions', is_array($groupsOptions) ? $groupsOptions : []);
      }
      $this->connectMapDrawAssets($params);
      // Last: it starts the map as soon as it runs, so everything above must be loaded before it
      // (on the site it is a footer script, after the header scripts of the map)
      frameGmp::_()->addScript('frontend.gmap', $this->getModule()->getModPath() . 'js/frontend.gmap.js', ['jquery'], filemtime($frontendGmapFile), true);
      $list = [];
      foreach (['css' => $wpStyles, 'js' => $wpScripts] as $type => $deps) {
        $added = array_values(array_diff($deps->queue, $queued[$type]));
        // Only listed: nothing of it is printed on the page
        $deps->dequeue($added);
        foreach ($this->_builderPreviewOrder($deps, $added) as $handle) {
          $key = $type . ':' . $handle;
          if (!isset($index[$key])) {
            $asset = $this->_builderPreviewAsset($deps, $handle, $type);
            $index[$key] = $asset ? count($res['assets']) : -1;
            if ($asset) {
              $res['assets'][] = $asset;
            }
          }
          if ($index[$key] >= 0) {
            $list[] = $index[$key];
          }
        }
      }
      $res['maps'][$id] = $list;
      $res['all'] = array_values(array_unique(array_merge($res['all'], $list)));
    }
    return $res;
  }
  /**
   * Handles with their dependencies first, in the order WordPress would print them.
   */
  private function _builderPreviewOrder($deps, $handles, &$seen = [])
  {
    $out = [];
    foreach ($handles as $handle) {
      if (isset($seen[$handle]) || !isset($deps->registered[$handle])) {
        continue;
      }
      $seen[$handle] = true;
      $out = array_merge($out, $this->_builderPreviewOrder($deps, (array) $deps->registered[$handle]->deps, $seen), [$handle]);
    }
    return $out;
  }
  /**
   * One script or style for the builder preview list: its URL (as WordPress builds it) and its inline code.
   */
  private function _builderPreviewAsset($deps, $handle, $type)
  {
    $obj = $deps->registered[$handle];
    $isJs = $type === 'js';
    $data = $isJs ? $deps->get_data($handle, 'data') : '';
    $before = $isJs ? $deps->get_data($handle, 'before') : [];
    $after = $deps->get_data($handle, 'after');
    $src = $obj->src;
    if ($src) {
      if (!preg_match('|^(https?:)?//|', $src) && !($deps->content_url && strpos($src, $deps->content_url) === 0)) {
        $src = $deps->base_url . $src;
      }
      $ver = $obj->ver === null ? '' : ($obj->ver ? $obj->ver : $deps->default_version);
      if ($ver !== '' && $ver !== false) {
        $src = add_query_arg('ver', $ver, $src);
      }
      $src = esc_url_raw(apply_filters($isJs ? 'script_loader_src' : 'style_loader_src', $src, $handle));
    } elseif (!$data && empty($before) && empty($after)) {
      return null; // a group handle like "jquery": its dependencies carry the files
    }
    return [
      't' => $type,
      'h' => $handle,
      'src' => $src ? $src : '',
      // The core is enqueued again for every map: its localized data repeats, one copy is enough
      'data' => is_string($data) ? implode("\n", array_unique(explode("\n", $data))) : '',
      'before' => is_array($before) ? implode("\n", array_filter($before, 'is_string')) : '',
      'after' => is_array($after) ? implode("\n", array_filter($after, 'is_string')) : '',
    ];
  }

  public function generateSocialSharingHtml($map)
  {
    $res = '';
    $socialSharingHtml = apply_filters('supsystic_gmap_sm_html', '', $map);

    if (!empty($socialSharingHtml)) {
      $res = $socialSharingHtml;
    }

    return $res;
  }
}
