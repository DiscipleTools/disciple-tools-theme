/**
 * DtUI Drawer: a slide-in panel built on a native <dialog>. Replaces
 * Foundation OffCanvas for the mobile navigation.
 *
 *   <dialog id="my-drawer" class="dt-drawer" data-dt-drawer aria-label="Menu">
 *     <div class="dt-drawer__panel">
 *       <button type="button" data-close aria-label="Close">&times;</button>
 *       ...
 *     </div>
 *   </dialog>
 *   <button data-open="my-drawer">Menu</button>
 *
 * Opened with showModal(): the drawer is in the top layer, the page behind is
 * inert, focus is trapped and Escape closes it, all natively. Unlike modals,
 * nothing appends popups to <body> from inside a drawer, so the top layer is
 * safe here.
 *
 * Clicking the backdrop closes it. data-close-media="(min-width: 40em)"
 * closes it when the media query starts matching (e.g. rotating a tablet
 * into the desktop layout, where the drawer's trigger is hidden).
 *
 * Legacy API: $el.data('zfPlugin') is set, so $('#id').foundation('open'),
 * ('close') and ('toggle') keep working through Foundation's dispatcher.
 *
 * Events (native, bubbling): dt:drawer:open, dt:drawer:closed.
 */

import { emit, getJQuery, resolveElement } from './util.js';

const instances = new WeakMap();

export const DRAWER_SELECTOR = '[data-dt-drawer]';

const OPEN_CLASS = 'is-open';
const HTML_OPEN_CLASS = 'dt-drawer-open';
// Fallback if transitionend never fires (no transition, display change, ...).
const CLOSE_FALLBACK_MS = 400;

function prefersReducedMotion() {
  return (
    typeof window.matchMedia === 'function' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches
  );
}

export class Drawer {
  constructor(element) {
    const existing = instances.get(element);
    if (existing) {
      return existing;
    }
    if (element.tagName !== 'DIALOG') {
      throw new Error('[DtUI] A drawer must be a <dialog> element.');
    }

    this.element = element;
    this.panel = element.querySelector('.dt-drawer__panel') || element;
    this.anchor = null;
    this._closeTimer = null;

    this._onCancel = (event) => {
      // Escape: animate out instead of closing instantly.
      event.preventDefault();
      this.close();
    };
    this._onClick = (event) => {
      // Clicks on the ::backdrop are dispatched to the <dialog> itself;
      // clicks inside the panel have a descendant as their target.
      if (event.target === this.element) {
        this.close();
      }
    };
    this._onNativeClose = () => this._afterClose();

    element.addEventListener('cancel', this._onCancel);
    element.addEventListener('click', this._onClick);
    element.addEventListener('close', this._onNativeClose);

    const media = element.getAttribute('data-close-media');
    if (media && typeof window.matchMedia === 'function') {
      this._mql = window.matchMedia(media);
      this._onMediaChange = () => {
        if (this._mql.matches) {
          this.close(true);
        }
      };
      if (typeof this._mql.addEventListener === 'function') {
        this._mql.addEventListener('change', this._onMediaChange);
      } else if (typeof this._mql.addListener === 'function') {
        this._mql.addListener(this._onMediaChange);
      }
    }

    instances.set(element, this);

    const $ = getJQuery();
    if ($) {
      // Foundation API compatibility: $('#id').foundation('open'|'close').
      $(element).data('zfPlugin', this);
    }
  }

  get isOpen() {
    return this.element.open;
  }

  open() {
    if (this._closing) {
      // Reopened during the slide-out: cancel the close and slide back in.
      this._cancelClose();
      this.element.classList.add(OPEN_CLASS);
      return;
    }
    if (this.element.open) {
      return;
    }
    clearTimeout(this._closeTimer);
    this.anchor = document.activeElement;
    this.element.showModal();
    document.documentElement.classList.add(HTML_OPEN_CLASS);
    this._setExpanded(true);
    // Next frame, so the panel starts off-screen and the transition runs.
    window.requestAnimationFrame(() => {
      this.element.classList.add(OPEN_CLASS);
    });
    emit(this.element, null, 'dt:drawer:open', { drawer: this });
  }

