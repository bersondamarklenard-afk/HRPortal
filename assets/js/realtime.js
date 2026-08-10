/**
 * Lightweight realtime client for the HR Portal.
 * Uses short polling of version fingerprints (efficient JSON endpoint)
 * and refreshes only list partials when the version changes.
 */
(function (window) {
    'use strict';

    var DEFAULT_INTERVAL = 4000;
    var HIDDEN_INTERVAL = 12000;

    /**
     * @param {object} options
     * @param {string} options.url
     * @param {function(object, object|null): void} options.onChange  (next, previous)
     * @param {function(string)=} options.onError
     * @param {number=} options.intervalMs
     * @returns {{stop: function(): void, force: function(): void}}
     */
    function poll(options) {
        options = options || {};
        var url = options.url || '';
        if (!url) {
            return { stop: function () {}, force: function () {} };
        }

        var onChange = typeof options.onChange === 'function' ? options.onChange : function () {};
        var onError = typeof options.onError === 'function' ? options.onError : null;
        var baseInterval = Math.max(2000, parseInt(options.intervalMs, 10) || DEFAULT_INTERVAL);

        var lastData = null;
        var timer = null;
        var inFlight = false;
        var stopped = false;
        var controller = null;

        function nextDelay() {
            return document.hidden ? Math.max(baseInterval, HIDDEN_INTERVAL) : baseInterval;
        }

        function schedule() {
            if (stopped) {
                return;
            }
            if (timer) {
                window.clearTimeout(timer);
            }
            timer = window.setTimeout(tick, nextDelay());
        }

        function tick() {
            if (stopped || inFlight) {
                schedule();
                return;
            }
            inFlight = true;

            if (controller) {
                try {
                    controller.abort();
                } catch (e) {
                    // ignore
                }
            }
            controller = typeof AbortController !== 'undefined' ? new AbortController() : null;

            var fetchOpts = {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin',
                cache: 'no-store'
            };
            if (controller) {
                fetchOpts.signal = controller.signal;
            }

            fetch(url, fetchOpts)
                .then(function (response) {
                    if (response.status === 401 || response.status === 403) {
                        stopped = true;
                        throw new Error('Unauthorized');
                    }
                    if (!response.ok) {
                        throw new Error('Sync failed');
                    }
                    return response.json();
                })
                .then(function (data) {
                    if (!data || !data.ok || !data.version) {
                        return;
                    }
                    var prev = lastData;
                    if (!prev || prev.version !== data.version) {
                        lastData = data;
                        // First snapshot only seeds state — no list reload flash on page load.
                        if (prev !== null) {
                            onChange(data, prev);
                        }
                    } else {
                        lastData = data;
                    }
                })
                .catch(function (err) {
                    if (err && err.name === 'AbortError') {
                        return;
                    }
                    if (onError && err) {
                        onError(String(err.message || err));
                    }
                })
                .finally(function () {
                    inFlight = false;
                    schedule();
                });
        }

        function onVisibility() {
            if (stopped) {
                return;
            }
            if (!document.hidden) {
                // Immediate check when the user returns to the tab.
                if (timer) {
                    window.clearTimeout(timer);
                }
                tick();
            }
        }

        document.addEventListener('visibilitychange', onVisibility);
        // Seed immediately, then poll.
        tick();

        return {
            stop: function () {
                stopped = true;
                if (timer) {
                    window.clearTimeout(timer);
                }
                if (controller) {
                    try {
                        controller.abort();
                    } catch (e) {
                        // ignore
                    }
                }
                document.removeEventListener('visibilitychange', onVisibility);
            },
            force: function () {
                if (stopped) {
                    return;
                }
                if (timer) {
                    window.clearTimeout(timer);
                }
                tick();
            }
        };
    }

    window.HrRealtime = {
        poll: poll
    };
})(window);
