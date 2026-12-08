<?php
class optionsGmp extends moduleGmp
{
  private $_tabs = [];
  private $_options = [];
  private $_optionsToCategoires = []; // For faster search

  public function init()
  {
    dispatcherGmp::addAction('afterModulesInit', [$this, 'initAllOptValues']);
    dispatcherGmp::addFilter('mainAdminTabs', [$this, 'addAdminTab']);
  }
  public function addAdminTab($tabs)
  {
    $tabs['settings'] = [
      'label' => __('Settings', GMP_LANG_CODE),
      'callback' => [$this, 'getSettingsTabContent'],
      'fa_icon' => 'fa-gear',
      'sort_order' => 60,
    ];
    return $tabs;
  }
  public function getSettingsTabContent()
  {
    return $this->getView()->getSettingsTabContent();
  }
  public function initAllOptValues()
  {
    // Just to make sure - that we loaded all default options values
    $this->getAll();
  }
  /**
   * This method provides fast access to options model method get
   * @see optionsModel::get($d)
   */
  public function get($code)
  {
    return $this->getModel()->get($code);
  }
  /**
   * This method provides fast access to options model method get
   * @see optionsModel::get($d)
   */
  public function isEmpty($code)
  {
    return $this->getModel()->isEmpty($code);
  }
  public function getAllowedPublicOptions()
  {
    // empty for now
    return [];
  }
  public function getAdminPage()
  {
    return $this->getView()->getAdminPage();
  }
  public function getTabs()
  {
    if (empty($this->_tabs)) {
      $this->_tabs = dispatcherGmp::applyFilters('mainAdminTabs', [
        //'main_page' => array('label' => __('Main Page', GMP_LANG_CODE), 'callback' => array($this, 'getTabContent'), 'wp_icon' => 'dashicons-admin-home', 'sort_order' => 0),
      ]);
      foreach ($this->_tabs as $tabKey => $tab) {
        if (!isset($this->_tabs[$tabKey]['url'])) {
          $this->_tabs[$tabKey]['url'] = $this->getTabUrl($tabKey);
        }
      }
      uasort($this->_tabs, [$this, 'sortTabsClb']);
    }
    return $this->_tabs;
  }
  public function sortTabsClb($a, $b)
  {
    if (isset($a['sort_order']) && isset($b['sort_order'])) {
      if ($a['sort_order'] > $b['sort_order']) {
        return 1;
      }
      if ($a['sort_order'] < $b['sort_order']) {
        return -1;
      }
    }
    return 0;
  }
  public function getTab($tabKey)
  {
    $this->getTabs();
    return isset($this->_tabs[$tabKey]) ? $this->_tabs[$tabKey] : false;
  }
  public function getTabContent()
  {
    return $this->getView()->getTabContent();
  }
  public function getActiveTab()
  {
    // Tab keys are plain slugs; anything else (entities, quotes, markup) is attacker input.
    $reqTab = sanitize_key((string) reqGmp::getVar('tab'));
    return empty($reqTab) ? $this->_getDefaultTab() : $reqTab;
  }
  /**
   * Tab shown when the plugin menu link is opened without ?tab=. A brand new install
   * lands on Overview exactly once; every visit after that goes straight to All Maps.
   * installerGmp::update() marks existing sites as visited when they upgrade.
   */
  private function _getDefaultTab()
  {
    static $defaultTab = null;
    if ($defaultTab === null) {
      $defaultTab = 'gmap';
      if (!get_option('gmp_default_page_visited')) {
        update_option('gmp_default_page_visited', 1);
        $defaultTab = 'overview';
      }
    }
    return $defaultTab;
  }
  public function getTabUrl($tab = '')
  {
    static $mainUrl;
    if (empty($mainUrl)) {
      $mainUrl = frameGmp::_()->getModule('adminmenu')->getMainLink();
    }
    return empty($tab) ? $mainUrl : $mainUrl . '&tab=' . $tab;
  }
  public function getRolesList()
  {
    if (!function_exists('get_editable_roles')) {
      require_once ABSPATH . '/wp-admin/includes/user.php';
    }
    return get_editable_roles();
  }
  public function getAvailableUserRolesSelect()
  {
    $rolesList = $this->getRolesList();
    $rolesListForSelect = [];
    foreach ($rolesList as $rKey => $rData) {
      $rolesListForSelect[$rKey] = $rData['name'];
    }
    return $rolesListForSelect;
  }
  public function getAll()
  {
    if (empty($this->_options)) {
      $this->_options = dispatcherGmp::applyFilters('optionsDefine', [
        'general' => [
          'label' => __('General', GMP_LANG_CODE),
          'opts' => [
            'api_domain' => [
              'label' => __('API Domain', GMP_LANG_CODE),
              'desc' => __('Sets domain for google API scripts', GMP_LANG_CODE),
              'def' => '',
              'html' => 'selectbox',
              'options' => ['https://maps.googleapis.com/' => 'https://maps.googleapis.com/', 'https://maps.google.cn/' => 'https://maps.google.cn/'],
              'attrs' => 'style="width: 300px;"',
            ],
            'api_region' => [
              'label' => __('API Region', GMP_LANG_CODE),
              'desc' => __('Optional two-letter region code for Google Maps API localization. Leave empty to use Google Maps default behavior. For Canada, use CA.', GMP_LANG_CODE),
              'def' => '',
              'html' => 'text',
              'attrs' => 'style="width: 300px;" placeholder="Default" maxlength="2"',
            ],
            'user_api_key' => [
              'label' => __('User API key', GMP_LANG_CODE),
              'desc' => __("Google shows the maps only with your own API key: without it every map shows Google's error message. Check the <a href='https://supsystic.com/documentation/create-google-maps-api-key/' target='_blank'>instruction</a> how to create it.", GMP_LANG_CODE),
              'def' => '',
              'html' => 'text',
              'attrs' => 'style="width: 300px;"',
            ],
            'access_roles' => [
              'label' => __('User role can use plugin', GMP_LANG_CODE),
              'desc' => __('User with next roles will have access to whole plugin from admin area.', GMP_LANG_CODE),
              'def' => 'administrator',
              'html' => 'selectlist',
              'options' => [$this, 'getAvailableUserRolesSelect'],
              'attrs' => 'style="width: 300px;"',
              'pro' => '',
            ],
          ],
        ],
      ]);
      $isPro = frameGmp::_()->getModule('supsystic_promo')->isPro();
      foreach ($this->_options as $catKey => $cData) {
        foreach ($cData['opts'] as $optKey => $opt) {
          $this->_optionsToCategoires[$optKey] = $catKey;
          if (isset($opt['pro']) && !$isPro) {
            $this->_options[$catKey]['opts'][$optKey]['pro'] = frameGmp::_()
              ->getModule('supsystic_promo')
              ->generateMainLink('utm_source=plugin&utm_medium=' . $optKey . '&utm_campaign=googlemaps');
          }
        }
      }
      $this->getModel()->fillInValues($this->_options);
    }
    return $this->_options;
  }
  public function getFullCat($cat)
  {
    $this->getAll();
    return isset($this->_options[$cat]) ? $this->_options[$cat] : false;
  }
  public function getCatOpts($cat)
  {
    $opts = $this->getFullCat($cat);
    return $opts ? $opts['opts'] : false;
  }
}
