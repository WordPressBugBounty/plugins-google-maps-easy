// Block editor preview (as in Ultimate Maps): a map arrives as HTML without a page load. When the first map shows up,
// the list of each map's scripts and styles is asked from the server once (window.gmpBuilderPreview: url, nonce);
// then a map's files are loaded in WordPress order and the map is started the usual way.
// Posts without maps load nothing more.
(function () {
  var cfg = window.gmpBuilderPreview;
  if (!cfg || typeof Promise === 'undefined' || !document.querySelectorAll) {
    return;
  }
  var started = {};
  var chain = Promise.resolve();
  var real = null;
  var listReady = null;

  function getList() {
    if (cfg.assets) {
      return Promise.resolve();
    }
    if (!listReady) {
      listReady = new Promise(function (resolve) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', cfg.url, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function () {
          try {
            var res = JSON.parse(xhr.responseText);
            if (res && res.success && res.data) {
              cfg.assets = res.data.assets || [];
              cfg.maps = res.data.maps || {};
              cfg.all = res.data.all || [];
            }
          } catch (e) {}
          resolve();
        };
        xhr.onerror = function () {
          resolve();
        };
        xhr.send('nonce=' + encodeURIComponent(cfg.nonce || ''));
      });
    }
    return listReady;
  }

  function onPage(asset) {
    var attr = asset.t === 'js' ? 'src' : 'href';
    var els = document.querySelectorAll(asset.t === 'js' ? 'script[src]' : 'link[href]');
    var base = asset.src.split('?')[0];
    for (var i = 0; i < els.length; i++) {
      if ((els[i].getAttribute(attr) || '').split('?')[0] === base) {
        return true;
      }
    }
    return false;
  }
  function addInline(code, css) {
    if (!code) {
      return;
    }
    var el = document.createElement(css ? 'style' : 'script');
    if (css) {
      el.textContent = code;
    } else {
      el.text = code;
    }
    document.head.appendChild(el);
  }
  function load(i) {
    var asset = cfg.assets && cfg.assets[i];
    if (!asset || started[i]) {
      return Promise.resolve();
    }
    started[i] = true;
    if (asset.src && onPage(asset)) {
      return Promise.resolve();
    }
    if (asset.t === 'css') {
      if (asset.src) {
        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = asset.src;
        document.head.appendChild(link);
      }
      addInline(asset.after, true);
      return Promise.resolve();
    }
    addInline(asset.data);
    addInline(asset.before);
    if (!asset.src) {
      addInline(asset.after);
      return Promise.resolve();
    }
    return new Promise(function (resolve) {
      var script = document.createElement('script');
      script.src = asset.src;
      script.onload = script.onerror = function () {
        addInline(asset.after);
        resolve();
      };
      document.head.appendChild(script);
    });
  }
  // Maps handed over (window.gmpAllMapsInfo) and not started yet
  function waitingMapIds() {
    var maps = window.gmpAllMapsInfo || [];
    var done = window.g_gmpInitializedMapViews || {};
    var ids = [];
    for (var i = 0; i < maps.length; i++) {
      if (maps[i] && !done[maps[i].view_html_id]) {
        ids.push(String(maps[i].id));
      }
    }
    return ids;
  }
  function loadFor(ids) {
    for (var i = 0; i < ids.length; i++) {
      var list = (cfg.maps && cfg.maps[ids[i]]) || cfg.all || [];
      for (var j = 0; j < list.length; j++) {
        (function (index) {
          chain = chain.then(function () {
            return load(index);
          });
        })(list[j]);
      }
    }
    return chain;
  }
  // The map script of each map calls gmpWaitForFrontendMaps(): first its files are loaded, then the real one runs
  function wait() {
    var args = arguments;
    getList()
      .then(function () {
        return loadFor(waitingMapIds());
      })
      .then(function () {
        take();
        if (real) {
          real.apply(window, args);
        }
      });
  }
  function take() {
    if (typeof window.gmpWaitForFrontendMaps === 'function' && window.gmpWaitForFrontendMaps !== wait) {
      real = window.gmpWaitForFrontendMaps;
      window.gmpWaitForFrontendMaps = wait;
    }
  }
  take();
  if (!real) {
    window.gmpWaitForFrontendMaps = wait;
  }
  if (waitingMapIds().length) {
    wait();
  }
})();
