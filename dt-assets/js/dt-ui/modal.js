/**
 * DtUI Modal: a drop-in replacement for Foundation Reveal.
 *
 * Works with existing Reveal markup:
 *
 *   <div class="reveal" id="my-modal" data-reveal>
 *     ...
 *     <button class="close-button" data-close type="button">&times;</button>
 *   </div>
 *   <button data-open="my-modal">Open</button>
 *
 * The .reveal element is moved into a <dialog class="reveal-overlay"> at the
 * end of <body> (Foundation also moved it into an overlay div), so Foundation's
 * reveal/overlay CSS keeps applying unchanged.
 *
 * Supported options (data attributes or constructor options), matching
 * Foundation names: closeOnClick, closeOnEsc, multipleOpened, vOffset,
 * hOffset, fullScreen, overlay, resetOnClose, appendTo. New: nativeModal.
 *
 * nativeModal (default false) opens with dialog.showModal() (top layer,
 * inert background, native focus trapping). It stays off by default because
 * widgets that append popups to <body> (daterangepicker, genmap popover,
 * plugin widgets) would be rendered under the modal and made inert.
 *
 * Why not the <dt-modal> web component? It needs different (slot-based)
 * markup, always uses showModal(), has no Foundation API compatibility and
 * isn't loaded on magic-link pages. See docs/foundation-js-removal.md
 * ("Why a <dialog> wrapper instead of the <dt-modal> web component").
 *
 * Events: jQuery "open.zf.reveal" / "closed.zf.reveal" (legacy) and native
 * "dt:modal:open" / "dt:modal:closed", all fired on the .reveal element and
 * bubbling.
 */

import {
  deprecated,
  emit,
  findFocusable,
  getJQuery,
  readDataOptions,
  resolveElement,
} from './util.js';

const instances = new WeakMap();
const openStack = [];
let keydownBound = false;
let resizeBound = false;

export const MODAL_SELECTOR = '[data-reveal]';

export const defaults = {
  // Foundation's default is true; Disciple.Tools has always set it to false.
  closeOnClick: false,
  closeOnEsc: true,
  multipleOpened: false,
  vOffset: 'auto',
  hOffset: 'auto',
  fullScreen: false,
  overlay: true,
  resetOnClose: false,
  appendTo: 'body',
  nativeModal: false,
};

export class Modal {
  constructor(element, options) {
    const existing = instances.get(element);
    if (existing) {
      return existing;
    }

    this.element = element;
    this.options = Object.assign(
      {},
      defaults,
      readDataOptions(element),
      options || {},
    );
    this.id = element.id;
    this.isActive = false;
    this.activeAnchor = null;

    if (this.options.fullScreen || element.classList.contains('full')) {
      this.options.fullScreen = true;
      this.options.overlay = false;
    }

    this._build();
    this._bind();

    instances.set(element, this);

    const $ = getJQuery();
    if ($) {
      // Foundation API compatibility: $el.data('zfPlugin') and this.$element.
      this.$element = $(element);
      this.$element.data('zfPlugin', this);
    }
  }

  _build() {
    const element = this.element;
    const container =
      resolveElement(this.options.appendTo) ||
      document.body ||
      element.parentNode;

    const dialog = document.createElement('dialog');
    dialog.className = 'reveal-overlay dt-modal-overlay';
    if (!this.options.overlay) {
      dialog.classList.add('dt-modal-overlay--bare');
      element.classList.add('without-overlay');
    }
    if (element.classList.contains('fast')) {
      dialog.classList.add('fast');
    } else if (element.classList.contains('slow')) {
      dialog.classList.add('slow');
    }
    container.appendChild(dialog);
    dialog.appendChild(element);
    this.overlay = dialog;

    element.setAttribute('role', 'dialog');
    element.setAttribute('aria-hidden', 'true');

    if (this.id) {
      const id = cssEscape(this.id);
      document
        .querySelectorAll(`[data-open="${id}"], [data-toggle="${id}"]`)
        .forEach((anchor) => {
          anchor.setAttribute('aria-controls', this.id);
          anchor.setAttribute('aria-haspopup', 'dialog');
        });
    }
  }

