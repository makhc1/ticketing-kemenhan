import { router } from '@inertiajs/react';

const LINE_HEIGHT_PX = 34;
const DEFAULT_WHEEL_DAMPING = 9.5;
const TRACKPAD_WHEEL_DAMPING = 14.5;
const PROGRAMMATIC_DURATION_MS = 520;
const SETTLE_THRESHOLD_PX = 0.5;
const MAX_DELTA_TIME_SEC = 0.05;
const DEFAULT_HEADER_OFFSET_PX = 80;

const SCROLL_KEYS = new Set([
    'ArrowUp',
    'ArrowDown',
    'PageUp',
    'PageDown',
    'Home',
    'End',
    ' ',
    'Spacebar',
]);

const activeScrollers = new Map();

let cleanupInstance = null;
let bodyLockCount = 0;
let savedBodyStyles = null;

function clamp(value, min, max) {
    return Math.min(Math.max(value, min), max);
}

function isWindowTarget(target) {
    return target === window;
}

function getScrollTop(target) {
    if (isWindowTarget(target)) {
        return window.scrollY || window.pageYOffset || document.documentElement.scrollTop || 0;
    }

    return target.scrollTop;
}

function getMaxScrollTop(target) {
    if (isWindowTarget(target)) {
        return Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
    }

    return Math.max(0, target.scrollHeight - target.clientHeight);
}

function setScrollTopInstant(target, top) {
    if (isWindowTarget(target)) {
        window.scrollTo({ top, left: window.scrollX, behavior: 'instant' });
        return;
    }

    if (typeof target.scrollTo === 'function') {
        target.scrollTo({ top, left: target.scrollLeft, behavior: 'instant' });
    } else {
        target.scrollTop = top;
    }
}

function setAnimatingFlag(target, active) {
    const element = isWindowTarget(target) ? document.documentElement : target;
    if (!element?.dataset) {
        return;
    }

    if (active) {
        element.dataset.smoothScrolling = 'true';
    } else {
        delete element.dataset.smoothScrolling;
    }
}

function stopScroller(state) {
    if (!state) {
        return;
    }

    if (state.rafId !== null) {
        window.cancelAnimationFrame(state.rafId);
        state.rafId = null;
    }

    setAnimatingFlag(state.target, false);
    activeScrollers.delete(state.target);
}

export function stopAllSmoothScroll() {
    for (const state of Array.from(activeScrollers.values())) {
        stopScroller(state);
    }
}

function canScrollVertically(target, deltaY) {
    const maxScroll = getMaxScrollTop(target);
    if (maxScroll <= 1) {
        return false;
    }

    const current = getScrollTop(target);
    if (deltaY > 0) {
        return current < maxScroll - 1;
    }

    if (deltaY < 0) {
        return current > 1;
    }

    return false;
}

function normalizeWheelDeltaY(event) {
    let deltaY = event.deltaY;

    if (event.deltaMode === 1) {
        deltaY *= LINE_HEIGHT_PX;
    } else if (event.deltaMode === 2) {
        deltaY *= window.innerHeight * 0.85;
    }

    return Number.isFinite(deltaY) ? deltaY : 0;
}

function resolveVerticalScrollTarget(eventTarget, deltaY) {
    let node = eventTarget instanceof Element ? eventTarget : eventTarget?.parentElement;

    while (node && node !== document.body && node !== document.documentElement) {
        if (node.hasAttribute('data-smooth-scroll-prevent')) {
            return { action: 'native', target: null };
        }

        if (
            node.tagName === 'TEXTAREA' ||
            node.tagName === 'SELECT' ||
            node.isContentEditable
        ) {
            if (canScrollVertically(node, deltaY)) {
                return { action: 'native', target: null };
            }
        }

        const style = window.getComputedStyle(node);
        const overflowY = style.overflowY;
        const isScrollContainer =
            (overflowY === 'auto' || overflowY === 'scroll' || overflowY === 'overlay') &&
            node.scrollHeight > node.clientHeight + 1;

        if (isScrollContainer) {
            if (canScrollVertically(node, deltaY) || activeScrollers.has(node)) {
                return { action: 'smooth', target: node };
            }

            if (style.overscrollBehaviorY === 'contain' || style.overscrollBehaviorY === 'none') {
                return { action: 'block', target: null };
            }
        }

        if (node.getAttribute('role') === 'dialog' && node.getAttribute('aria-modal') === 'true') {
            return { action: 'block', target: null };
        }

        node = node.parentElement;
    }

    if (document.documentElement.dataset.scrollLocked === 'true') {
        return { action: 'block', target: null };
    }

    if (!canScrollVertically(window, deltaY) && !activeScrollers.has(window)) {
        return { action: 'native', target: null };
    }

    return { action: 'smooth', target: window };
}

