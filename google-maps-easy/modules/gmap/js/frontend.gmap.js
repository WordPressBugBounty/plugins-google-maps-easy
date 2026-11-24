var g_gmpAllMaps = [];
var g_gmpInitializedMapViews = {};
function gmpInitPendingMaps($scope) {
  var mapsInfo = typeof gmpAllMapsInfo !== 'undefined' ? gmpAllMapsInfo : window.gmpAllMapsInfo;
  var initialized = false;
  if (mapsInfo && mapsInfo.length) {
    for (var i = 0; i < mapsInfo.length; i++) {
      if (!mapsInfo[i] || !mapsInfo[i].view_html_id || g_gmpInitializedMapViews[mapsInfo[i].view_html_id]) {
        continue;
      }
      var $mapShell = $scope ? $scope.find('#' + mapsInfo[i].view_html_id) : jQuery('#' + mapsInfo[i].view_html_id);
      if ($mapShell.length) {
        gmpInitMapOnPage(mapsInfo[i]);
        g_gmpInitializedMapViews[mapsInfo[i].view_html_id] = true;
        initialized = true;
      }
    }
    if (initialized) {
      jQuery(document).trigger('gmpAmiVarInited');
    }
  }
}
function gmpWaitForFrontendMaps(attempts, $scope) {
  attempts = typeof attempts === 'undefined' ? 20 : attempts;
  if (
    typeof google === 'undefined' &&
    typeof gmpLoadGoogleLib !== 'undefined' // Maybe it's just a static maps here - can do it without google lib
  ) {
    gmpLoadGoogleLib();
    if (attempts > 0) {
      setTimeout(function () {
        gmpWaitForFrontendMaps(attempts - 1, $scope);
      }, 300);
    }
  } else {
    gmpInitPendingMaps($scope);
  }
}
var g_gmpElementorHookAdded = false;
function gmpAddElementorHook() {
  if (g_gmpElementorHookAdded || !window.elementorFrontend || !window.elementorFrontend.hooks) return;
  g_gmpElementorHookAdded = true;
  window.elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($scope) {
    gmpWaitForFrontendMaps(20, $scope);
  });
}
// In the Elementor editor the hooks object is created after document ready: listen for its init event too
jQuery(window).on('elementor/frontend/init', gmpAddElementorHook);
jQuery(document).ready(function () {
  gmpWaitForFrontendMaps();
  gmpAddElementorHook();
});
function gmpInitMapOnPage(mapData) {
  if (mapData.params && parseInt(mapData.params.is_static) && typeof gmpGoogleStaticMap !== 'undefined') {
    new gmpGoogleStaticMap(mapData);
    return;
  }
  var additionalData = {
      markerGroups: typeof mapData.marker_groups != 'undefined' ? mapData.marker_groups : [],
    },
    newMap = null,
    mapMarkersIds = [],
    markerIdToShow = gmpIsMarkerToShow(),
    infoWndToShow = gmpIsInfoWndToShow();

  if (mapData && mapData.view_html_mbs_id) {
    newMap = new gmpGoogleMap(mapData.view_html_mbs_id, mapData.params, additionalData);
    newMap.setParam('view_html_mbs_id', mapData.view_html_mbs_id);
    newMap.refreshWithCenter(mapData.params.center.lat(), mapData.params.center.lng(), mapData.params.zoom);
  } else {
    newMap = new gmpGoogleMap('#' + mapData.view_html_id, mapData.params, additionalData);
  }

  if (mapData.markers && mapData.markers.length) {
    mapData.markers = _gmpPrepareMarkersList(mapData.markers);

    for (var i = 0; i < mapData.markers.length; i++) {
      mapMarkersIds.push(mapData.markers[i].id);
    }
    if (toeInArray(markerIdToShow, mapMarkersIds) == -1) {
      markerIdToShow = false;
    }
    if (toeInArray(infoWndToShow, mapMarkersIds) == -1) {
      infoWndToShow = false;
    }
    for (var j = 0; j < mapData.markers.length; j++) {
      if (markerIdToShow && mapData.markers[j].id != markerIdToShow) continue;
      if (infoWndToShow) {
        mapData.markers[j].params.show_description = mapData.markers[j].id == infoWndToShow ? '1' : '0';
      }
      var newMarker = newMap.addMarker(mapData.markers[j]);
      // We will set this only when marker info window need to be loaded
      /*newMarker.setTitle( mapData.markers[j].title, true );
			newMarker.setDescription( mapData.markers[j].description );*/
    }
    newMap.markersRefresh();
    newMap.checkMarkersParams(newMap.getAllMarkers(), markerIdToShow);
  }
  if (mapData.shapes && mapData.shapes.length) {
    mapData.shapes = _gmpPrepareShapesList(mapData.shapes);
    for (var z = 0; z < mapData.shapes.length; z++) {
      var newShape = newMap.addShape(mapData.shapes[z]);
    }
  }
  if (mapData.heatmap) {
    mapData.heatmap = _gmpPrepareHeatmapList(mapData.heatmap);
    newMap.addHeatmap(mapData.heatmap);
  }
  if (mapData.routes == 1) {
    newMap.addRouter({});
  }

  g_gmpAllMaps.push(newMap);
  gmpRefreshMapContainer(newMap);
}
function gmpRefreshMapContainer(newMap) {
  if (newMap && typeof google !== 'undefined' && google.maps && google.maps.event && typeof newMap.getRawMapInstance === 'function') {
    var rawMap = newMap.getRawMapInstance();
    if (rawMap) {
      var center = rawMap.getCenter ? rawMap.getCenter() : null;
      google.maps.event.trigger(rawMap, 'resize');
      if (center && rawMap.setCenter) {
        rawMap.setCenter(center);
      }
      return;
    }
  }
  jQuery(window).trigger('resize');
}
function gmpGetMapInfoById(id) {
  if (typeof gmpAllMapsInfo !== 'undefined' && gmpAllMapsInfo && gmpAllMapsInfo.length) {
    id = parseInt(id);
    for (var i = 0; i < gmpAllMapsInfo.length; i++) {
      if (gmpAllMapsInfo[i] && gmpAllMapsInfo[i].id == id) {
        return gmpAllMapsInfo[i];
      }
    }
  }
  return false;
}
function gmpGetMapInfoByViewId(viewId) {
  if (typeof gmpAllMapsInfo !== 'undefined' && gmpAllMapsInfo && gmpAllMapsInfo.length) {
    for (var i = 0; i < gmpAllMapsInfo.length; i++) {
      if (gmpAllMapsInfo[i] && gmpAllMapsInfo[i].view_id == viewId) {
        return gmpAllMapsInfo[i];
      }
    }
  }
  return false;
}
function gmpGetAllMaps() {
  return g_gmpAllMaps;
}
function gmpGetMapById(id) {
  var allMaps = gmpGetAllMaps();
  for (var i = 0; i < allMaps.length; i++) {
    if (allMaps[i].getId() == id) {
      return allMaps[i];
    }
  }
  return false;
}
function gmpGetMapByViewId(viewId) {
  var allMaps = gmpGetAllMaps();
  for (var i = 0; i < allMaps.length; i++) {
    var currViewId = allMaps[i].getViewId();
    if (currViewId == viewId) {
      return allMaps[i];
    }
  }
  return false;
}
function gmpIsMarkerToShow() {
  var markerHash = 'gmpMarker',
    hashParams = toeGetHashParams();
  if (hashParams) {
    for (var i in hashParams) {
      if (!hashParams[i] || typeof hashParams[i] !== 'string') continue;
      var pair = hashParams[i].split('=');
      if (pair[0] == markerHash) return parseInt(pair[1]);
    }
  }
  return false;
}
function gmpIsInfoWndToShow() {
  var markerHash = 'gmpInfoWnd',
    hashParams = toeGetHashParams();
  if (hashParams) {
    for (var i in hashParams) {
      if (!hashParams[i] || typeof hashParams[i] !== 'string') continue;
      var pair = hashParams[i].split('=');
      if (pair[0] == markerHash) return parseInt(pair[1]);
    }
  }
  return false;
}
