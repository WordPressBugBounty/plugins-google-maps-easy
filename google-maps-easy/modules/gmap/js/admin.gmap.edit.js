var g_gmpMap = null,
  g_gmpMapMarkersIdsAdded = [], // Markers, added for map
  g_gmpMapShapesIdsAdded = [], // Shapes, added for map
  g_gmpEditMap = false, // Adding or editing map
  g_gmpMapFormChanged = false,
  g_gmpMapFormInitialState = null, // Map form values after the page has loaded, see _gmpIsMapFormChanged()
  g_gmpMarkerTitleColorTimeoutSet = false,
  g_gmpMarkerTitleColorLast = '',
  g_gmpMarkerBgColorTimeoutSet = false,
  g_gmpMapAuthorizationFailWnd = false,
  g_gmpIsNeedTriggerZoomTypeAdmin = false,
  g_gmpPendingTabAfterSave = '';

function gmpShowSaveMapFirstDialog(targetTab) {
  var $dlg = getDialogElementGmp();
  $dlg.html(
    '<p>' +
      toeLangGmp('This map has not been saved yet.') +
      '</p><p>' +
      toeLangGmp('Please save the map first before adding markers, figures or other elements to it.') +
      '</p>'
  );
  $dlg.dialog({
    title: toeLangGmp('Save the map first'),
    modal: true,
    resizable: false,
    width: 420,
    dialogClass: 'gmpSaveMapFirstDialog',
    buttons: [
      {
        text: toeLangGmp('Save map and continue'),
        'class': 'button button-primary',
        click: function () {
          g_gmpPendingTabAfterSave = targetTab;
          $dlg.dialog('close');
          jQuery('#gmpMapSaveBtn').trigger('click');
        },
      },
      {
        text: toeLangGmp('Cancel'),
        click: function () {
          $dlg.dialog('close');
        },
      },
    ],
    close: function () {
      $dlg.dialog('destroy').remove();
    },
  });
}
window.onbeforeunload = function () {
  // If there are at lease one unsaved form - show message for confirnation for page leave
  if (_gmpIsMapFormChanged()) {
    return 'You have unsaved changes in Map form. Are you sure want to leave this page?';
  }
  if (_gmpIsMarkerFormChanged()) {
    return 'You have unsaved changes in Marker form. Are you sure want to leave this page?';
  }
  if (GMP_DATA.isPro && _gmpIsShapeFormChanged()) {
    return 'You have unsaved changes in Figure form. Are you sure want to leave this page?';
  }
  if (GMP_DATA.isPro && _gmpIsHeatmapFormChanged()) {
    return 'You have unsaved changes in Heatmap form. Are you sure want to leave this page?';
  }
};
// Right sidebar height re-calc
jQuery(window).bind('resize', _gmpResizeRightSidebar);
jQuery(window).bind('orientationchange', _gmpResizeRightSidebar);

