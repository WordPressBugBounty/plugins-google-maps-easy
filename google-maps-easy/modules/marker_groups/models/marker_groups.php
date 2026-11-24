<?php
class marker_groupsModelGmp extends modelGmp
{
  function __construct()
  {
    $this->_setTbl('marker_groups');
  }
  public function getAllMarkerGroups($d = [])
  {
    if (isset($d['limitFrom']) && isset($d['limitTo'])) {
      frameGmp::_()->getTable('marker_groups')->limitFrom($d['limitFrom'])->limitTo($d['limitTo']);
    }

    $sortOrder = isset($d['orderBy']) && !empty($d['orderBy']) ? $d['orderBy'] : 'sort_order';
    global $wpdb;
    $markerGroups = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}gmp_marker_groups AS gmp_mrgr ORDER BY sort_order", ARRAY_A);
    $markerGroups = $this->_afterGet($markerGroups);
    return $markerGroups;
  }
  public function getMarkerGroupsByIds($ids)
  {
    if (!$ids) {
      return false;
    }
    if (!is_array($ids)) {
      $ids = [$ids];
    }
    $ids = array_map('intval', $ids);
    global $wpdb;
    $ids = implode(',', array_map('absint', $ids));
    $groups = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}gmp_marker_groups WHERE id IN (%1s) ORDER BY sort_order", $ids), ARRAY_A);

    $groups = $this->_afterGet($groups);
    if (!empty($groups)) {
      return $groups;
    }
    return false;
  }
  public function getMarkerGroupById($id = false)
  {
    if (!$id) {
      return false;
    }
    global $wpdb;
    $markerGroup = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}gmp_marker_groups WHERE id = %s ORDER BY sort_order", $id), ARRAY_A);
    $markerGroup = $this->_afterGet($markerGroup, true);
    if (!empty($markerGroup)) {
      return $markerGroup;
    }
    return false;
  }
  public function remove($markerGroupId)
  {
    $markerGroupId = (int) $markerGroupId;
    if (!empty($markerGroupId)) {
      global $wpdb;
      $tableName = $wpdb->prefix . 'gmp_marker_groups';
      $data_where = [
        'id' => $markerGroupId,
      ];
      $deleteMarkerGroup = $wpdb->delete($tableName, $data_where);

      $data_update = ['parent' => 0];
      $data_where = ['parent' => $markerGroupId];
      $wpdb->update($tableName, $data_update, $data_where);

      // Markers keep existing, they just lose this category.
      $wpdb->delete($wpdb->prefix . 'gmp_marker_groups_relation', ['groups_id' => $markerGroupId]);

      if ($deleteMarkerGroup) {
        global $wpdb;
        $tableName = $wpdb->prefix . 'gmp_markers';
        $data_update = ['marker_group_id' => 0];
        $data_where = ['marker_group_id' => $markerGroupId];
        // The count of updated markers is 0 for most categories, the category itself is removed
        return $wpdb->update($tableName, $data_update, $data_where) !== false;
      }
    } else {
      $this->pushError(__('Invalid ID', GMP_LANG_CODE));
    }
    return false;
  }
  protected function _afterGet($data, $single = false)
  {
    if ($single) {
      $data = [$data];
    }
    foreach ($data as $k => $group) {
      $data[$k]['params'] = utilsGmp::unserialize($data[$k]['params']);
    }
    if ($single) {
      $data = $data[0];
    }
    return $data;
  }
  protected function _dataSave($data, $update = false)
  {
    $data['title'] = trim($data['title']);

    $mgrParamsKeys = ['bg_color', 'text_color', 'claster_icon', 'claster_icon_width', 'claster_icon_height'];
    $mgrParams = [];
    foreach ($mgrParamsKeys as $k) {
      $mgrParams[$k] = isset($data[$k]) ? $data[$k] : null;
    }
    $data['params'] = utilsGmp::serialize($mgrParams);

    return $data;
  }
  private function _validateSaveMarkerGroup($markerGroup)
  {
    if (empty($markerGroup['title'])) {
      $this->pushError(__('Please enter Marker Category'), 'marker_group[title]', GMP_LANG_CODE);
    }
    return !$this->haveErrors();
  }
  public function updateMarkerGroup($params)
  {
    $data = $this->_dataSave($params);
    if ($this->_validateSaveMarkerGroup($data)) {
      global $wpdb;
      $tableName = $wpdb->prefix . 'gmp_marker_groups';
      $data_where = ['id' => (int) $params['id']];
      $data_update = [
        'title' => !empty($data['title']) ? $data['title'] : '',
        'parent' => !empty($data['parent']) ? (int) $data['parent'] : 0,
        'description' => !empty($data['description']) ? $data['description'] : '',
        'params' => !empty($data['params']) ? $data['params'] : '',
      ];
      // 0 rows for a save without changes is not an error
      return $wpdb->update($tableName, utilsGmp::encodeEmojiForTable($tableName, $data_update), $data_where) !== false;
    }
    return false;
  }
  public function updateMarkerGroupParent($id, $parentId)
  {
    global $wpdb;
    $tableName = $wpdb->prefix . 'gmp_marker_groups';
    $data_where = ['id' => $id];
    return $res = $wpdb->update($tableName, ['parent' => $parentId], $data_where);
  }
  public function removeGroup($ids)
  {
    if (!is_array($ids)) {
      $ids = [$ids];
    }
    // Remove all empty values
    $ids = array_filter(array_map('intval', $ids));
    if (!empty($ids)) {
      // Same cleanup as a single removal: relations, child categories and markers.
      $removed = false;
      foreach ($ids as $id) {
        if ($this->remove($id) !== false) {
          $removed = true;
        }
      }
      if ($removed) {
        return true;
      }
      $this->pushError(__('Database error detected', GMP_LANG_CODE));
    } else {
      $this->pushError(__('Invalid ID', GMP_LANG_CODE));
    }
    return false;
  }
  /**
   * "Clear All" on the categories page. The base model clear() goes through dbGmp, which runs no queries:
   * nothing was removed and the button showed "Database error detected".
   */
  public function clear()
  {
    global $wpdb;
    if ($wpdb->query("DELETE FROM {$wpdb->prefix}gmp_marker_groups") === false) {
      $this->pushError(__('Database error detected', GMP_LANG_CODE));
      return false;
    }
    // Markers keep existing, they just lose their categories (as for a single removal)
    $wpdb->query("DELETE FROM {$wpdb->prefix}gmp_marker_groups_relation WHERE groups_id <> 0");
    $wpdb->query("UPDATE {$wpdb->prefix}gmp_markers SET marker_group_id = 0 WHERE marker_group_id <> 0");
    return true;
  }
  public function saveNewMarkerGroup($params)
  {
    if (!empty($params)) {
      $insertData = $this->_dataSave($params);
      if ($this->_validateSaveMarkerGroup($insertData)) {
        global $wpdb;
        $tableName = $wpdb->prefix . 'gmp_marker_groups';
        $dbRes = $wpdb->insert(
          $tableName,
          utilsGmp::encodeEmojiForTable($tableName, [
            'title' => $insertData['title'],
            'parent' => isset($insertData['parent']) ? (int) $insertData['parent'] : 0,
            'description' => isset($insertData['description']) ? $insertData['description'] : '',
            'params' => $insertData['params'],
          ]),
        );
        if ($dbRes) {
          $newMarkerGroupId = $wpdb->insert_id;
        }
        if (!empty($newMarkerGroupId) && $newMarkerGroupId) {
          $allMarkerGroups = $this->getAllMarkerGroups();
          $allMarkerGroupsIds = [];

          foreach ($allMarkerGroups as $g) {
            if ($g['id'] != $newMarkerGroupId) {
              array_push($allMarkerGroupsIds, $g['id']);
            }
          }
          $elem = $this->getNewMarkerGroupSortOrder($allMarkerGroups, $newMarkerGroupId, $insertData['parent']);
          $offset = array_search($elem, $allMarkerGroupsIds);
          array_splice($allMarkerGroupsIds, $offset + 1, 0, [(string) $newMarkerGroupId]);
          $this->resortMarkerGroups($allMarkerGroupsIds);
          return $newMarkerGroupId;
        } else {
          $this->pushError(frameGmp::_()->getTable('marker_groups')->getErrors());
        }
      }
    } else {
      $this->pushError(__('Empty Params', GMP_LANG_CODE));
    }
    return false;
  }
  public function getNewMarkerGroupSortOrder($allMarkerGroups, $newMarkerGroupId, $parent)
  {
    $allChildren = $this->getChildrenList($allMarkerGroups, $parent);
    unset($allChildren[array_search($newMarkerGroupId, $allChildren)]);
    $allChildren = array_values($allChildren);
    return !empty($allChildren) ? $allChildren[count($allChildren) - 1] : $parent;
  }
  public function getChildrenList($groups, $parent, $children = [])
  {
    foreach ($groups as $g) {
      if ($g['parent'] == $parent) {
        array_push($children, $g['id']);
        $children = $this->getChildrenList($groups, $g['id'], $children);
      }
    }
    return $children;
  }
  public function resortMarkerGroups($markerGroupsIds = [])
  {
    if ($markerGroupsIds) {
      $i = 1;
      global $wpdb;
      foreach ($markerGroupsIds as $mgrId) {
        $tableName = $wpdb->prefix . 'gmp_marker_groups';
        $data_update = ['sort_order' => $i++];
        $data_where = ['id' => $mgrId];
        $wpdb->update($tableName, $data_update, $data_where);
      }
    }
    return true;
  }
  public function getCurrentMapMarkersGroupsTree($map, $withUncategorized = false)
  {
    $uncategorized = $withUncategorized ? $this->getUncategorizedGroupData() : [];
    $markerGroupsTree = [];

    if (isset($map['markers']) && !empty($map['markers'])) {
      $groupsForCurMap = [];

      foreach ($map['markers'] as $marker) {
        if (is_array($marker['marker_group_ids'])) {
          foreach ($marker['marker_group_ids'] as $marker_group_id) {
            array_push($groupsForCurMap, $marker_group_id);
          }
        }
      }
      $markerGroups = $this->getMarkerGroupsByIds($groupsForCurMap);
      if (!empty($markerGroups)) {
        $markerGroups = $this->updateMarkerGroupsListByParents($markerGroups, $groupsForCurMap);
        $markerGroupsTree = $this->getMarkerGroupsTree($markerGroups);
        $markerGroupsTree = array_merge($markerGroupsTree, $uncategorized); // should be in the end of list
      } else {
        $markerGroupsTree = $uncategorized;
      }
    }
    return $markerGroupsTree;
  }
  public function getMarkerGroupsTree($groups, $parentId = 0)
  {
    $res = [];
    foreach ($groups as $i => $g) {
      if (isset($g['parent']) && $g['parent'] == $parentId) {
        $res[] = array_merge($g, ['children' => $this->getMarkerGroupsTree($groups, $g['id'])]);
      }
    }
    return $res;
  }
  public function updateMarkerGroupsListByParents($groups, $groupsIds)
  {
    foreach ($groups as $i => $g) {
      if (isset($g['parent']) && $g['parent'] > 0 && !in_array($g['parent'], $groupsIds)) {
        array_push($groups, $this->getMarkerGroupById($g['parent']));
        array_push($groupsIds, $g['parent']);
        return $this->updateMarkerGroupsListByParents($groups, $groupsIds);
      }
    }
    return $groups;
  }
  public function getUncategorizedGroupData()
  {
    return [
      [
        'id' => 0,
        'parent' => 0,
        'title' => __('Uncategorized', GMP_LANG_CODE), // group for uncategorized markers
        'params' => '',
        'markers' => [],
      ],
    ];
  }
  public function getMarkerGroupsForSelect($markerGroupsForSelect = [], $current_group_id = 0)
  {
    $allMarkerGroupsList = $this->getAllMarkerGroups();

    foreach ($allMarkerGroupsList as $key => $value) {
      if ($current_group_id && $current_group_id == $value['id']) {
        continue;
      }
      $markerGroupsForSelect[$value['id']] = $this->_updateTitleForTreeView($value['title'], $value, $allMarkerGroupsList);
    }
    return $markerGroupsForSelect;
  }
  public function getMarkerGroupsOptions()
  {
    return get_option('gmp_marker_groups_opts', []);
  }
  public function saveMarkerGroupsOptions($options)
  {
    // update_option() returns false for unchanged options too
    return get_option('gmp_marker_groups_opts', []) === $options || update_option('gmp_marker_groups_opts', $options);
  }
  public function _updateTitleForTreeView($title, $group, $allMarkerGroups)
  {
    $level = $this->_itemGetLevel($group, $allMarkerGroups);
    $title = str_repeat('-', $level) . ' ' . $title;
    return $title;
  }
  public function _itemGetLevel($group, $allMarkerGroups, $level = 0)
  {
    if ($group['parent'] != 0 && $level < 10) {
      foreach ($allMarkerGroups as $g) {
        if ($g['id'] == $group['parent']) {
          $level = $this->_itemGetLevel($g, $allMarkerGroups, ++$level);
        }
      }
    }
    return $level;
  }
}
