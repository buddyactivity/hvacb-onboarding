(function () {
    'use strict';

    var config = window.HVACBConsolto;
    if (!config || !config.widgetId) {
        return;
    }

    var ready = false;
    var pendingAction = null;

    function trigger(action) {
        if (!ready) {
            pendingAction = action;
            return;
        }

        window.dispatchEvent(new CustomEvent('consolto_h2w', {
            detail: {
                'et-click-type': action,
                'et-agent-id': 'AVAILABLE'
            }
        }));
    }

    window.addEventListener('consoltoEvent', function (event) {
        if (!event || !event.detail || !event.detail.consoltoReady) {
            return;
        }

        ready = true;

        if (pendingAction) {
            var action = pendingAction;
            pendingAction = null;
            trigger(action);
        }
    });

    document.addEventListener('click', function (event) {
        var target = event.target;
        var button = target && target.closest
            ? target.closest('#hvacb-claimbar-expanded [data-hvx-open]')
            : null;

        if (!button) {
            return;
        }

        var action = {
            chat: 'start-chat',
            call: 'start-scheduling',
            contact: 'start-form'
        }[button.getAttribute('data-hvx-open')];

        if (!action) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        if (event.stopImmediatePropagation) {
            event.stopImmediatePropagation();
        }

        trigger(action);
    }, true);

    if (document.getElementById('et-iframe')) {
        return;
    }

    var script = document.createElement('script');
    script.src = 'https://client.consolto.com/iframeApp/iframeApp.js';
    script.id = 'et-iframe';
    script.async = true;
    script.setAttribute('data-widgetId', config.widgetId);
    script.setAttribute('data-version', config.version || '0.5');
    script.setAttribute('data-test', config.test ? 'true' : 'false');

    // The bridge now loads in <head>, so start Consolto immediately.
    // The fallback keeps this safe if WordPress ever moves the bridge later.
    var mount = document.head || document.body || document.documentElement;
    mount.appendChild(script);
}());