function ensureScrollerRunning(state) {
    if (state.rafId !== null) {
        return;
    }

    setAnimatingFlag(state.target, true);
    state.lastFrameTime = 0;

    const step = (now) => {
        if (!isWindowTarget(state.target) && !state.target.isConnected) {
            stopScroller(state);
            return;
        }

        const maxScroll = getMaxScrollTop(state.target);
        state.targetY = clamp(state.targetY, 0, maxScroll);

        const dt = state.lastFrameTime
            ? Math.min((now - state.lastFrameTime) / 1000, MAX_DELTA_TIME_SEC)
            : 1 / 60;
        state.lastFrameTime = now;

        let nextY;
        let done = false;

        if (state.mode === 'tween') {
            const elapsed = Math.max(0, now - state.tweenStartTime);
            const progress = Math.min(1, elapsed / Math.max(1, state.tweenDuration));
            const eased = 1 - Math.pow(1 - progress, 3);
            nextY = state.tweenStartY + (state.targetY - state.tweenStartY) * eased;
            done = progress >= 1;
        } else {
            const factor = 1 - Math.exp(-state.damping * dt);
            nextY = state.currentY + (state.targetY - state.currentY) * factor;
            done = Math.abs(state.targetY - nextY) < SETTLE_THRESHOLD_PX;
        }

        if (done) {
            nextY = state.targetY;
        }

        state.prevWrittenY = state.lastWrittenY;
        state.currentY = nextY;
        state.lastWrittenY = nextY;
        setScrollTopInstant(state.target, nextY);

        if (done) {
            stopScroller(state);
        } else {
            state.rafId = window.requestAnimationFrame(step);
        }
    };

    state.rafId = window.requestAnimationFrame(step);
}

function getOrCreateScroller(target) {
    let state = activeScrollers.get(target);
    if (!state) {
        const currentY = getScrollTop(target);
        state = {
            target,
            currentY,
            targetY: currentY,
            prevWrittenY: currentY,
            lastWrittenY: currentY,
            damping: DEFAULT_WHEEL_DAMPING,
            rafId: null,
            lastFrameTime: 0,
            mode: 'wheel',
            tweenStartY: currentY,
            tweenStartTime: 0,
            tweenDuration: PROGRAMMATIC_DURATION_MS,
        };
        activeScrollers.set(target, state);
    }

    return state;
}

