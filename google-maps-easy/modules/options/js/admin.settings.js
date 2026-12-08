jQuery(document).ready(function () {
  // Multiple selects (user roles) as a tag picker, as in Ultimate Maps
  if (jQuery.fn.chosen) {
    jQuery('#gmpSettingsForm select.chosen').chosen({
      disable_search_threshold: 10,
      width: '100%',
    });
  }
  // Onboarding "don't have a key yet?" help toggle - bound here (not inline
  // onclick) because wp_kses strips onclick= from admin output.
  jQuery('#gmpOnboardingApiKeyHelpToggle').on('click', function () {
    jQuery('#gmpOnboardingApiKeyHelp').toggle();
    return false;
  });
  // Onboarding: straight to the key field
  if (typeof gmpOnboardingRedirect != 'undefined' && gmpOnboardingRedirect) {
    var $apiKeyField = jQuery('#gmpSettingsForm [name="opt_values[user_api_key]"]');
    if ($apiKeyField.length && !jQuery.trim($apiKeyField.val() || '')) {
      $apiKeyField[0].scrollIntoView({ block: 'center' });
      $apiKeyField.trigger('focus');
    }
  }
  jQuery('#gmpSettingsSaveBtn').click(function () {
    _gmpSaveMainOpts();
    return false;
  });
  jQuery('#gmpSettingsForm').submit(function () {
    var sendParams = {
      btn: jQuery('#gmpSettingsSaveBtn'),
    };
    // Onboarding: after the API key is saved, send the user straight to creating their first map
    if (typeof gmpOnboardingRedirect != 'undefined' && gmpOnboardingRedirect) {
      sendParams.onSuccess = function (res) {
        if (res && !res.error) {
          // The field has no data-optkey: it is found by its name
          var apiKeyVal = jQuery.trim(jQuery('#gmpSettingsForm [name="opt_values[user_api_key]"]').val() || '');
          if (apiKeyVal && typeof gmpOnboardingAddMapUrl != 'undefined') {
            window.location.href = '' + gmpOnboardingAddMapUrl;
          }
        }
      };
    }
    jQuery(this).sendFormGmp(sendParams);
    return false;
  });
});
function _gmpSaveMainOpts() {
  jQuery('#gmpSettingsForm').submit();
}