  _bind() {
    this._onOverlayClick = (event) => {
      if (event.target === this.overlay && this.options.closeOnClick) {
        this.close();
      }
    };
    this._onCancel = (event) => {
      // Native Escape handling (nativeModal only).
      event.preventDefault();
      if (this.options.closeOnEsc) {
        this.close();
      }
    };
    this._onDialogClose = () => {
      // The browser closed the dialog without going through close(): a
      // <form method="dialog"> submit, or Chrome's close watcher on a
      // nativeModal. Run the bookkeeping, unless the modal has since been
      // reopened (the close event from our own close() arrives async).
      if (this.isActive && !this.overlay.open) {
        this.close();
      }
    };
    // overlay: false has no overlay to click, so (like Foundation) a click
    // anywhere outside the modal closes it when closeOnClick is set.
    this._onOutsideClick = (event) => {
      const target = event.target;
      if (
        !target ||
        !target.isConnected ||
        target === this.element ||
        this.element.contains(target)
      ) {
        return;
      }
      this.close();
    };
    this.overlay.addEventListener('click', this._onOverlayClick);
    this.overlay.addEventListener('cancel', this._onCancel);
    this.overlay.addEventListener('close', this._onDialogClose);
  }

  open() {
    if (this.isActive) {
      return;
    }
    if (!this.element.isConnected) {
      return;
    }
    // The .reveal may have been moved out of our overlay by other code.
    if (this.element.parentNode !== this.overlay) {
      this.overlay.appendChild(this.element);
    }
    if (!this.overlay.isConnected) {
      document.body.appendChild(this.overlay);
    }

    if (!this.options.multipleOpened) {
      openStack.slice().forEach((modal) => {
        if (modal !== this) {
          modal.close();
        }
      });
    }

    const isFirst = openStack.length === 0;
    if (isFirst) {
      disableScroll();
    }

    this.activeAnchor = document.activeElement;
    this.isActive = true;
    openStack.push(this);

    // show()/showModal() focus the first focusable control unless something
    // has autofocus. Point it at the container so typeaheads, date pickers
    // and dt-* fields don't open (and fire requests) on every open. Focusing
    // the container also matches Foundation and avoids popping the
    // on-screen keyboard on mobile.
    this.element.setAttribute('tabindex', '-1');
    this.element.setAttribute('autofocus', '');

    this.isNative = Boolean(this.options.nativeModal && this.options.overlay);
    if (this.isNative) {
      this.overlay.showModal();
    } else {
      this.overlay.show();
    }
    // Like Foundation's $overlay.show() / $element.show(): inline display so
    // the modal shows even where the theme CSS isn't loaded, and overrides
    // inline style="display:none" in markup. Must happen before
    // _updatePosition() measures the height.
    this.overlay.style.display = 'block';
    this.element.style.display = 'block';
    this.element.scrollTop = 0;
    this._updatePosition();

    this.element.setAttribute('aria-hidden', 'false');
    this.element.focus({ preventScroll: true });
    this.element.removeAttribute('autofocus');

    if (
      !this.options.overlay &&
      this.options.closeOnClick &&
      !this.options.fullScreen
    ) {
      // Deferred so the click that opened the modal doesn't close it.
      this._outsideClickTimer = setTimeout(() => {
        document.addEventListener('click', this._onOutsideClick);
      }, 0);
    }

    addGlobalClasses();
    bindGlobalListeners();

    emit(this.element, 'open.zf.reveal', 'dt:modal:open', { modal: this });
  }

  close() {
    if (!this.isActive) {
      return false;
    }
    this.isActive = false;
    const index = openStack.indexOf(this);
    if (index !== -1) {
      openStack.splice(index, 1);
    }

    clearTimeout(this._outsideClickTimer);
    document.removeEventListener('click', this._onOutsideClick);

    const scrollTop = parseInt(document.documentElement.style.top, 10);
    if (this.overlay.open) {
      this.overlay.close();
    }
    // Like Foundation's $element.hide(), so :visible checks keep working.
    this.overlay.style.display = '';
    this.element.style.display = 'none';
    this.element.setAttribute('aria-hidden', 'true');

    if (openStack.length === 0) {
      removeGlobalClasses();
      enableScroll(scrollTop);
    }

    if (this.options.resetOnClose) {
      // Foundation behavior: reset content (e.g. stop embedded video).
      // Note this drops event handlers bound inside the modal.
      this.element.innerHTML = this.element.innerHTML; // eslint-disable-line no-self-assign
    }

    const anchor = this.activeAnchor;
    this.activeAnchor = null;
    if (anchor && anchor.isConnected && typeof anchor.focus === 'function') {
      anchor.focus({ preventScroll: true });
    }

    // Fired last, as Foundation did: a handler that opens another modal,
    // reopens this one or moves focus isn't undone by the reset or the focus
    // restore above.
    emit(this.element, 'closed.zf.reveal', 'dt:modal:closed', { modal: this });
    return true;
  }

