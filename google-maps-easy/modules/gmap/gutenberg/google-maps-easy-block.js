(function (blocks, element, components, i18n, serverSideRender, blockEditor) {
  var el = element.createElement;
  var __ = i18n.__;
  var ServerSideRender = serverSideRender && serverSideRender.default ? serverSideRender.default : serverSideRender;
  var mapsData = window.gmpGutenbergMaps || {};
  var mapsOptions = mapsData.maps || [{ label: __('Select a map', 'google-maps-easy'), value: '' }];
  // The Supsystic icon, as in CES (inserter, toolbar, list view, placeholder)
  // draggable/pointerEvents: dragging the icon from the inserter dragged the picture itself, and the editor inserted
  // an image block with the logo instead of the map block (B073)
  var icon = mapsData.icon ? el('img', { src: mapsData.icon, alt: '', width: 24, height: 24, draggable: false, style: { width: 24, height: 24, pointerEvents: 'none' } }) : 'location-alt';
  var link = function (key, href, text) {
    return components.ExternalLink ? el(components.ExternalLink, { key: key, href: href }, text) : el('a', { key: key, href: href, target: '_blank', rel: 'noopener noreferrer' }, text);
  };
  var createLink = function () {
    return link('create', mapsData.createUrl, __('Create a map in Easy Google Maps', 'google-maps-easy'));
  };

  blocks.registerBlockType('supsystic/google-maps-easy', {
    // The shared "Supsystic" category says the brand, so the title is the plugin name only
    title: __('Easy Google Maps', 'google-maps-easy'),
    description: __('Display a Google Map with the markers and settings created in Easy Google Maps.', 'google-maps-easy'),
    icon: icon,
    category: 'supsystic',
    keywords: [
      __('map', 'google-maps-easy'),
      __('google maps', 'google-maps-easy'),
      __('supsystic', 'google-maps-easy'),
    ],
    attributes: {
      // Same default as the server (empty). A preselected default map was never saved in the block (WordPress leaves
      // default values out), so the page showed nothing; now the block asks for a map and stores the one chosen.
      map_id: {
        type: 'string',
        default: '',
      },
      width: {
        type: 'string',
        default: '',
      },
      height: {
        type: 'number',
      },
      align: {
        type: 'string',
        default: '',
      },
    },
    edit: function (props) {
      var attrs = props.attributes;
      var selectedMapId = attrs.map_id || '';
      var heightValue = typeof attrs.height === 'undefined' ? '' : attrs.height;
      var InspectorControls = blockEditor && blockEditor.InspectorControls ? blockEditor.InspectorControls : null;
      var mapSelect = function (label) {
        return el(components.SelectControl, {
          label: label,
          value: selectedMapId,
          options: mapsOptions,
          onChange: function (value) {
            props.setAttributes({ map_id: value });
          },
        });
      };
      var settings = el(
        components.PanelBody,
        { title: __('Map Settings', 'google-maps-easy'), initialOpen: true },
        mapSelect(__('Select Map', 'google-maps-easy')),
        // Only for users who can manage the plugin
        mapsData.canManage
          ? el(
              'div',
              { style: { marginBottom: '16px' } },
              selectedMapId
                ? el('p', { key: 'edit' }, link('edit', mapsData.editUrl + encodeURIComponent(selectedMapId), __('Edit this map in Easy Google Maps', 'google-maps-easy')))
                : null,
              el('p', { key: 'create' }, createLink())
            )
          : null,
        el(components.TextControl, {
          label: __('Width', 'google-maps-easy'),
          value: attrs.width || '',
          placeholder: '100%',
          onChange: function (value) {
            props.setAttributes({ width: value });
          },
        }),
        el(components.TextControl, {
          label: __('Height', 'google-maps-easy'),
          type: 'number',
          min: 50,
          step: 10,
          value: heightValue,
          onChange: function (value) {
            var parsedValue = parseInt(value, 10);
            props.setAttributes({ height: value === '' || isNaN(parsedValue) ? undefined : parsedValue });
          },
        }),
        el(components.SelectControl, {
          label: __('Alignment', 'google-maps-easy'),
          value: attrs.align || '',
          options: [
            { label: __('Default', 'google-maps-easy'), value: '' },
            { label: __('Left', 'google-maps-easy'), value: 'left' },
            { label: __('Center', 'google-maps-easy'), value: 'center' },
            { label: __('Right', 'google-maps-easy'), value: 'right' },
            { label: __('None', 'google-maps-easy'), value: 'none' },
          ],
          onChange: function (value) {
            props.setAttributes({ align: value });
          },
        })
      );
      // The map itself in the content (drawn by js/builder.preview.js); its settings in the block sidebar
      // (in the content on very old editors)
      var preview = selectedMapId && ServerSideRender
        ? el(ServerSideRender, {
            block: 'supsystic/google-maps-easy',
            attributes: attrs,
          })
        : el(
            components.Placeholder,
            { icon: icon, label: __('Easy Google Maps', 'google-maps-easy') },
            mapSelect(__('Select an Easy Google Maps map to display it here.', 'google-maps-easy')),
            mapsData.canManage ? el('div', { style: { width: '100%', marginTop: '8px' } }, createLink()) : null
          );

      return el(
        'div',
        { className: props.className },
        InspectorControls ? el(InspectorControls, {}, settings) : settings,
        preview
      );
    },
    save: function () {
      return null;
    },
  });
  // The Supsystic icon on the shared category (any Supsystic plugin may set it: the same icon)
  if (blocks.updateCategory && mapsData.icon) {
    blocks.updateCategory('supsystic', { icon: icon });
  }
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.i18n, window.wp.serverSideRender, window.wp.blockEditor || window.wp.editor);
