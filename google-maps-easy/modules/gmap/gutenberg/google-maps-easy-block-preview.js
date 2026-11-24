// Block editor preview of the "Easy Google Maps by Supsystic" block (as in Ultimate Maps).
// ServerSideRender inserts the map HTML as markup, so its inline <script> (which hands the map data to frontend.gmap.js)
// never runs. This runs each such script once, the same way the page itself would.
(function () {
  if (typeof MutationObserver === 'undefined' || !document.documentElement) {
    return;
  }
  function runMapScripts(root) {
    if (!root || !root.querySelectorAll) {
      return;
    }
    var scripts = root.tagName === 'SCRIPT' ? [root] : root.querySelectorAll('script');
    for (var i = 0; i < scripts.length; i++) {
      var old = scripts[i];
      if (old.getAttribute('data-gmp-ran') || (old.type && old.type !== 'text/javascript') || old.textContent.indexOf('gmpAllMapsInfo') === -1) {
        continue;
      }
      old.setAttribute('data-gmp-ran', '1');
      var fresh = document.createElement('script');
      fresh.setAttribute('data-gmp-ran', '1');
      fresh.text = old.textContent;
      document.head.appendChild(fresh);
    }
  }
  new MutationObserver(function (records) {
    for (var i = 0; i < records.length; i++) {
      for (var j = 0; j < records[i].addedNodes.length; j++) {
        runMapScripts(records[i].addedNodes[j]);
      }
    }
  }).observe(document.documentElement, { childList: true, subtree: true });
  // The editor may load this file in <head>, before the content exists
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      runMapScripts(document.body);
    });
  } else {
    runMapScripts(document.body);
  }
})();