  toggle() {
    if (this.isActive) {
      this.close();
    } else {
      this.open();
    }
  }

  destroy() {
    this.close();
    this.overlay.removeEventListener('click', this._onOverlayClick);
    this.overlay.removeEventListener('cancel', this._onCancel);
    this.overlay.removeEventListener('close', this._onDialogClose);
    if (this.overlay.parentNode) {
      this.overlay.parentNode.insertBefore(this.element, this.overlay);
      this.overlay.remove();
    }
    this.element.classList.remove('without-overlay');
    instances.delete(this.element);
    if (this.$element) {
      this.$element.removeData('zfPlugin');
    }
  }

  // Foundation method name.
  _destroy() {
    this.destroy();
  }

  _updatePosition() {
    const element = this.element;
    const height = element.offsetHeight;
    const outerHeight = window.innerHeight;
    let top = null;

    if (this.options.vOffset === 'auto') {
      top =
        height > outerHeight
          ? parseInt(Math.min(100, outerHeight / 10), 10)
          : parseInt((outerHeight - height) / 4, 10);
    } else if (this.options.vOffset !== null && this.options.vOffset !== '') {
      top = parseInt(this.options.vOffset, 10);
    }
    if (top !== null && !isNaN(top)) {
      element.style.top = `${top}px`;
    }

    if (!this.options.overlay || this.options.hOffset !== 'auto') {
      const left =
        this.options.hOffset === 'auto'
          ? parseInt((window.innerWidth - element.offsetWidth) / 2, 10)
          : parseInt(this.options.hOffset, 10);
      element.style.left = `${left}px`;
      element.style.margin = '0px';
    }
  }
}

/* ---------- page-level state shared by all open modals ---------- */

function documentIsScrollable() {
  return document.documentElement.scrollHeight > window.innerHeight;
}

// Same technique as Foundation: html is position:fixed while a modal is open
// (via .is-reveal-open CSS), offset by the scroll position to avoid a jump.
function disableScroll() {
  if (documentIsScrollable()) {
    document.documentElement.style.top = `${-window.scrollY}px`;
  }
}

function enableScroll(scrollTop) {
  const html = document.documentElement;
  if (html.style.top) {
    html.style.top = '';
    if (!isNaN(scrollTop)) {
      window.scrollTo(window.scrollX, -scrollTop);
    }
  }
}

function addGlobalClasses() {
  const html = document.documentElement;
  html.classList.toggle('zf-has-scroll', documentIsScrollable());
  html.classList.add('is-reveal-open');
}

function removeGlobalClasses() {
  const html = document.documentElement;
  html.classList.remove('is-reveal-open');
  html.classList.remove('zf-has-scroll');
}

function topModal() {
  return openStack[openStack.length - 1] || null;
}

function bindGlobalListeners() {
  if (!keydownBound) {
    keydownBound = true;
    document.addEventListener('keydown', onKeydown);
  }
  if (!resizeBound) {
    resizeBound = true;
    window.addEventListener('resize', () => {
      openStack.forEach((modal) => modal._updatePosition());
    });
  }
}

function onKeydown(event) {
  const modal = topModal();
  if (!modal || modal.isNative) {
    // Native modal dialogs handle Escape (via "cancel") and focus themselves.
    return;
  }
  if (isFromForeignDialog(event)) {
    // Another open <dialog> (e.g. a web component's <dt-modal>, opened from
    // inside this modal) owns the key; let it close itself and leave ours open.
    return;
  }
  if (event.key === 'Escape') {
    if (modal.options.closeOnEsc) {
      event.preventDefault();
      modal.close();
    }
    return;
  }
  if (event.key === 'Tab') {
    trapFocus(modal.element, event);
  }
}