  /**
   * @param {boolean} [immediate] pass true to skip the slide-out animation.
   *   Only a literal true counts: trigger handlers call close(triggerElement).
   */
  close(immediate) {
    if (!this.element.open || this._closing) {
      return;
    }
    this.element.classList.remove(OPEN_CLASS);
    if (immediate === true || prefersReducedMotion()) {
      this.element.close();
      return;
    }
    this._closing = true;
    const finish = () => {
      this._cancelClose();
      if (this.element.open) {
        this.element.close();
      }
    };
    this._onTransitionEnd = (event) => {
      if (event.target === this.panel) {
        finish();
      }
    };
    this.panel.addEventListener('transitionend', this._onTransitionEnd);
    this._closeTimer = setTimeout(finish, CLOSE_FALLBACK_MS);
  }

  _cancelClose() {
    clearTimeout(this._closeTimer);
    if (this._onTransitionEnd) {
      this.panel.removeEventListener('transitionend', this._onTransitionEnd);
      this._onTransitionEnd = null;
    }
    this._closing = false;
  }

  toggle() {
    if (this.element.open) {
      this.close();
    } else {
      this.open();
    }
  }

  // Runs for every close, including ones the browser does itself
  // (<form method="dialog">, close watcher).
  _afterClose() {
    // The close event is dispatched asynchronously. If the drawer was opened
    // again in the meantime, this close is stale: leave the open state alone.
    if (this.element.open) {
      return;
    }
    this.element.classList.remove(OPEN_CLASS);
    this._cancelClose();
    document.documentElement.classList.remove(HTML_OPEN_CLASS);
    this._setExpanded(false);
    const anchor = this.anchor;
    this.anchor = null;
    if (
      anchor &&
      anchor.isConnected &&
      anchor !== document.activeElement &&
      typeof anchor.focus === 'function'
    ) {
      anchor.focus({ preventScroll: true });
    }
    emit(this.element, null, 'dt:drawer:closed', { drawer: this });
  }

  _setExpanded(expanded) {
    if (!this.element.id) {
      return;
    }
    document
      .querySelectorAll(
        `[data-open="${cssEscape(this.element.id)}"], [data-toggle="${cssEscape(this.element.id)}"]`,
      )
      .forEach((trigger) => {
        trigger.setAttribute('aria-expanded', expanded ? 'true' : 'false');
      });
  }

  destroy() {
    this.element.removeEventListener('cancel', this._onCancel);
    this.element.removeEventListener('click', this._onClick);
    this.element.removeEventListener('close', this._onNativeClose);
    // Clean up right away: the close event fires asynchronously, after its
    // listener is gone, so _afterClose would otherwise never run and leave
    // the page scroll-locked.
    if (this.element.open) {
      this._cancelClose();
      this.element.close();
      this._afterClose();
    }
    if (this._mql) {
      if (typeof this._mql.removeEventListener === 'function') {
        this._mql.removeEventListener('change', this._onMediaChange);
      } else if (typeof this._mql.removeListener === 'function') {
        this._mql.removeListener(this._onMediaChange);
      }
    }
    instances.delete(this.element);
    const $ = getJQuery();
    if ($) {
      $(this.element).removeData('zfPlugin');
    }
  }
}

function cssEscape(value) {
  if (window.CSS && typeof window.CSS.escape === 'function') {
    return window.CSS.escape(value);
  }
  return String(value).replace(/["\\]/g, '\\$&');
}

export function getDrawer(target) {
  const element = resolveElement(target);
  return element ? instances.get(element) || null : null;
}

export function isDrawerElement(element) {
  return Boolean(
    element &&
    element.nodeType === 1 &&
    (instances.has(element) || element.matches(DRAWER_SELECTOR)),
  );
}

export function ensureDrawer(target) {
  const element = resolveElement(target);
  if (!element) {
    return null;
  }
  return (
    instances.get(element) ||
    (element.matches(DRAWER_SELECTOR) ? new Drawer(element) : null)
  );
}

/**
 * Initialize every [data-dt-drawer] in the given root (default: document).
 * Errors are logged per element so one bad drawer can't stop the page.
 */
export function initDrawers(root) {
  const scope = root || document;
  if (typeof scope.querySelectorAll !== 'function') {
    return;
  }
  scope.querySelectorAll(DRAWER_SELECTOR).forEach((element) => {
    try {
      ensureDrawer(element);
    } catch (error) {
      console.error('[DtUI] Could not initialize drawer', element, error);
    }
  });
}
