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
 * Full-screen support for the SCORM player.
 *
 * @module     format_topicsactivitycards/fullscreen
 * @author Andrew Hancox <andrewdchancox@googlemail.com>
 * @author Open Source Learning <enquiries@opensourcelearning.co.uk>
 * @link https://opensourcelearning.co.uk
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @copyright 2021, Andrew Hancox
 */

import $ from 'jquery';

// Events that can grant the transient user activation that requestFullscreen() needs.
const ACTIVATIONEVENTS = ['pointerdown', 'pointerup', 'touchend', 'keydown'];
const FRAMES = 'iframe, frame';

const wrapper = () => document.getElementById('page-wrapper');
let originaladdeventlistener = null;
let stateinitialised = false;

/**
 * Put the page chrome back as it was before going full-screen.
 */
const restore = () => {
    if (originaladdeventlistener) {
        wrapper().addEventListener = originaladdeventlistener;
    }
    $('#page').removeClass('mt-0');
    $('nav.navbar').removeClass('d-none');
};

/**
 * Keep the page chrome in step with the full-screen state, however full-screen was left (toggle, Esc, etc).
 */
const initstate = () => {
    if (stateinitialised) {
        return;
    }
    stateinitialised = true;
    originaladdeventlistener = wrapper()?.addEventListener ?? null;
    document.addEventListener('fullscreenchange', () => {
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
const enter = async() => {
    const element = wrapper();
    if (!element) {
        throw new Error('No page wrapper');
    }
    if (document.fullscreenElement) {
        return;
    }

    $('#page-wrapper').addClass('bg-white');
    $('#page').addClass('mt-0');
    $('nav.navbar').addClass('d-none');

    try {
        await element.requestFullscreen();
    } catch (e) {
        restore();
        throw e;
    }

    $('.btn.drawertoggle[data-action="closedrawer"]:not(.hidden)').trigger('click');
    element.addEventListener = () => {
        // Swallowed while full-screen.
    };
};

/**
 * Wire up the full-screen toggle button.
 */
export const init = () => {
    initstate();

    $('.tacfullscreen').on('click', () => {
        if (document.fullscreenElement) {
            document.exitFullscreen();
        } else {
            enter().catch(() => {
                // Browser refused full-screen, nothing more to do.
            });
        }
    });
};

/**
 * Go full-screen the first time the user interacts with anything inside the SCORM player's iframe(s).
 */
export const initAuto = () => {
    initstate();

    if (!document.fullscreenEnabled) {
        return;
    }

    // Aborting removes every listener added below.
    const controller = new AbortController();
    const signal = controller.signal;
    const observers = [];
    const watchedframes = new WeakSet();
    const watcheddocs = new WeakSet();
    let pending = false;

    const stop = () => {
        controller.abort();
        observers.forEach((observer) => observer.disconnect());
    };

    const trigger = () => {
        if (pending || signal.aborted) {
            return;
        }
        if (document.fullscreenElement) {
            stop();
            return;
        }
        pending = true;
        enter()
            .then(stop)
            .catch(() => {
                // Probably no user activation on this event (e.g. a touch pointerdown), try again on the next one.
            })
            .finally(() => {
                pending = false;
            });
    };

    const observe = (root) => {
        const observer = new MutationObserver((mutations) => mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node.nodeType !== Node.ELEMENT_NODE) {
                    return;
                }
                if (node.matches(FRAMES)) {
                    watchframe(node);
                }
                node.querySelectorAll(FRAMES).forEach(watchframe);
            });
        }));
        observer.observe(root, {childList: true, subtree: true});
        observers.push(observer);
    };

    const watchdoc = (frame) => {
        let doc;
        try {
            doc = frame.contentDocument;
        } catch (e) {
            // Cross-origin, handled by the blur fallback.
            return;
        }
        if (signal.aborted || !doc?.documentElement || watcheddocs.has(doc)) {
            return;
        }
        watcheddocs.add(doc);
        ACTIVATIONEVENTS.forEach((eventname) => doc.addEventListener(eventname, trigger, {capture: true, signal}));
        doc.querySelectorAll(FRAMES).forEach(watchframe);
        observe(doc.documentElement);
    };

    // Frames get a new document each time they navigate, so watch each load as well as the current one.
    const watchframe = (frame) => {
        if (watchedframes.has(frame)) {
            return;
        }
        watchedframes.add(frame);
        frame.addEventListener('load', () => watchdoc(frame), {signal});
        watchdoc(frame);
    };

    // Fallback for cross-origin content: clicking into an iframe moves focus out of this window.
    window.addEventListener('blur', () => setTimeout(() => {
        const active = document.activeElement;
        if (active?.matches(FRAMES) && (navigator.userActivation?.isActive ?? true)) {
            trigger();
        }
    }), {signal});

    const content = document.getElementById('scorm_content') || document.body;
    content.querySelectorAll(FRAMES).forEach(watchframe);
    observe(content);
};