/**
 * True when the event comes from inside an open <dialog> that DtUI doesn't
 * manage. composedPath() is used so dialogs inside shadow roots are found.
 */
function isFromForeignDialog(event) {
  const path = event.composedPath ? event.composedPath() : [];
  return path.some(
    (node) =>
      node.tagName === 'DIALOG' &&
      node.open &&
      !node.classList.contains('dt-modal-overlay'),
  );
}

function trapFocus(container, event) {
  const focusable = findFocusable(container);
  if (focusable.length === 0) {
    event.preventDefault();
    container.focus({ preventScroll: true });
    return;
  }
  const first = focusable[0];
  const last = focusable[focusable.length - 1];
  const active = document.activeElement;
  if (!container.contains(active)) {
    // Allow focus to move into body-appended popups (e.g. daterangepicker)
    // that belong to the modal; only pull focus back if it escaped entirely.
    return;
  }
  if (event.shiftKey && (active === first || active === container)) {
    event.preventDefault();
    last.focus();
  } else if (!event.shiftKey && active === last) {
    event.preventDefault();
    first.focus();
  }
}

/* ---------- registry helpers ---------- */

export function getModal(target) {
  const element = resolveElement(target);
  return element ? instances.get(element) || null : null;
}

export function isModalElement(element) {
  return Boolean(
    element &&
    element.nodeType === 1 &&
    (instances.has(element) || element.matches(MODAL_SELECTOR)),
  );
}

/**
 * Get the modal for an element, creating it if the element has Reveal markup
 * ([data-reveal]) or if `force` is true.
 */
export function ensureModal(target, options, force) {
  const element = resolveElement(target);
  if (!element) {
    return null;
  }
  const existing = instances.get(element);
  if (existing) {
    return existing;
  }
  if (force || element.matches(MODAL_SELECTOR)) {
    return new Modal(element, options);
  }
  return null;
}

/**
 * Initialize every [data-reveal] element inside the given root(s)
 * (equivalent to Foundation's reflow for Reveal).
 */
export function initModals(roots) {
  const list = roots ? [].concat(roots) : [document];
  list.forEach((root) => {
    if (!root) {
      return;
    }
    if (root.nodeType === 1 && root.matches(MODAL_SELECTOR)) {
      safeEnsureModal(root);
    }
    if (typeof root.querySelectorAll === 'function') {
      root.querySelectorAll(MODAL_SELECTOR).forEach(safeEnsureModal);
    }
  });
  cleanupOrphanOverlays();
}

// Like Foundation's reflow: one broken modal is logged and skipped, so it
// can't stop the rest of $(document).foundation() (other modals, Tabs,
// Dropdowns, OffCanvas, ...).
function safeEnsureModal(element) {
  try {
    ensureModal(element);
  } catch (error) {
    console.error('[DtUI] Could not initialize modal', element, error);
  }
}

function cssEscape(value) {
  if (window.CSS && typeof window.CSS.escape === 'function') {
    return window.CSS.escape(value);
  }
  return String(value).replace(/["\\]/g, '\\$&');
}

// Code that removes a .reveal and re-appends fresh markup (dt-storage.js does
// this) leaves our empty overlay behind; remove those.
function cleanupOrphanOverlays() {
  document.querySelectorAll('dialog.dt-modal-overlay').forEach((dialog) => {
    if (!dialog.firstElementChild && !dialog.open) {
      dialog.remove();
    }
  });
}

/**
 * Legacy constructor exposed as window.Foundation.Reveal, so existing calls to
 * `new Foundation.Reveal($el)` and `Foundation.Reveal.defaults.x = y` keep
 * working. Returns the (possibly existing) Modal instance.
 */
export function FoundationReveal(element, options) {
  deprecated(
    'Foundation.Reveal',
    'new Foundation.Reveal() is deprecated; use DtUI.modal.init(el) or just add data-reveal.',
  );
  return ensureModal(element, options, true) || {};
}
FoundationReveal.defaults = defaults;
