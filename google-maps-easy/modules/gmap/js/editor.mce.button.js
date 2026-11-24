// Classic editor (wp_editor / TinyMCE) toolbar button: pick an Easy Google Maps map and insert its shortcode.
// The map list comes with the editor settings (tiny_mce_before_init), so nothing is loaded outside editors.
// Same look and behaviour as the other Supsystic buttons (.claude/fix/shared/classic-editor-buttons.md).
(function () {
  if (typeof tinymce === 'undefined' || !tinymce.PluginManager) {
    return;
  }
  // Supsystic buttons: the icon turns Supsystic cyan on hover, like the admin menu gear (same rule in every plugin)
  function addStyle(doc) {
    if (!doc || doc.getElementById('supsystic-mce-buttons-css')) {
      return;
    }
    var style = doc.createElement('style');
    style.id = 'supsystic-mce-buttons-css';
    style.textContent =
      '.mce-btn.mce-supsystic-mce-btn:hover .mce-ico,.mce-btn.mce-supsystic-mce-btn:focus .mce-ico{color:#4ae8ea}' +
      '.supsystic-mce-pick{padding:4px 2px}' +
      '.supsystic-mce-pick label{display:block;margin:0 0 6px;font-weight:600}' +
      '.supsystic-mce-pick input[type=search]{width:100%;box-sizing:border-box;margin:0 0 8px;padding:4px 8px;min-height:30px}' +
      '.supsystic-mce-pick select{width:100%;box-sizing:border-box;min-height:30px;max-width:none}' +
      '.supsystic-mce-pick .supsystic-mce-empty{margin:0 0 10px;color:#50575e}' +
      '.supsystic-mce-pick .supsystic-mce-create{display:inline-block;margin-top:10px}';
    (doc.head || doc.documentElement).appendChild(style);
  }
  // TinyMCE makes form fields inline-block and its containers nowrap: the search box and the list stood in one row and
  // the list went out of the window. A separate style tag, so it also applies when another Supsystic plugin added the
  // shared one above first.
  function addLayoutFix(doc) {
    if (!doc || doc.getElementById('supsystic-mce-buttons-layout-css')) {
      return;
    }
    var style = doc.createElement('style');
    style.id = 'supsystic-mce-buttons-layout-css';
    style.textContent =
      '.supsystic-mce-pick{white-space:normal}' +
      '.supsystic-mce-pick input[type=search],.supsystic-mce-pick select{display:block;width:100%}' +
      '.supsystic-mce-pick .supsystic-mce-create{white-space:normal}';
    (doc.head || doc.documentElement).appendChild(style);
  }
  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function getData(editor) {
    var d = editor.getParam('supsystic_gme_maps');
    if (typeof d === 'string') {
      try {
        d = JSON.parse(d);
      } catch (e) {
        d = null;
      }
    }
    return d && typeof d === 'object' ? d : { maps: [], i18n: {} };
  }

  tinymce.PluginManager.add('supsysticGoogleMap', function (editor) {
    var data = getData(editor);
    var t = data.i18n || {};
    addStyle(document);
    addLayoutFix(document);

    function open() {
      var maps = data.maps || [];
      var ids = { search: 'supsystic-gme-search-' + editor.id, select: 'supsystic-gme-select-' + editor.id };
      var html = '<div class="supsystic-mce-pick">';
      if (maps.length) {
        html += '<label for="' + ids.select + '">' + esc(t.select || 'Map') + '</label>';
        if (maps.length > 15) {
          html += '<input type="search" id="' + ids.search + '" placeholder="' + esc(t.search || 'Search maps') + '" autocomplete="off">';
        }
        html += '<select id="' + ids.select + '" size="' + Math.min(Math.max(maps.length, 4), 8) + '">';
        for (var i = 0; i < maps.length; i++) {
          html += '<option value="' + esc(maps[i].id) + '"' + (i === 0 ? ' selected' : '') + '>' + esc(maps[i].title) + ' (#' + esc(maps[i].id) + ')</option>';
        }
        html += '</select>';
      } else {
        html += '<p class="supsystic-mce-empty">' + esc(t.empty || 'There are no maps yet.') + '</p>';
      }
      if (data.createUrl) {
        html += '<a class="supsystic-mce-create" href="' + esc(data.createUrl) + '" target="_blank" rel="noopener">' + esc(t.create || 'Create a map in Easy Google Maps') + '</a>';
      }
      html += '</div>';

      var insert = function () {
        var sel = document.getElementById(ids.select);
        if (sel && sel.value) {
          editor.insertContent('[' + (data.shortcode || 'google_map_easy') + ' id="' + parseInt(sel.value, 10) + '"]');
        }
        win.close();
      };
      var buttons = [{ text: t.cancel || 'Cancel', onclick: 'close' }];
      if (maps.length) {
        buttons.unshift({ text: t.insert || 'Insert', subtype: 'primary', onclick: insert });
      }
      var win = editor.windowManager.open({
        title: t.title || 'Insert a Google Map',
        width: 460,
        // Room for the label, the search box, an 8-row list and the "Create" link: the list overflowed the window
        height: maps.length ? (maps.length > 15 ? 330 : 270) : 110,
        body: [{ type: 'container', html: html }],
        buttons: buttons,
        onPostRender: function () {
          var search = document.getElementById(ids.search);
          var sel = document.getElementById(ids.select);
          if (sel) {
            sel.addEventListener('dblclick', insert);
            sel.addEventListener('keydown', function (e) {
              if (e.keyCode === 13) {
                e.preventDefault();
                insert();
              }
            });
          }
          if (search && sel) {
            search.addEventListener('input', function () {
              var q = search.value.toLowerCase();
              var first = null;
              for (var j = 0; j < sel.options.length; j++) {
                var hit = !q || sel.options[j].text.toLowerCase().indexOf(q) > -1;
                sel.options[j].hidden = !hit;
                if (hit && !first) {
                  first = sel.options[j];
                }
              }
              if (first) {
                first.selected = true;
              }
            });
            search.focus();
          } else if (sel) {
            sel.focus();
          }
        },
      });
    }

    editor.addCommand('supsysticGoogleMap', open);
    editor.addButton('supsysticGoogleMap', {
      icon: 'dashicon dashicons-location',
      tooltip: t.tooltip || 'Insert a Google Map',
      classes: 'supsystic-mce-btn',
      cmd: 'supsysticGoogleMap',
    });
  });
})();