function prefersReducedMotion() {
    return typeof window !== 'undefined' &&
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

/**
 * Smoothly scrolls window or a container to a numeric Y offset, CSS selector, or DOM element.
 */
export function smoothScrollTo(
    destination,
    {
        container = window,
        offset = DEFAULT_HEADER_OFFSET_PX,
        duration = PROGRAMMATIC_DURATION_MS,
        instant = false,
    } = {}
) {
    if (typeof window === 'undefined') {
        return;
    }

    let destinationY = 0;

    if (typeof destination === 'number') {
        destinationY = destination;
    } else {
        const element =
            typeof destination === 'string'
                ? document.querySelector(destination)
                : destination instanceof Element
                    ? destination
                    : null;

        if (!element) {
            return;
        }

        if (isWindowTarget(container)) {
            destinationY = element.getBoundingClientRect().top + getScrollTop(window) - offset;
        } else {
            const containerRect = container.getBoundingClientRect();
            const elRect = element.getBoundingClientRect();
            destinationY = elRect.top - containerRect.top + container.scrollTop - offset;
        }
    }

    const clampedY = clamp(destinationY, 0, getMaxScrollTop(container));

    if (instant || prefersReducedMotion()) {
        stopScroller(activeScrollers.get(container));
        setScrollTopInstant(container, clampedY);
        return;
    }

    const state = getOrCreateScroller(container);
    const startY = getScrollTop(container);

    if (Math.abs(clampedY - startY) < SETTLE_THRESHOLD_PX) {
        stopScroller(state);
        setScrollTopInstant(container, clampedY);
        return;
    }

    state.mode = 'tween';
    state.currentY = startY;
    state.prevWrittenY = startY;
    state.lastWrittenY = startY;
    state.tweenStartY = startY;
    state.targetY = clampedY;
    state.tweenStartTime = performance.now();
    state.tweenDuration = duration;

    ensureScrollerRunning(state);
}

/**
 * Ref-counted scroll lock for modals and mobile drawers without desktop layout shift.
 */
export function lockBodyScroll() {
    if (typeof window === 'undefined') {
        return;
    }

    bodyLockCount += 1;
    if (bodyLockCount > 1) {
        return;
    }

    stopAllSmoothScroll();

    const docEl = document.documentElement;
    const body = document.body;
    const scrollbarWidth = Math.max(0, window.innerWidth - docEl.clientWidth);

    savedBodyStyles = {
        htmlOverflow: docEl.style.overflow,
        bodyOverflow: body.style.overflow,
        bodyPaddingRight: body.style.paddingRight,
    };

    docEl.dataset.scrollLocked = 'true';
    docEl.style.overflow = 'hidden';
    body.style.overflow = 'hidden';

    if (scrollbarWidth > 0) {
        const computedPadding = parseFloat(window.getComputedStyle(body).paddingRight) || 0;
        body.style.paddingRight = `${computedPadding + scrollbarWidth}px`;
    }
}

export function unlockBodyScroll() {
    if (typeof window === 'undefined' || bodyLockCount === 0) {
        return;
    }

    bodyLockCount -= 1;
    if (bodyLockCount > 0) {
        return;
    }

    const docEl = document.documentElement;
    const body = document.body;

    delete docEl.dataset.scrollLocked;

    if (savedBodyStyles) {
        docEl.style.overflow = savedBodyStyles.htmlOverflow;
        body.style.overflow = savedBodyStyles.bodyOverflow;
        body.style.paddingRight = savedBodyStyles.bodyPaddingRight;
        savedBodyStyles = null;
    }
}

/**
 * Initializes smooth scrolling globally for desktop (inertial mouse-wheel smoothing)
 * and mobile/desktop (smooth anchors, Inertia route-swap synchronization, reduced-motion guard).
 */
export function initSmoothScroll() {
    if (typeof window === 'undefined') {
        return () => {};
    }

    if (cleanupInstance) {
        cleanupInstance();
        cleanupInstance = null;
    }

    const motionQuery = window.matchMedia?.('(prefers-reduced-motion: reduce)');
    let reducedMotion = motionQuery ? motionQuery.matches : false;
    let lastWheelTime = 0;
    let navResetTimer = null;

    const pauseCssSmoothForNavigation = () => {
        stopAllSmoothScroll();
        document.documentElement.dataset.inertiaNavigating = 'true';

        if (navResetTimer !== null) {
            window.clearTimeout(navResetTimer);
        }

        navResetTimer = window.setTimeout(() => {
            delete document.documentElement.dataset.inertiaNavigating;
            navResetTimer = null;
        }, 350);
    };

    const resumeCssSmoothAfterNavigation = () => {
        window.requestAnimationFrame(() => {
            window.requestAnimationFrame(() => {
                if (navResetTimer !== null) {
                    window.clearTimeout(navResetTimer);
                    navResetTimer = null;
                }
                delete document.documentElement.dataset.inertiaNavigating;
            });
        });
    };

    const handleMotionChange = (event) => {
        reducedMotion = event.matches;
        if (reducedMotion) {
            stopAllSmoothScroll();
        }
    };

    const handleWheel = (event) => {
        if (reducedMotion || event.defaultPrevented) {
            return;
        }

        // Preserve browser zoom (Ctrl/Meta + wheel, trackpad pinch-to-zoom)
        if (event.ctrlKey || event.metaKey) {
            return;
        }

        // Preserve horizontal wheel / Shift+wheel scrolling for wide data tables
        if (event.shiftKey || Math.abs(event.deltaX) > Math.abs(event.deltaY)) {
            return;
        }

        const deltaY = normalizeWheelDeltaY(event);
        if (deltaY === 0) {
            return;
        }

        const resolved = resolveVerticalScrollTarget(event.target, deltaY);

        if (resolved.action === 'native') {
            return;
        }

        if (resolved.action === 'block') {
            event.preventDefault();
            return;
        }

        event.preventDefault();

        const now = performance.now();
        const wheelGap = now - lastWheelTime;
        lastWheelTime = now;

        const isTrackpadStream =
            event.deltaMode === 0 &&
            Math.abs(event.deltaY) < 48 &&
            wheelGap < 45;

        const state = getOrCreateScroller(resolved.target);
        const maxScroll = getMaxScrollTop(resolved.target);

        if (state.rafId === null) {
            const current = getScrollTop(resolved.target);
            state.currentY = current;
            state.targetY = current;
            state.prevWrittenY = current;
            state.lastWrittenY = current;
        }

        state.mode = 'wheel';
        state.damping = isTrackpadStream ? TRACKPAD_WHEEL_DAMPING : DEFAULT_WHEEL_DAMPING;
        state.targetY = clamp(state.targetY + deltaY, 0, maxScroll);

        ensureScrollerRunning(state);
    };

    // Detect external scrolls (scrollbar drag, keyboard, Ctrl+F, focus) so JS never fights user input
    const handleCaptureScroll = (event) => {
        if (activeScrollers.size === 0) {
            return;
        }

        const target =
            event.target === document || event.target === document.documentElement || event.target === document.body
                ? window
                : event.target;

        const state = activeScrollers.get(target);
        if (!state || state.rafId === null) {
            return;
        }

        const actualY = getScrollTop(target);
        const minExpected = Math.min(state.prevWrittenY, state.lastWrittenY) - 4;
        const maxExpected = Math.max(state.prevWrittenY, state.lastWrittenY) + 4;

        if (actualY < minExpected || actualY > maxExpected) {
            stopScroller(state);
        }
    };

    // Immediately yield control to touch fingers or mouse scrollbar drags
    const handleTouchStart = () => {
        stopAllSmoothScroll();
    };

    const handlePointerDown = () => {
        stopAllSmoothScroll();
    };

    const handleKeyDown = (event) => {
        if (SCROLL_KEYS.has(event.key)) {
            stopAllSmoothScroll();
        }
    };

    // Smooth same-page hash anchor navigation with sticky-header compensation
    const handleAnchorClick = (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const link = event.target instanceof Element ? event.target.closest('a[href^="#"]') : null;
        if (!link) {
            return;
        }

        const href = link.getAttribute('href');
        if (!href || href === '#') {
            return;
        }

        const targetId = decodeURIComponent(href.slice(1));
        const targetEl = document.getElementById(targetId);
        if (!targetEl) {
            return;
        }

        event.preventDefault();
        smoothScrollTo(targetEl);

        if (window.location.hash !== href) {
            window.history.pushState(window.history.state, '', href);
        }
    };

    const handlePopState = () => {
        pauseCssSmoothForNavigation();
        resumeCssSmoothAfterNavigation();
    };

    window.addEventListener('wheel', handleWheel, { passive: false });
    window.addEventListener('touchstart', handleTouchStart, { passive: true });
    window.addEventListener('pointerdown', handlePointerDown, { passive: true });
    window.addEventListener('keydown', handleKeyDown, { passive: true });
    window.addEventListener('popstate', handlePopState, { passive: true });
    document.addEventListener('scroll', handleCaptureScroll, { capture: true, passive: true });
    document.addEventListener('click', handleAnchorClick);
    motionQuery?.addEventListener?.('change', handleMotionChange);

    const removeStart = router.on('start', pauseCssSmoothForNavigation);
    const removeNavigate = router.on('navigate', () => {
        pauseCssSmoothForNavigation();
        resumeCssSmoothAfterNavigation();
    });
    const removeFinish = router.on('finish', resumeCssSmoothAfterNavigation);

    cleanupInstance = () => {
        stopAllSmoothScroll();
        if (navResetTimer !== null) {
            window.clearTimeout(navResetTimer);
            navResetTimer = null;
        }
        delete document.documentElement.dataset.inertiaNavigating;

        window.removeEventListener('wheel', handleWheel);
        window.removeEventListener('touchstart', handleTouchStart);
        window.removeEventListener('pointerdown', handlePointerDown);
        window.removeEventListener('keydown', handleKeyDown);
        window.removeEventListener('popstate', handlePopState);
        document.removeEventListener('scroll', handleCaptureScroll, { capture: true });
        document.removeEventListener('click', handleAnchorClick);
        motionQuery?.removeEventListener?.('change', handleMotionChange);

        removeStart();
        removeNavigate();
        removeFinish();
    };

    return cleanupInstance;
}
