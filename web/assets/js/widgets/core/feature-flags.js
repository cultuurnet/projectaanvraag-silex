
window.CultuurnetWidgets = window.CultuurnetWidgets || { behaviors: {} };

(function (CultuurnetWidgets) {

    'use strict';

    CultuurnetWidgets.FeatureFlags = {
        AUTO_SCROLL: 'auto_scroll'
    };

    var createCookieName = function(identifier) {
        return 'ff_' + identifier;
    };

    CultuurnetWidgets.isFeatureFlagEnabled = function(featureFlagName) {
        return document.cookie.split('; ').indexOf(createCookieName(featureFlagName) + '=true') !== -1;
    };

})(CultuurnetWidgets);
