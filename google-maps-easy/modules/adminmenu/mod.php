<?php
class adminmenuGmp extends moduleGmp
{
  protected $_mainSlug = 'google-maps-easy';
  private $_mainCap = 'manage_options';
  public function init()
  {
    parent::init();
    add_action('admin_menu', [$this, 'initMenu'], 9);
    add_action('admin_head', [$this, 'printMenuIconStyle']);
    // After add_menu_page: mark the item for the spacing around the Supsystic group (.claude/fix/shared/sidebar-group-spacing.md)
    add_action('admin_menu', [$this, 'markMenuGroup'], 999);
    $plugName = plugin_basename(GMP_DIR . GMP_MAIN_FILE);
    // add_filter('plugin_action_links_'. $plugName, array($this, 'addSettingsLinkForPlug') );
  }
  // public function addSettingsLinkForPlug($links) {
  // 	$mainLink = 'https://supsystic.com/';
  // 	$twitterStatus = sprintf(__('Cool WordPress plugins from supsystic.com developers. I tried %s - and this was what I need! #supsystic.com', GMP_LANG_CODE), GMP_WP_PLUGIN_NAME);
  // 	array_unshift($links, '<a href="'. $this->getMainLink(). '">'. __('Settings', GMP_LANG_CODE). '</a>');
  // 	array_push($links, '<a title="'. __('More plugins for your WordPress site here!', GMP_LANG_CODE). '" href="'. $mainLink. '" target="_blank">supsystic.com</a>');
  // 	array_push($links, '<a title="'. __('Spread the word!', GMP_LANG_CODE). '" href="https://www.facebook.com/sharer/sharer.php?u='. urlencode($mainLink). '" target="_blank" class="dashicons-before dashicons-facebook-alt"></a>');
  // 	array_push($links, '<a title="'. __('Spread the word!', GMP_LANG_CODE). '" href="https://twitter.com/home?status='. urlencode($twitterStatus). '" target="_blank" class="dashicons-before dashicons-twitter"></a>');
  // 	array_push($links, '<a title="'. __('Spread the word!', GMP_LANG_CODE). '" href="https://plus.google.com/share?url='. urlencode($mainLink). '" target="_blank" class="dashicons-before dashicons-googleplus"></a>');
  // 	return $links;
  // }
  public function initMenu()
  {
    $mainCap = $this->getMainCap();
    $mainSlug = dispatcherGmp::applyFilters('adminMenuMainSlug', $this->_mainSlug);
    $mainMenuPageOptions = [
      'page_title' => GMP_WP_PLUGIN_NAME,
      'menu_title' => GMP_WP_PLUGIN_NAME,
      'capability' => $mainCap,
      'menu_slug' => $mainSlug,
      'function' => [frameGmp::_()->getModule('options'), 'getAdminPage'],
    ];
    $mainMenuPageOptions = dispatcherGmp::applyFilters('adminMenuMainOption', $mainMenuPageOptions);
    // Supsystic icon, and the place right under Dashboard next to CES (2.1) and the other Supsystic plugins
    // (.claude/fix/shared/adminbar-new-items.md). A string position: integers collide with core items.
    add_menu_page($mainMenuPageOptions['page_title'], $mainMenuPageOptions['menu_title'], $mainMenuPageOptions['capability'], $mainMenuPageOptions['menu_slug'], $mainMenuPageOptions['function'], GMP_IMG_PATH . 'supsystic-adminbar.png', '2.4');
    $this->_menuSlugUsed = $mainMenuPageOptions['menu_slug'];
    // No WP sidebar submenu: sections are reached through the plugin's own navigation.
  }
  private $_menuSlugUsed = '';
  /**
   * The Supsystic items stand together under Dashboard; each one carries this class, and the CSS in
   * printMenuIconStyle() puts space above the first and below the last, whichever plugins are installed.
   */
  public function markMenuGroup()
  {
    global $menu;
    if ($this->_menuSlugUsed === '' || !is_array($menu)) {
      return;
    }
    foreach ($menu as $k => $item) {
      if (isset($item[2]) && $item[2] === $this->_menuSlugUsed && isset($item[4]) && strpos((string) $item[4], 'supsystic-menu-group') === false) {
        $menu[$k][4] = trim($item[4] . ' supsystic-menu-group');
      }
    }
  }
  public function printMenuIconStyle()
  {
    if ($this->_menuSlugUsed === '') {
      return;
    }
    // The id WordPress gives the menu item (wp-admin/menu-header.php)
    $id = '#adminmenu #' . esc_attr(preg_replace('|[^a-zA-Z0-9_:.]|', '-', 'toplevel_page_' . $this->_menuSlugUsed));
    $icon = esc_url(GMP_IMG_PATH . 'supsystic-adminbar.png');
    // Monochrome like the WP icons: the logo's silhouette as a mask painted with the menu's own colour (scheme,
    // hover, current). The <img> stays as the fallback for browsers without mask support.
    echo '<style id="gmp-menu-icon">' .
      $id . ' .wp-menu-image img { display: none; }' .
      $id . ' .wp-menu-image::before { content: ""; display: block; box-sizing: content-box; width: 20px; height: 20px; padding: 7px 0 0; margin: 0 auto; background-color: currentColor;' .
      // content-box: the mask sits in the 20px box under the padding, not 3.5px higher across padding + box
      ' -webkit-mask: url("' . $icon . '") center / 20px 20px no-repeat content-box; mask: url("' . $icon . '") center / 20px 20px no-repeat content-box;' .
      // The gear turns once around its own centre on hover and back on leave, as the supsystic.com logo
      ' transform-origin: 50% calc(100% - 10px); transition: transform .6s cubic-bezier(.4, 0, .2, 1), background-color .2s ease, color .1s ease-in; }' .
      // While hovered or focused the gear is Supsystic cyan; otherwise the WP scheme colours
      $id . ':hover .wp-menu-image::before, ' . $id . ' > a:focus .wp-menu-image::before { transform: rotate(360deg); background-color: #4ae8ea; }' .
      '@media (prefers-reduced-motion: reduce) { ' .
      $id . ' .wp-menu-image::before { transition: color .1s ease-in; } ' .
      $id . ':hover .wp-menu-image::before, ' . $id . ' > a:focus .wp-menu-image::before { transform: none; } }' .
      // Space above the first Supsystic item and below the last (the same rules in every Supsystic plugin)
      '#adminmenu li:not(.supsystic-menu-group) + li.supsystic-menu-group { margin-top: 8px; }' .
      '#adminmenu li.supsystic-menu-group + li:not(.supsystic-menu-group) { margin-top: 8px; }' .
      '</style>';
  }
  public function getMainLink()
  {
    return uriGmp::_(['baseUrl' => admin_url('admin.php'), 'page' => $this->getMainSlug()]);
  }
  public function getMainSlug()
  {
    return $this->_mainSlug;
  }
  public function getMainCap()
  {
    return dispatcherGmp::applyFilters('adminMenuAccessCap', $this->_mainCap);
  }
}
