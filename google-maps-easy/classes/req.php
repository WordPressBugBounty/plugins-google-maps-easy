<?php

#[AllowDynamicProperties]
class reqGmp
{
  protected static $_requestData;
  protected static $_requestMethod;

  public static function init()
  {
    // Empty for now
  }
  public static function startSession()
  {
    if (!utilsGmp::isSessionStarted()) {
      session_start();
    }
  }
  /**
   * @param string $name key in variables array
   * @param string $from from where get result = "all", "input", "get"
   * @param mixed $default default value - will be returned if $name wasn't found
   * @return mixed value of a variable, if didn't found - $default (NULL by default)
   */

  public static function sanitize_array(&$array, $parentKey = '')
  {
    $keys = ['description'];
    foreach ($array as $key => &$value) {
      if (in_array($key, $keys)) {
        if (!is_array($value)) {
          if ($key == 'description') {
            if (!empty($value)) {
              $value = self::ksesSlashed($value);
            }
          } else {
            $value = wp_kses_post($value, $allowed);
          }
        }
      } else {
        if (!is_array($value)) {
          $value = wp_kses_post(sanitize_text_field($value));
          // Roles that may manage maps without the right to publish any HTML, and visitors
          if ('marker_link_src' === $key && utilsGmp::isScriptUrl($value) && (!function_exists('wp_get_current_user') || !current_user_can('unfiltered_html'))) {
            $value = '';
          }
        } else {
          self::sanitize_array($value);
        }
      }
    }
    return $array;
  }
  /**
   * wp_kses_post() of HTML as it comes in $_POST / $_GET, where WordPress adds a backslash before every quote.
   * Up to WordPress 7.1 kses removed the backslash before " inside the tags itself (wp_kses_stripslashes() in
   * wp_kses_split2()), so the attributes came out clean. The kses of WordPress 7.2 keeps it: links, pictures,
   * classes and styles of descriptions were broken on save. Where kses does not do it any more, the tags get the
   * same treatment first, so the result is the same as before on every version; text outside the tags is untouched.
   */
  public static function ksesSlashed($value)
  {
    static $tagsKeepSlashes = null;
    if ($tagsKeepSlashes === null) {
      $tagsKeepSlashes = strpos(wp_kses_post('<a title=\"x\">x</a>'), '\\') !== false;
    }
    if ($tagsKeepSlashes && strpos($value, '\\"') !== false) {
      // The elements wp_kses_split() hands to wp_kses_split2()
      $value = preg_replace_callback(
        '%(<!--.*?(-->|$))|(<[^>]*(>|$)|>)%',
        function ($matches) {
          return function_exists('wp_kses_stripslashes') ? wp_kses_stripslashes($matches[0]) : preg_replace('%\\\\"%', '"', $matches[0]);
        },
        $value,
      );
    }
    return wp_kses_post($value);
  }

  public static function getVar($name, $from = 'all', $default = null)
  {
    $from = strtolower($from);
    if ($from == 'all') {
      if (isset($_GET[$name])) {
        $from = 'get';
      } elseif (isset($_POST[$name])) {
        $from = 'post';
      }
    }

    switch ($from) {
      case 'get':
        if (isset($_GET[$name])) {
          if (is_array($_GET[$name])) {
            return self::sanitize_array($_GET[$name]);
          } else {
            return sanitize_text_field($_GET[$name]);
          }
        }
        break;
      case 'post':
        if (isset($_POST[$name])) {
          if (is_array($_POST[$name])) {
            return self::sanitize_array($_POST[$name]);
          } else {
            return sanitize_text_field($_POST[$name]);
          }
        }
        break;
      case 'session':
        if (isset($_SESSION[$name])) {
          if (is_array($_SESSION[$name])) {
            return self::sanitize_array($_SESSION[$name]);
          } else {
            return sanitize_text_field($_SESSION[$name]);
          }
        }
        break;
      case 'server':
        if (isset($_SERVER[$name])) {
          if (is_array($_SERVER[$name])) {
            return self::sanitize_array($_SERVER[$name]);
          } else {
            return sanitize_text_field($_SERVER[$name]);
          }
        }
        break;
      case 'file':
      case 'files':
        if (isset($_FILES[$name])) {
          return $_FILES[$name];
        }
        break;
      case 'cookie':
        if (isset($_COOKIE[$name])) {
          $value = sanitize_text_field($_COOKIE[$name]);
          if (strpos($value, '_JSON:') === 0) {
            $value = explode('_JSON:', $value);
            $value = utilsGmp::jsonDecode(array_pop($value));
          }
          return sanitize_text_field($value);
        }
        break;
    }
    return $default;
  }
  public static function isEmpty($name, $from = 'all')
  {
    $val = self::getVar($name, $from);
    return empty($val);
  }
  public static function setVar($name, $val, $in = 'input')
  {
    $in = strtolower($in);
    if (is_array($val)) {
      $val = self::sanitize_array($val);
    } else {
      $val = sanitize_text_field($val);
    }
    switch ($in) {
      case 'get':
        $_GET[$name] = $val;
        break;
      case 'post':
        $_POST[$name] = $val;
        break;
      case 'session':
        $_SESSION[$name] = $val;
        break;
    }
  }
  public static function clearVar($name, $in = 'input')
  {
    $in = strtolower($in);
    switch ($in) {
      case 'get':
        if (isset($_GET[$name])) {
          unset($_GET[$name]);
        }
        break;
      case 'post':
        if (isset($_POST[$name])) {
          unset($_POST[$name]);
        }
        break;
      case 'session':
        if (isset($_SESSION[$name])) {
          unset($_SESSION[$name]);
        }
        break;
    }
  }
  public static function get($what)
  {
    $what = strtolower($what);
    switch ($what) {
      case 'get':
        if (is_array($_GET)) {
          return self::sanitize_array($_GET);
        } else {
          return sanitize_text_field($_GET);
        }
        break;
      case 'post':
        if (is_array($_POST)) {
          return self::sanitize_array($_POST);
        } else {
          return sanitize_text_field($_POST);
        }
        break;
      case 'session':
        if (is_array($_SESSION)) {
          return self::sanitize_array($_SESSION);
        } else {
          return sanitize_text_field($_SESSION);
        }
        break;
      case 'files':
        $files = null;
        if (!empty($_FILES['kml_file']) && !empty($_FILES['kml_file']['name'])) {
          $fileInfo = wp_check_filetype(basename($_FILES['kml_file']['name']));
          if (!empty($fileInfo['ext']) && !empty($files['kml_file'])) {
            $files = $_FILES['kml_file'];
          }
          return $files;
        }
        break;
    }
    return null;
  }
  public static function getMethod()
  {
    if (!self::$_requestMethod) {
      self::$_requestMethod = strtoupper(self::getVar('method', 'all', $_SERVER['REQUEST_METHOD']));
    }
    return self::$_requestMethod;
  }
  public static function getAdminPage()
  {
    $pagePath = self::getVar('page');
    if (!empty($pagePath) && strpos($pagePath, '/') !== false) {
      $pagePath = explode('/', $pagePath);
      return str_replace('.php', '', $pagePath[count($pagePath) - 1]);
    }
    return false;
  }
  public static function getRequestUri()
  {
    return $_SERVER['REQUEST_URI'];
  }
  public static function getMode()
  {
    $mod = '';
    if (!($mod = self::getVar('mod'))) {
      //Frontend usage
      $mod = self::getVar('page');
    } //Admin usage
    return $mod;
  }
}
