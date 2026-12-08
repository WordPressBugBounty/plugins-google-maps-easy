<?php
class adminmenuControllerGmp extends controllerGmp
{
  // The module has no actions: the old "contact the developers" form had no screen and never sent anything.
  public function getNoncedMethods()
  {
    return [];
  }
  public function getPermissions()
  {
    return [];
  }
}
