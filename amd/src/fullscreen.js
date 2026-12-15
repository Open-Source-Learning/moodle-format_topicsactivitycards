// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * @author Andrew Hancox <andrewdchancox@googlemail.com>
 * @author Open Source Learning <enquiries@opensourcelearning.co.uk>
 * @link https://opensourcelearning.co.uk
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @copyright 2021, Andrew Hancox
 */

define(['jquery'], function($) {
    // Events that can grant the transient user activation that requestFullscreen() needs.
    const ACTIVATIONEVENTS = ['pointerdown', 'pointerup', 'touchend', 'keydown', 'click'];

    let originaladdeventlistener = null;
    let stateinitialised = false;

    const getwrapper = function() {
        return document.getElementById('page-wrapper');
    };

    /**
     * Put the page chrome back as it was before going full-screen.
     */
    const restore = function() {
        const wrapper = getwrapper();
        if (wrapper && originaladdeventlistener) {
            wrapper.addEventListener = originaladdeventlistener;
        }
        $('#page').toggleClass('mt-0', false);
        $('nav.navbar').toggleClass('d-none', false);
    };

    /**
     * Keep the page chrome in step with the full-screen state, however full-screen was left (toggle, Esc, etc).
     */
    const initstate = function() {
        if (stateinitialised) {
            return;
        }
        stateinitialised = true;
        const wrapper = getwrapper();
        if (wrapper) {
            originaladdeventlistener = wrapper.addEventListener;
        }
        document.addEventListener('fullscreenchange', function() {
            if (!document.fullscreenElement) {
                restore();
            }
        });
    };

    /**
     * Make the page wrapper full-screen.
     *
     * @returns {Promise} Resolves once full-screen, rejects if the browser refused.
     */
    const enter = function() {
        const wrapper = getwrapper();
        if (!wrapper) {
            return Promise.reject(new Error('No page wrapper'));
        }
        if (document.fullscreenElement) {
            return Promise.resolve();
        }

        $('#page-wrapper').toggleClass('bg-white', true);
        $('#page').toggleClass('mt-0', true);
        $('nav.navbar').toggleClass('d-none', true);

        let request;
        try {
            request = Promise.resolve(wrapper.requestFullscreen());
        } catch (e) {
            request = Promise.reject(e);
        }

        return request.then(function() {
            $('.btn.drawertoggle[data-action="closedrawer"]:not(.hidden)').trigger('click');
            wrapper.addEventListener = function() {
                // Swallowed while full-screen.
            };
            return;
        }).catch(function(e) {
            restore();
            throw e;
        });
    };

    const tacfullscreen = {
        init: function() {
            initstate();

            $('.tacfullscreen').on('click', function() {
                if (document.fullscreenElement) {
                    document.exitFullscreen();
                } else {
                    enter().catch(function() {
                        // Browser refused full-screen, nothing more to do.
                    });
                }
            });
        },

        /**
         * Go full-screen the first time the user interacts with anything inside the SCORM player's iframe(s).
         */
        initAuto: function() {
            initstate();

            if (!document.fullscreenEnabled) {
                return;
            }

            const watcheddocs = new WeakSet();
            const observers = [];
            let done = false;
            let pending = false;

            const stop = function() {
                done = true;
                observers.forEach(function(observer) {
                    observer.disconnect();
                });
                window.removeEventListener('blur', onblur);
            };

            const trigger = function() {
                if (done || pending) {
                    return;
                }
                if (document.fullscreenElement) {
                    stop();
                    return;
                }
                pending = true;
                enter().then(function() {
                    pending = false;
                    stop();
                    return;
                }).catch(function() {
                    // Probably no user activation on this event (e.g. a touch pointerdown), try again on the next one.
                    pending = false;
                });
            };

            const onactivity = function() {
                trigger();
            };

            const watchframe = function(frame) {
                frame.addEventListener('load', function() {
                    watchdoc(frame);
                });
                watchdoc(frame);
            };

            const watchdoc = function(frame) {
                if (done) {
                    return;
                }
                let doc;
                try {
                    doc = frame.contentDocument;
                } catch (e) {
                    // Cross-origin, handled by the blur fallback.
                    return;
                }
                if (!doc || watcheddocs.has(doc)) {
                    return;
                }
                watcheddocs.add(doc);

                ACTIVATIONEVENTS.forEach(function(eventname) {
                    doc.addEventListener(eventname, onactivity, true);
                });

                doc.querySelectorAll('iframe, frame').forEach(watchframe);

                if (doc.documentElement) {
                    observeforframes(doc.documentElement);
                }
            };

            const observeforframes = function(root) {
                const observer = new MutationObserver(function(mutations) {
                    mutations.forEach(function(mutation) {
                        mutation.addedNodes.forEach(function(node) {
                            if (node.nodeType !== Node.ELEMENT_NODE) {
                                return;
                            }
                            if (node.matches('iframe, frame')) {
                                watchframe(node);
                            }
                            node.querySelectorAll('iframe, frame').forEach(watchframe);
                        });
                    });
                });
                observer.observe(root, {childList: true, subtree: true});
                observers.push(observer);
            };

            // Fallback for cross-origin content: clicking into an iframe moves focus out of this window.
            const onblur = function() {
                setTimeout(function() {
                    const active = document.activeElement;
                    if (!active || (active.tagName !== 'IFRAME' && active.tagName !== 'FRAME')) {
                        return;
                    }
                    if (navigator.userActivation && !navigator.userActivation.isActive) {
                        return;
                    }
                    trigger();
                }, 0);
            };
            window.addEventListener('blur', onblur);

            const content = document.getElementById('scorm_content') || document.body;
            content.querySelectorAll('iframe, frame').forEach(watchframe);
            observeforframes(content);
        },
    };

    return tacfullscreen;
});