jQuery(document).ready(function () {
  var propTabs = jQuery('#gmpMapPropertiesTabs'),
    mapMainBtns = jQuery('#gmpMapMainBtns'),
    markerMainBtns = jQuery('#gmpMarkerMainBtns'),
    shapeMainBtns = jQuery('#gmpShapeMainBtns'),
    heatmapMainBtns = jQuery('#gmpHeatmapMainBtns'),
    routerMainBtn = jQuery('#gmpRouterMainBtns'),
    markerList = jQuery('#gmpMarkerList'),
    shapeList = jQuery('#gmpShapeList'),
    mapListsTabs = jQuery('#gmpMapListsTabs'),
    rightStickyBar = jQuery('#gmpMapRightStickyBar'),
    gmpUnsavedMapTabs = ['#gmpMarkerTab', '#gmpShapeTab', '#gmpHeatmapTab', '#gmpRouterTab'];

  // Block switching to Markers/Figures/Heatmap/Route Path tabs until a new map is saved
  propTabs
    .find('.nav-tab-wrapper:first')
    .find('a.nav-tab:not(.notTab)')
    .on('click', function (e) {
      var targetTab = jQuery(this).attr('href');
      if (!g_gmpEditMap && jQuery.inArray(targetTab, gmpUnsavedMapTabs) !== -1) {
        e.stopImmediatePropagation();
        e.preventDefault();
        gmpShowSaveMapFirstDialog(targetTab);
        return false;
      }
    });

  propTabs.wpTabs({
    change: function (selector) {
      // Only the Map tab switches between both lists (PRO), the Markers / Figures tabs show their own
      mapListsTabs.hide();
      switch (selector) {
        case '#gmpMarkerTab':
          if (!GMP_DATA.isPro) {
            rightStickyBar.show();
          }
          mapMainBtns.hide();
          markerMainBtns.show();
          shapeMainBtns.hide();
          heatmapMainBtns.hide();
          markerList.show();
          shapeList.hide();
          routerMainBtn.hide();
          if (typeof tinyMCE !== 'undefined' && tinyMCE.editors && tinyMCE.editors.markerDescription && tinyMCE.editors.markerDescription.theme) {
            tinyMCE.editors.markerDescription.theme.resizeTo('100%', '200');
          }
          break;
        case '#gmpShapeTab':
          if (GMP_DATA.isPro) {
            mapMainBtns.hide();
            markerMainBtns.hide();
            shapeMainBtns.show();
            heatmapMainBtns.hide();
            markerList.hide();
            shapeList.show();
            routerMainBtn.hide();
            if (typeof tinyMCE !== 'undefined' && tinyMCE.editors && tinyMCE.editors.shapeDescription && tinyMCE.editors.shapeDescription.theme) {
              tinyMCE.editors.shapeDescription.theme.resizeTo('100%', '200');
            }
          } else {
            rightStickyBar.hide();
          }
          break;
        case '#gmpHeatmapTab':
          if (!GMP_DATA.isPro) {
            rightStickyBar.hide();
          }
          mapMainBtns.hide();
          markerMainBtns.hide();
          shapeMainBtns.hide();
          heatmapMainBtns.show();
          markerList.hide();
          shapeList.hide();
          routerMainBtn.hide();
          break;
        case '#gmpRouterTab':
          if (!GMP_DATA.isPro) {
            rightStickyBar.hide();
          }
          mapMainBtns.hide();
          markerMainBtns.hide();
          shapeMainBtns.hide();
          heatmapMainBtns.hide();
          markerList.hide();
          shapeList.hide();
          routerMainBtn.show();
          //gmpShowRouterMap();
          break;
        case '#gmpMapTab':
        default:
          if (!GMP_DATA.isPro) {
            rightStickyBar.show();
          }
          mapMainBtns.show();
          markerMainBtns.hide();
          shapeMainBtns.hide();
          heatmapMainBtns.hide();
          mapListsTabs.show();
          gmpShowMapList(mapListsTabs.find('.gmpMapListsTabActive').hasClass('gmpMapListsTabShapes') ? 'shapes' : 'markers');
          routerMainBtn.hide();
          break;
      }
    },
  });
  propTabs.show();
  mapListsTabs.on('click', '.gmpMapListsTab', function () {
    mapListsTabs.find('.gmpMapListsTab').removeClass('gmpMapListsTabActive');
    jQuery(this).addClass('gmpMapListsTabActive');
    // A class, not a data attribute: the admin page output keeps only allowed attributes
    gmpShowMapList(jQuery(this).hasClass('gmpMapListsTabShapes') ? 'shapes' : 'markers');
    return false;
  });
  jQuery('#gmpMarkersListGrid, #gmpShapesListGrid').on('jqGridLoadComplete', gmpUpdateMapListsCounts);
  // Search by figures name: the list rows are filtered, the figures on the map stay
  jQuery('#gmpShapesListGrid').on('jqGridLoadComplete', function () {
    jQuery('#gmpShapesSearchInput').show();
    gmpFilterShapesList();
  });
  jQuery('#gmpShapesSearchInput').on('keyup search', gmpFilterShapesList);

  // Custom Map Controls checkbox - toggles the #custom_controls_options submenu.
  // Bound here (not inline onclick) because wp_kses strips onclick= from admin output.
  jQuery('#map_optsenable_custom_map_controls_check').on('click', gmpAddCustomControlsOptions);

  // Preview map definition
  gmpMainMap = typeof gmpMainMap === 'undefined' ? null : gmpMainMap;
  var previewMapParams = {},
    additionalData = {};

  if (gmpMainMap) {
    previewMapParams = gmpMainMap.params;
    additionalData.markerGroups = typeof gmpMainMap.marker_groups != 'undefined' ? gmpMainMap.marker_groups : [];
    g_gmpEditMap = true;
  }
  previewMapParams.view_id = jQuery('#gmpViewId').val();
  if (previewMapParams.enable_custom_map_controls == 1) {
    gmpAddCustomControlsOptions();
  }
  if (gmpIsGoogleLibReady()) {
    gmpCreatePreviewMap(previewMapParams, additionalData);
  } else {
    // Google Maps is not on the page yet (blocked, delayed or loaded later by another script): the editor and its
    // Save button work without the preview, the preview comes with the library
    gmpWaitForGoogleLib(function () {
      gmpCreatePreviewMap(previewMapParams, additionalData);
      gmpBindPreviewMapEvents();
      // The lists draw their markers and figures on the map when they load
      jQuery('#gmpMarkersListGrid, #gmpShapesListGrid').each(function () {
        if (this.grid) {
          jQuery(this).trigger('reloadGrid');
        }
      });
    });
  }
  /*if(gmpMainMap && gmpMainMap.markers) {
		gmpRefreshMapMarkers(g_gmpMap, gmpMainMap.markers);
	}*/
  // Map saving form
  jQuery('#gmpMapForm').submit(function () {
    var currentId = gmpGetCurrentId(),
      firstTime = currentId ? false : true;

    //jQuery(this).find('input[name="map_opts[map_center][coord_x]"]').val(g_gmpMap.getCenter().lat());
    //jQuery(this).find('input[name="map_opts[map_center][coord_y]"]').val(g_gmpMap.getCenter().lng());
    //jQuery(this).find('[name="map_opts[zoom]"]').val(g_gmpMap.getZoom());
    var $currMapForm = jQuery(this);
    $currMapForm.sendFormGmp({
      btn: '#gmpMapSaveBtn',
      appendData: { add_marker_ids: g_gmpMapMarkersIdsAdded, add_shape_ids: g_gmpMapShapesIdsAdded },
      onSuccess: function (res) {
        if (!res.error) {
          if (res.data.map_id) {
            jQuery('#gmpMapForm input[name="map_opts[id]"]').val(res.data.map_id);

            // Update Markers table link
            if (typeof gmpMarkersTblDataUrl != 'string') {
              gmpMarkersTblDataUrl = gmpMarkersTblDataUrl[0];
            }
            var mrParams = URLToArray(gmpMarkersTblDataUrl),
              newMarkersTblUrl = gmpMarkersTblDataUrl.substring(0, gmpMarkersTblDataUrl.indexOf('?') + 1);

            mrParams['map_id'] = res.data.map_id;
            mrParams = ArrayToURL(mrParams);
            newMarkersTblUrl += mrParams;
            jQuery('#gmpMarkersListGrid').jqGrid('setGridParam', { url: newMarkersTblUrl, width: null, shrinkToFit: false });

            // Update Shapes table link
            if (GMP_DATA.isPro) {
              if (typeof gmpShapesTblDataUrl != 'string') {
                gmpShapesTblDataUrl = gmpShapesTblDataUrl[0];
              }

              var shParams = URLToArray(gmpShapesTblDataUrl),
                newShapesTblUrl = gmpShapesTblDataUrl.substring(0, gmpShapesTblDataUrl.indexOf('?') + 1);

              shParams['map_id'] = res.data.map_id;
              shParams = ArrayToURL(shParams);
              newShapesTblUrl += shParams;
              jQuery('#gmpShapesListGrid').jqGrid('setGridParam', { url: newShapesTblUrl, width: null, shrinkToFit: false });
            }
          }
          if (firstTime) {
            gmpCheckShortcode();
            if (res.data.edit_url) {
              var redirectUrl = res.data.edit_url;
              if (g_gmpPendingTabAfterSave) {
                redirectUrl += g_gmpPendingTabAfterSave;
              }
              _gmpUnchangeMapForm();
              toeRedirect(redirectUrl);
              return;
            }
            g_gmpMapMarkersIdsAdded = [];
            g_gmpMapShapesIdsAdded = [];
            gmpMainMap = res.data.map;
          }
          if (_gmpIsMarkerFormChanged() && jQuery('#gmpMarkerForm input[name="marker_opts[title]"]').val() != '') {
            jQuery('#gmpMarkerForm').submit();
          }
          // Maybe here should be the saving of shape and heatmap forms
          _gmpUnchangeMapForm();
          $currMapForm.trigger('gmpSaved');
        }
      },
    });
    return false;
  });
  jQuery('#gmpCopyTextCodeExamples').change(function () {
    gmpCheckShortcode();
  });
  jQuery('#gmpMapSaveBtn').click(function () {
    jQuery('#gmpMapForm').submit();
    return false;
  });
  jQuery('#gmpMapDeleteBtn').click(function () {
    var mapId = parseInt(jQuery('#gmpMapForm input[name="map_opts[id]"]').val());
    if (mapId) {
      if (confirm(toeLangGmp('Are you sure want to delete current map?'))) {
        jQuery.sendFormGmp({
          btn: this,
          data: { mod: 'gmap', action: 'remove', _wpnonce: GMP_NONCE['gmp_nonce'], id: mapId },
          onSuccess: function (res) {
            if (!res.error) {
              toeRedirect(gmpMapsListUrl);
            }
          },
        });
      }
    }
    return false;
  });
  // Check - should we show shortcode block or not
  gmpCheckShortcode();
  // Extended options block
  jQuery('#gmpExtendOptsBtn').click(function () {
    jQuery('#gmpExtendOptsBtnShell').slideUp(g_gmpAnimationSpeed);
    jQuery('#gmpExtendOptsShell').slideDown(g_gmpAnimationSpeed);
    return false;
  });
  // Map type control style
  jQuery('#gmpMapForm select[name="map_opts[type_control]"]').change(function () {
    if (!g_gmpMap) {
      return;
    }
    var newType = jQuery(this).val();
    if (typeof google.maps.MapTypeControlStyle[newType] !== 'undefined') {
      var mapTypeControlOptions = g_gmpMap.get('mapTypeControlOptions') || {};
      mapTypeControlOptions.style = google.maps.MapTypeControlStyle[newType];
      g_gmpMap.set('mapTypeControlOptions', mapTypeControlOptions).set('mapTypeControl', true);
    } else {
      g_gmpMap.set('mapTypeControl', false);
    }
  });
  // Map zoom control style
  jQuery('#gmpMapForm select[name="map_opts[zoom_control]"]').change(function (e) {
    if (jQuery('#gmpMapForm input[name="map_opts[enable_custom_map_controls]"]').val() == 1) {
      e.stopPropagation();
      var $zoomDisableMsg = jQuery('#gmpDefaultZoomDisable').dialog({
        modal: true,
        autoOpen: false,
        width: 540,
        height: 150,
      });
      $zoomDisableMsg.dialog('open');
      return false;
    }
    if (!g_gmpMap) {
      return;
    }
    var newType = jQuery(this).val();
    if (typeof google.maps.ZoomControlStyle[newType] !== 'undefined') {
      var zoomControlOptions = g_gmpMap.get('zoomControlOptions') || {};
      zoomControlOptions.style = google.maps.ZoomControlStyle[newType];
      g_gmpMap.set('zoomControlOptions', zoomControlOptions).set('zoomControl', true);
    } else {
      g_gmpMap.set('zoomControl', false);
    }
  });
  // Map street view control
  jQuery('#gmpMapForm input[name="map_opts[street_view_control]"]').change(function () {
    if (!g_gmpMap) {
      return;
    }
    // Remember - that this is not actually checkbox, we detect hidden field value here, @see htmlGmp::checkboxHiddenVal()
    if (parseInt(jQuery(this).val())) {
      g_gmpMap.set('streetViewControl', true);
    } else {
      g_gmpMap.set('streetViewControl', false);
    }
  });
  // Map pan view control
  jQuery('#gmpMapForm input[name="map_opts[pan_control]"]').change(function () {
    if (!g_gmpMap) {
      return;
    }
    // Remember - that this is not actually checkbox, we detect hidden field value here, @see htmlGmp::checkboxHiddenVal()
    if (parseInt(jQuery(this).val())) {
      g_gmpMap.set('panControl', true);
    } else {
      g_gmpMap.set('panControl', false);
    }
  });
  // Map overview control style
  jQuery('#gmpMapForm select[name="map_opts[overview_control]"]').change(function () {
    if (!g_gmpMap) {
      return;
    }
    var newType = jQuery(this).val();
    if (newType !== 'none') {
      g_gmpMap
        .set('overviewMapControlOptions', {
          opened: newType === 'opened' ? true : false,
        })
        .set('overviewMapControl', true);
    } else {
      g_gmpMap.set('overviewMapControl', false);
    }
  });
  // Is map draggable
  jQuery('#gmpMapForm input[name="map_opts[draggable]"]').change(function () {
    if (!g_gmpMap) {
      return;
    }
    // Remember - that this is not actually checkbox, we detect hidden field value here, @see htmlGmp::checkboxHiddenVal()
    if (parseInt(jQuery(this).val())) {
      g_gmpMap.set('draggable', true);
    } else {
      g_gmpMap.set('draggable', false);
    }
  });
  // Enable Double Click to zoom
  jQuery('#gmpMapForm input[name="map_opts[dbl_click_zoom]"]').change(function () {
    if (!g_gmpMap) {
      return;
    }
    // Remember - that this is not actually checkbox, we detect hidden field value here, @see htmlGmp::checkboxHiddenVal()
    if (parseInt(jQuery(this).val())) {
      g_gmpMap.set('disableDoubleClickZoom', false);
    } else {
      g_gmpMap.set('disableDoubleClickZoom', true);
    }
  });
  // Mouse zoom enabling
  jQuery('#gmpMapForm input[name="map_opts[mouse_wheel_zoom]"]').change(function () {
    if (!g_gmpMap) {
      return;
    }
    // Remember - that this is not actually checkbox, we detect hidden field value here, @see htmlGmp::checkboxHiddenVal()
    if (parseInt(jQuery(this).val())) {
      g_gmpMap.set('scrollwheel', true);
    } else {
      g_gmpMap.set('scrollwheel', false);
    }
  });
  // Map center
  jQuery('#gmpMapForm [name="map_opts[map_center][address]"]').mapSearchAutocompleateGmp({
    msgEl: '',
    onSelect: function (item, event, ui) {
      if (item) {
        jQuery('#gmpMapForm input[name="map_opts[map_center][coord_x]"]').val(item.lat);
        jQuery('#gmpMapForm input[name="map_opts[map_center][coord_y]"]').val(item.lng);
        if (g_gmpMap) {
          g_gmpMap.setCenter(item.lat, item.lng);
        }
      }
    },
  });
  jQuery('#gmpMapForm [name="map_opts[map_center][coord_x]"], #gmpMapForm [name="map_opts[map_center][coord_y]"]').on('change', function () {
    var lat = jQuery.trim(jQuery('#gmpMapForm [name="map_opts[map_center][coord_x]"]').val()),
      lng = jQuery.trim(jQuery('#gmpMapForm [name="map_opts[map_center][coord_y]"]').val());
    if (g_gmpMap) {
      g_gmpMap.setCenter(lat, lng);
    }
  });
  // Map zoom
  jQuery('#gmpMapForm [name="map_opts[zoom_type]"]')
    .change(function () {
      var value = jQuery(this).val(),
        zoomLevelOpt = jQuery('#gmpMapForm #zoom_type_options .zoom_level');

      switch (value) {
        case 'zoom_level':
          zoomLevelOpt.show(300);
          break;
        case 'fit_bounds':
          zoomLevelOpt.hide(300);
          break;
        default:
          break;
      }
      if (g_gmpMap) {
        g_gmpMap.setParam('zoom_type', value);
        if (g_gmpIsNeedTriggerZoomTypeAdmin) {
          g_gmpMap.applyZoomTypeAdmin();
        }
      }
    })
    .trigger('change');
  g_gmpIsNeedTriggerZoomTypeAdmin = true; // To prevent trigger applyZoomTypeAdmin by .trigger('change')
  jQuery('#gmpMapForm [name="map_opts[zoom]"]').change(function () {
    if (g_gmpMap) {
      g_gmpMap.setZoom(jQuery(this).val());
    }
  });
  if (g_gmpMap) {
    gmpBindPreviewMapEvents();
  }
  // Map type
  jQuery('#gmpMapForm select[name="map_opts[map_type]"]').change(function () {
    if (!g_gmpMap) {
      return;
    }
    var newType = jQuery(this).val();
    if (typeof google.maps.MapTypeId[newType] !== 'undefined') {
      g_gmpMap.set('mapTypeId', google.maps.MapTypeId[newType]);
    }
  });
  // Map stylization
  jQuery('#gmpMapForm select[name="map_opts[map_stylization]"]').change(function () {
    var newType = jQuery(this).val();

    if (g_gmpMap) {
      // Common styles go first
      if (newType !== 'none' && typeof gmpAllStylizationsList[newType] !== 'undefined') {
        g_gmpMap.set('styles', gmpAllStylizationsList[newType]);
      } else {
        g_gmpMap.set('styles', false);
      }
      // Then we apply other styles options
      if (GMP_DATA.isPro) {
        gmpStylesToggle(g_gmpMap, 'hide_poi');
        gmpStylesToggle(g_gmpMap, 'hide_countries');
      }
    }
    gmpUpdateStylizationCloudBox();
  });
  // With a Map ID Google ignores local styles: offer the selected theme as JSON for Google Cloud instead.
  jQuery('#map_opts_mapId').on('input change', gmpUpdateStylizationCloudBox);
  jQuery('#gmpStylizationCopyJson').on('click', function (e) {
    e.preventDefault();
    var json = gmpGetSelectedStylizationJson();
    if (!json) return;
    var done = function () {
      gmpShowStylizationCloudMsg(gmpMapEditTexts.copied);
    };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(json).then(done, function () {
        gmpCopyTextFallback(json) && done();
      });
    } else if (gmpCopyTextFallback(json)) {
      done();
    }
  });
  jQuery('#gmpStylizationDownloadJson').on('click', function (e) {
    e.preventDefault();
    var json = gmpGetSelectedStylizationJson();
    if (!json) return;
    var name = jQuery('#map_opts_map_stylization').val(),
      link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob([json], { type: 'application/json' }));
    link.download = 'map-style-' + name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '.json';
    document.body.appendChild(link);
    link.click();
    setTimeout(function () {
      URL.revokeObjectURL(link.href);
      link.remove();
    }, 0);
  });
  gmpUpdateStylizationCloudBox();
  // Map Clasterization
  jQuery('#gmpMapForm select[name="map_opts[marker_clasterer]"]').change(function () {
    var newType = jQuery(this).val();
    if (newType !== 'none' && newType) {
      if (g_gmpMap) {
        g_gmpMap.enableClasterization(newType);
      }
      gmpSwitchClustererSubOpts(newType);
    } else {
      if (g_gmpMap) {
        g_gmpMap.disableClasterization();
      }
      gmpSwitchClustererSubOpts('none');
    }
  });
  gmpSwitchClustererSubOpts(jQuery('#gmpMapForm select[name="map_opts[marker_clasterer]"]').val());
  jQuery('#gmpUploadClastererIconBtn').click(function (e) {
    var custom_uploader;
    e.preventDefault();
    //If the uploader object has already been created, reopen the dialog
    if (custom_uploader) {
      custom_uploader.open();
      return;
    }
    //Extend the wp.media object
    custom_uploader = wp.media.frames.file_frame = wp.media({
      title: 'Choose Image',
      button: {
        text: 'Choose Image',
      },
      multiple: false,
    });
    //When a file is selected, grab the URL and set it as the text field's value
    custom_uploader.on('select', function () {
      var attachment = custom_uploader.state().get('selection').first().toJSON(),
        iconPrevImg = jQuery('#gmpMarkerClastererIconPrevImg'),
        width = 53,
        height = 'auto';

      iconPrevImg.attr('src', attachment.url);
      width = document.getElementById('gmpMarkerClastererIconPrevImg').naturalWidth;
      height = document.getElementById('gmpMarkerClastererIconPrevImg').naturalHeight;
      gmpUpdateClusterIcon(attachment.url, width, height);
    });
    //Open the uploader dialog
    custom_uploader.open();
  });
  jQuery('#gmpDefaultClastererIconBtn').click(function (e) {
    e.preventDefault();
    var defIconUrl = GMP_DATA.modPath + 'gmap/img/m1.png';
    jQuery('#gmpMarkerClastererIconPrevImg').attr('src', defIconUrl);
    gmpUpdateClusterIcon(defIconUrl, 53, 52);
  });
  jQuery('#gmpDefaultClastererGridSizeBtn').click(function (e) {
    e.preventDefault();
    jQuery('#gmpMarkerClastererSubOpts').find('#gmpMarkerClastererGridSize').val('60');
  });

  // Map hide marker tooltip
  gmpSwitchTooltipWindow(jQuery('#gmpMapForm input[name="map_opts[hide_marker_tooltip]"]').val());
  jQuery('#gmpMapForm input[name="map_opts[hide_marker_tooltip]"]').change(function () {
    gmpSwitchTooltipWindow(jQuery(this).val());
  });

  // Map KML layers
  jQuery('#gmpAddNewShapeBtn').click(function (e) {
    if (GMP_DATA.isPro == '') {
      e.stopPropagation();
      var $proOptWnd = gmpGetMainPromoPopup();
      $proOptWnd.dialog('open');
      return false;
    }
  });
  jQuery('#gmpKmlAddFileRowBtn').click(function (e) {
    if (GMP_DATA.isPro == '') {
      e.stopPropagation();
      var $proOptWnd = gmpGetMainPromoPopup();
      $proOptWnd.dialog('open');
      return false;
    }
  });
  jQuery('#gmpCurUserPosIconBtn').click(function (e) {
    if (GMP_DATA.isPro == '') {
      e.stopPropagation();
      var $proOptWnd = gmpGetMainPromoPopup();
      $proOptWnd.dialog('open');
      return false;
    }
  });
  jQuery('#gmpUploadCurUserPosIconBtn').click(function (e) {
    if (GMP_DATA.isPro == '') {
      e.stopPropagation();
      var $proOptWnd = gmpGetMainPromoPopup();
      $proOptWnd.dialog('open');
      return false;
    }
  });
  jQuery('[name="map_opts[custom_controls_improve_search]"]')
    .on('change', function () {
      if (jQuery(this).is(':checked')) {
        jQuery('.gmpImprSearchSubOpt').show();
      } else {
        jQuery('.gmpImprSearchSubOpt').hide();
      }
    })
    .trigger('change');
  // Map Marker Info Window width and height units
  jQuery('#gmpMapForm select[name="map_opts[marker_infownd_type]"]').change(function () {
    gmpToggleSubOptionsByDataParam(jQuery(this).val());
  });
  gmpToggleSubOptionsByDataParam(g_gmpMap ? g_gmpMap.getParam('marker_infownd_type') : previewMapParams.marker_infownd_type);
  jQuery('#gmpMapForm input[name="map_opts[marker_infownd_width_units]"]').change(function () {
    var infoWndWidthInput = jQuery('#gmpMapForm input[name="map_opts[marker_infownd_width]"]'),
      infoWndWidthLabel = jQuery('#gmpMapForm').find('[for="map_opts_marker_infownd_width_units"]');

    if (jQuery(this).val() == 'px' && jQuery(this).val()) {
      infoWndWidthLabel.css('top', '7px');
      infoWndWidthInput.show();
    } else {
      infoWndWidthLabel.css('top', '0px');
      infoWndWidthInput.hide();
    }
  });
  jQuery('#gmpMapForm input[name="map_opts[marker_infownd_height_units]"]').change(function () {
    var infoWndHeightInput = jQuery('#gmpMapForm input[name="map_opts[marker_infownd_height]"]'),
      infoWndHeightLabel = jQuery('#gmpMapForm').find('[for="map_opts_marker_infownd_height_units"]');

    if (jQuery(this).val() == 'px' && jQuery(this).val()) {
      infoWndHeightLabel.css('top', '7px');
      infoWndHeightInput.show();
    } else {
      infoWndHeightLabel.css('top', '0px');
      infoWndHeightInput.hide();
    }
  });
  jQuery('#gmpMapForm select[name="map_opts[zoom_min]"]').change(function () {
    if (!g_gmpMap) {
      return;
    }
    var minZoom = jQuery(this).val(),
      maxZoom = jQuery('#gmpMapForm select[name="map_opts[zoom_max]"]').val();
    g_gmpMap.setParam('zoom_min', minZoom);
    g_gmpMap.setParam('zoom_max', maxZoom);
    g_gmpMap._setMinZoomLevel();
    g_gmpMap._setMaxZoomLevel();
    g_gmpMap._fixZoomLevel();
  });
  jQuery('#gmpMapForm select[name="map_opts[zoom_max]"]').change(function () {
    if (!g_gmpMap) {
      return;
    }
    var minZoom = jQuery('#gmpMapForm select[name="map_opts[zoom_min]"]').val(),
      maxZoom = jQuery(this).val();
    g_gmpMap.setParam('zoom_min', minZoom);
    g_gmpMap.setParam('zoom_max', maxZoom);
    g_gmpMap._setMinZoomLevel();
    g_gmpMap._setMaxZoomLevel();
    g_gmpMap._fixZoomLevel();
  });
  jQuery('#gmpMapForm input[name="map_opts[adapt_map_to_screen_height]"]')
    .change(function () {
      if (parseInt(jQuery(this).val())) {
        jQuery('.gmpMainHeightOpts').hide(300);
        jQuery('.gmpAdditionalAdaptHeightOpts').show(300);
      } else {
        jQuery('.gmpMainHeightOpts').show(300);
        jQuery('.gmpAdditionalAdaptHeightOpts').hide(300);
      }
    })
    .trigger('change');
  // Map Markers List selection
  gmpInitMapMarkersListWnd();
  // Ask before leave page without saving
  jQuery('#gmpMapForm')
    .find('input,select,textarea')
    .change(function () {
      _gmpChangeMapForm();
    });
  // Remember the initial values once all add-ons (their ready handlers run after this one) set up the form
  if (document.readyState === 'complete') {
    setTimeout(_gmpUnchangeMapForm, 0);
  } else {
    jQuery(window).on('load', function () {
      setTimeout(_gmpUnchangeMapForm, 0);
    });
  }
  //Show 'Close description by mouse hover' checkbox only if 'Show description by mouse hover' if checked
  jQuery('#gmpMarkerTab input[name="marker_opts[params][description_mouse_hover]"]').change(function () {
    if (jQuery(this).prop('checked') === true) gmpShowCloseDescriptionCheckbox();
    else gmpHideCloseDescriptionCheckbox();
  });
  jQuery('.supsystic-panel .tooltipstered').removeAttr('title');
});
function gmpShowCloseDescriptionCheckbox() {
  jQuery('#marker_opts_description_mouse_leave').show();
}
function gmpHideCloseDescriptionCheckbox() {
  //uncheck if checked.
  jQuery('#gmpMarkerTab input[name="marker_opts[params][description_mouse_leave]"]').prop('checked', false).iCheck('update');
  //hide the element
  jQuery('#marker_opts_description_mouse_leave').hide();
}
function gmpCheckShortcode() {
  var currentId = gmpGetCurrentId();
  if (currentId) {
    var codeType = jQuery('#gmpCopyTextCodeExamples').val();
    jQuery('.gmpMapShortCodeShell').val(codeType == 'shortcode' ? '[' + gmpMapShortcode + ' id="' + currentId + '"]' : "<?php echo do_shortcode('[" + gmpMapShortcode + ' id="' + currentId + '"]\')?>');
    if (GMP_DATA.isPro) {
      jQuery('.gmpMapMarkerFormCodeShell').val('[' + gmpMapShortcode + '_marker_form map_id="' + currentId + '"]');
      jQuery('.gmpPlacesToolbarCodeShell').val('[' + gmpMapShortcode + '_places_toolbar map_id="' + currentId + '"]');
    }
    gmpResetCopyTextCodeFields('#shortcodeCode');
  }
}
function gmpGetCurrentId() {
  return parseInt(jQuery('#gmpMapForm input[name="map_opts[id]"]').val());
}
// Google Maps library with the classes the preview needs
function gmpIsGoogleLibReady() {
  return typeof google !== 'undefined' && !!google.maps && typeof google.maps.Map === 'function' && typeof google.maps.LatLng === 'function';
}
function gmpCreatePreviewMap(previewMapParams, additionalData) {
  jQuery('#gmpMapPreviewNotice').remove();
  g_gmpMap = new gmpGoogleMap('#gmpMapPreview', previewMapParams, additionalData);
  if (!g_gmpEditMap) {
    jQuery('#gmpMapForm input[name="map_opts[map_center][coord_x]"]').val(g_gmpMap.getCenter().lat());
    jQuery('#gmpMapForm input[name="map_opts[map_center][coord_y]"]').val(g_gmpMap.getCenter().lng());
  }
}
// Moving and zooming the preview fills the center and zoom fields
function gmpBindPreviewMapEvents() {
  google.maps.event.addListener(g_gmpMap.getRawMapInstance(), 'dragend', function () {
    var center = g_gmpMap.getCenter();
    jQuery('#gmpMapForm input[name="map_opts[map_center][coord_x]"]').val(center.lat());
    jQuery('#gmpMapForm input[name="map_opts[map_center][coord_y]"]').val(center.lng());
  });
  google.maps.event.addListener(g_gmpMap.getRawMapInstance(), 'zoom_changed', function () {
    jQuery('#gmpMapForm [name="map_opts[zoom]"]').val(g_gmpMap.getZoom());
  });
}
// Waits for a library that comes late (a deferred script, a script that waits for the user); a blocked one never comes:
// after a few seconds the preview area says so
function gmpWaitForGoogleLib(onReady) {
  var started = new Date().getTime(),
    importAsked = false,
    check = function () {
      var waited = new Date().getTime() - started;

      if (gmpIsGoogleLibReady()) {
        onReady();
        return;
      }
      // Loaded with "loading=async" by another script: the classes come with their libraries
      if (!importAsked && typeof google !== 'undefined' && google.maps && typeof google.maps.importLibrary === 'function') {
        importAsked = true;
        jQuery.each(['maps', 'marker'], function (i, name) {
          try {
            var promise = google.maps.importLibrary(name);
            if (promise && typeof promise.catch === 'function') {
              promise.catch(function () {});
            }
          } catch (e) {}
        });
      }
      // A cookie consent plugin can keep the library's tag from running (type="text/plain" until a visitor agrees):
      // the admin has no consent banner, so the editor loads the library itself (once, see gmpLoadGoogleLib())
      if (typeof google === 'undefined' && typeof gmpLoadGoogleLib === 'function' && !gmpHasRunnableGoogleLibTag()) {
        gmpLoadGoogleLib();
      }
      if (waited > 5000) {
        gmpShowGoogleLibNotice();
      }
      if (waited < 600000) {
        setTimeout(check, 300);
      }
    };
  check();
}
function gmpHasRunnableGoogleLibTag() {
  var found = false;
  jQuery('script[src*="/maps/api/js"]').each(function () {
    var type = String(this.getAttribute('type') || '').toLowerCase();
    if (!type || type === 'text/javascript' || type === 'application/javascript' || type === 'module') {
      found = true;
    }
  });
  return found;
}
function gmpShowGoogleLibNotice() {
  if (jQuery('#gmpMapPreviewNotice').length) {
    return;
  }
  jQuery('<div id="gmpMapPreviewNotice" class="gmpMapPreviewNotice" />').text(gmpMapEditTexts.libNotLoaded).appendTo('#gmpMapPreview');
}
function gmpUpdateClusterIcon(url, width, height) {
  jQuery('input[name="map_opts[marker_clasterer_icon]"]').val(url);
  jQuery('input[name="map_opts[marker_clasterer_icon_width]"]').val(width);
  jQuery('input[name="map_opts[marker_clasterer_icon_height]"]').val(height);
  if (g_gmpMap) {
    g_gmpMap.setParam('marker_clasterer_icon', url).setParam('marker_clasterer_icon_width', width).setParam('marker_clasterer_icon_height', height).enableClasterization(g_gmpMap.getParam('marker_clasterer'));
  }
}
function gmpInitMapMarkersListWnd() {
  var wndWidth = jQuery(window).width(),
    wndHeight = jQuery(window).height(),
    normWidth = 740,
    normHeight = 540,
    popupWidth = wndWidth > normWidth ? normWidth : wndWidth - 20,
    popupHeight = wndHeight < normHeight ? normHeight : wndHeight - 70;

  jQuery('#gmpMarkersListWnd')
    .find('.gmpMmlElement')
    .css('max-width', popupWidth - 20);

  var $markersListWnd = jQuery('#gmpMarkersListWnd').dialog({
    modal: true,
    autoOpen: false,
    width: popupWidth,
    height: popupHeight,
    open: function () {
      jQuery('.ui-widget-overlay').bind('click', function () {
        $markersListWnd.dialog('close');
      });
    },
  });
  jQuery('#gmpMapMarkersListBtn').click(function () {
    $markersListWnd.dialog('open');
    return false;
  });
  if (!GMP_DATA.isPro) {
    jQuery('.gmpMmlElement').click(function () {
      var url = jQuery(this).find('.gmpMmlApplyBtn').attr('href');
      window.open(url);
      return false;
    });
  }
}
// Map form check change actions
function _gmpGetMapFormState() {
  return jQuery('#gmpMapForm').serialize();
}
function _gmpIsMapFormChanged() {
  // Add-ons trigger 'change' on map fields while initializing their UI, so the flag alone made the browser
  // ask "Leave site?" on every map: compare the values with the state after the page has loaded
  if (g_gmpMapFormChanged && g_gmpMapFormInitialState !== null) {
    return _gmpGetMapFormState() !== g_gmpMapFormInitialState;
  }
  return g_gmpMapFormChanged;
}
function _gmpChangeMapForm() {
  g_gmpMapFormChanged = true;
}
function _gmpUnchangeMapForm() {
  g_gmpMapFormChanged = false;
  g_gmpMapFormInitialState = _gmpGetMapFormState();
}
function _gmpResizeRightSidebar(container) {
  jQuery(window).trigger('scroll');

  var listContainers = container && container instanceof jQuery ? container : jQuery('#gmpMarkersListGrid, #gmpShapesListGrid'),
    rightBar = jQuery('#gmpMapRightStickyBar'),
    mapListsTabs = jQuery('#gmpMapListsTabs'),
    wnd = jQuery(window),
    wndWd = wnd.width(),
    wndHt = wnd.height(),
    rightBarWd,
    newHeight;

  // As wide as its own column (the first column has the gutter between the two on its right)
  rightBar.width(rightBar.parent().width());
  rightBarWd = rightBar.outerWidth();
  newHeight = 400;

  if (wndWd > 991) {
    newHeight = wndHt - jQuery('#wpadminbar').outerHeight() - jQuery('#gmpMapPreview').outerHeight() - jQuery('.gmpControlBtns:first').outerHeight() - jQuery('.ui-jqgrid-htable:first').outerHeight();
    if (mapListsTabs.is(':visible')) {
      newHeight -= mapListsTabs.outerHeight(true);
    }
  }
  listContainers.each(function () {
    var self = jQuery(this),
      searchInput = jQuery(self.attr('id') == 'gmpShapesListGrid' ? '#gmpShapesSearchInput' : '#gmpMarkersSearchInput'),
      height = newHeight - (searchInput.length ? searchInput.outerHeight() : 0);

    // The figures list exists in PRO only
    if (!this.grid) {
      return;
    }
    height = height > 250 ? height : 250;

    // The frame of the list (its 1px border) stays inside the column too
    var box = jQuery('#gbox_' + this.id),
      frame = box.length ? box.outerWidth() - box.innerWidth() : 0;
    self.jqGrid('setGridWidth', rightBarWd - frame);
    self.jqGrid('setGridHeight', height);
    // The sum above misses margins, the list tabs and the pager: the whole column must fit the screen under the admin
    // bar, or it runs below the screen while it sticks
    if (wndWd > 991 && self.is(':visible')) {
      var over = rightBar.outerHeight() - (wndHt - jQuery('#wpadminbar').outerHeight() - 16);
      if (over > 0) {
        self.jqGrid('setGridHeight', Math.max(150, height - over));
      }
    }
  });
}
// Map tab: shows the markers or the figures list under the map
function gmpShowMapList(list) {
  var isShapes = list === 'shapes' && jQuery('#gmpMapListsTabs').length;

  jQuery('#gmpMarkerList').toggle(!isShapes);
  jQuery('#gmpShapeList').toggle(!!isShapes);
  _gmpResizeRightSidebar(jQuery(isShapes ? '#gmpShapesListGrid' : '#gmpMarkersListGrid'));
}
function gmpUpdateMapListsCounts() {
  jQuery('#gmpMapListsTabs .gmpMapListsTab').each(function () {
    var grid = jQuery(jQuery(this).hasClass('gmpMapListsTabShapes') ? '#gmpShapesListGrid' : '#gmpMarkersListGrid'),
      count = grid.length && grid[0].grid ? grid.jqGrid('getGridParam', 'records') : null;

    jQuery(this)
      .find('.gmpMapListsTabCount')
      .text(count === null ? '' : '(' + count + ')');
  });
}
function gmpFilterShapesList() {
  var value = jQuery.trim(jQuery('#gmpShapesSearchInput').val() || '').toLowerCase();

  jQuery('#gmpShapesListGrid tr.jqgrow').each(function () {
    var title = jQuery(this).find('td[aria-describedby="gmpShapesListGrid_title"]').text().toLowerCase();

    jQuery(this).toggle(value === '' || title.indexOf(value) !== -1);
  });
}
function gmpAddCustomControlsOptions() {
  var customMapControls = jQuery('#map_optsenable_custom_map_controls_check').prop('checked');

  if (customMapControls) {
    jQuery('#custom_controls_options').show(300);
    //#229
    jQuery('select[name="map_opts[zoom_control]"]').closest('tr').hide(300);
    jQuery('[name="map_opts[custom_controls_position]"]').trigger('change');
  } else {
    jQuery('#custom_controls_options').hide(300);
    //#229
    jQuery('select[name="map_opts[zoom_control]"]').closest('tr').show(300);
  }
}
function gmpSwitchClustererSubOpts(clusterType) {
  if (clusterType == 'none') {
    jQuery('#gmpMarkerClastererSubOpts').hide();
  } else {
    jQuery('#gmpMarkerClastererSubOpts').show();
  }
}
function gmpSwitchTooltipWindow(tooltip) {
  // "Hide Tooltips of Markers" is about the browser tooltips on markers (their titles, see core.marker.js),
  // info windows stay: hiding .gm-style-iw-a here hid every info window of the preview
  jQuery('#gtmTooltipWindowStyles').remove();
}
function gmpToggleSubOptionsByDataParam(value) {
  var subOpts = jQuery('#gmpMarkerInfoWndTypeSubOpts .gmpSubOpt'),
    subHeight = jQuery('#gmpMapForm input[name="map_opts[marker_infownd_height_units]"]').closest('tr');

  subOpts.filter('[data-type]').hide();
  subOpts.filter('[data-type="' + value + '"]').show();

  if (value == 'slide') {
    subHeight.hide();
  } else {
    subHeight.show();
  }
}
function gmpWpColorpickerUpdateTitlesColor(color) {
  g_gmpMarkerTitleColorTimeoutSet = false;
  var styleObj = jQuery('#gmpHardcodeMapTitleStl');
  if (!styleObj || !styleObj.length) {
    styleObj = jQuery('<style type="text/css" id="gmpHardcodeMapTitleStl" />').appendTo('head');
  }
  styleObj.html('.gmpInfoWindowtitle { color: ' + g_gmpMarkerTitleColorLast + ' !important; }');
}
function wpColorPicker_map_optsmarker_title_color_change(event, ui) {
  g_gmpMarkerTitleColorLast = ui.color.toString();
  if (!g_gmpMarkerTitleColorTimeoutSet) {
    setTimeout(function () {
      gmpWpColorpickerUpdateTitlesColor();
    }, 500);
    g_gmpMarkerTitleColorTimeoutSet = true;
  }
}
function wpColorPicker_map_optscustom_controls_bg_color_change(event, ui) {
  if (!GMP_DATA.isPro) {
    jQuery('#gmpMapForm [name="map_opts[custom_controls_bg_color]"]').trigger('change');
  }
}
function wpColorPicker_map_optscustom_controls_txt_color_change(event, ui) {
  if (!GMP_DATA.isPro) {
    jQuery('#gmpMapForm [name="map_opts[custom_controls_txt_color]"]').trigger('change');
  }
}
function wpColorPicker_map_optsmarker_infownd_bg_color_change(event, ui) {
  var color = ui.color.toString();
  if (!g_gmpMarkerBgColorTimeoutSet) {
    setTimeout(function () {
      //Set param anyway for info window preview, opened before new marker will be saved
      if (g_gmpMap) {
        g_gmpMap.setParam('marker_infownd_bg_color', color);
        changeInfoWndBgColor(g_gmpMap);
      }
    }, 500);
    g_gmpMarkerBgColorTimeoutSet = true;
  }
}
// Common function for map PRO tabs
function gmpUnshiftButtons(btns) {
  for (var i in btns) {
    if (jQuery('#' + i).hasClass(btns[i])) jQuery('#' + i).trigger('click');
  }
}
// Global Google function for catch Map API Auth Errors
function gm_authFailure() {
  g_gmpMapAuthorizationFailWnd = jQuery('#gmpMapAuthorizationFailWnd');
  g_gmpMapAuthorizationFailWnd.dialog({
    modal: true,
    autoOpen: false,
    width: 540,
    height: 'auto',
    buttons: {
      Cancel: function () {
        g_gmpMapAuthorizationFailWnd.dialog('close');
      },
    },
  });
  g_gmpMapAuthorizationFailWnd.dialog('open');
}
function gmpGetSelectedStylizationJson() {
  var name = jQuery('#map_opts_map_stylization').val();
  if (!name || name === 'none' || typeof gmpAllStylizationsList === 'undefined' || !gmpAllStylizationsList[name]) {
    gmpShowStylizationCloudMsg(gmpMapEditTexts.noTheme);
    return '';
  }
  return JSON.stringify(gmpAllStylizationsList[name], null, 2);
}
function gmpUpdateStylizationCloudBox() {
  var fieldMapId = jQuery.trim(jQuery('#map_opts_mapId').val() || ''),
    previewMapId = g_gmpMap ? jQuery.trim(g_gmpMap.getParam('mapId') || '') : fieldMapId,
    hasTheme = jQuery('#map_opts_map_stylization').val() !== 'none';
  jQuery('#gmpStylizationCloudBox').toggle(!!fieldMapId);
  jQuery('#gmpStylizationCopyJson, #gmpStylizationDownloadJson').toggleClass('disabled', !hasTheme);
  jQuery('#gmpMapIdChangedNotice').toggle(fieldMapId !== previewMapId);
}
function gmpShowStylizationCloudMsg(text) {
  var msg = jQuery('#gmpStylizationCloudMsg');
  msg.text(text).stop(true, true).show();
  clearTimeout(msg.data('hideTimer'));
  msg.data(
    'hideTimer',
    setTimeout(function () {
      msg.fadeOut(300);
    }, 2500)
  );
}
function gmpCopyTextFallback(text) {
  var area = jQuery('<textarea readonly style="position: absolute; left: -9999px;"></textarea>').val(text).appendTo('body');
  area[0].select();
  var ok = false;
  try {
    ok = document.execCommand('copy');
  } catch (e) {}
  area.remove();
  return ok;
}
