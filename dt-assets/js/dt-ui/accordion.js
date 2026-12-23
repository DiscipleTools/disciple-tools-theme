/**
 * DtUI Accordion and AccordionMenu: drop-in replacements for Foundation's
 * Accordion and AccordionMenu plugins.
 *
 * Accordion markup (unchanged from Foundation):
 *
 *   <ul class="accordion" data-accordion data-allow-all-closed="true">
 *     <li class="accordion-item is-active" data-accordion-item>
 *       <a href="#" class="accordion-title">Title</a>
 *       <div class="accordion-content" data-tab-content>...</div>
 *     </li>
 *   </ul>
 *
 * Options (data attributes or constructor options, Foundation names):
 * slideSpeed, multiExpand, allowAllClosed.
 *
 * The open item gets .is-active and its content an inline display (as with
 * Foundation's slideDown), because Foundation's CSS hides .accordion-content.
 * Theme code reads and sets .accordion-item.is-active directly, so the class
 * names stay the same.
 *
 * AccordionMenu markup (unchanged):
 *
 *   <ul class="vertical menu accordion-menu" data-accordion-menu>
 *     <li><a href="#">Parent</a>
 *       <ul class="menu vertical nested" id="sub-menu">...</ul>
 *     </li>
 *   </ul>
 *
 * Options: slideSpeed, multiOpen (default true). Nested <ul>s get the classes
 * Foundation's Nest util added (is-accordion-submenu, is-accordion-submenu-
 * parent, ...) because Foundation's accordion-menu CSS keys off them.
 *
 * Events, fired on the accordion / menu element:
 *   Accordion:     "down.zf.accordion" / "up.zf.accordion" (jQuery, with the
 *                  content pane as argument) and "dt:accordion:down" /
 *                  "dt:accordion:up" (native, detail: { accordion, content }).
 *   AccordionMenu: "down.zf.accordionMenu" / "up.zf.accordionMenu" and
 *                  "dt:accordion-menu:down" / "dt:accordion-menu:up"
 *                  (detail: { menu, submenu }).
 */

import {
  deprecated,
  emit,
  getJQuery,
  isHidden,
  isSliding,
  listen,
  readDataOptions,
  resolveElement,
  resolveElements,
  slide,
  wrap,
} from './util.js';

export const ACCORDION_SELECTOR = '[data-accordion]';
export const ACCORDION_MENU_SELECTOR = '[data-accordion-menu]';
// Foundation's ResponsiveAccordionTabs. DT only ever configured it as an
// accordion (see docs/foundation-js-removal.md), so it becomes one.
export const RESPONSIVE_SELECTOR = '[data-responsive-accordion-tabs]';

const accordions = new WeakMap();
const menus = new WeakMap();

let uid = 0;
function uniqueId(prefix) {
  uid += 1;
  return `${prefix}-${Date.now().toString(36)}${uid}`;
}

function children(element, selector) {
  return Array.prototype.filter.call(element.children, (child) =>
    child.matches(selector),
  );
}

function setZfPlugin(instance) {
  const $ = getJQuery();
  if ($) {
    instance.$element = $(instance.element);
    // Like Foundation's Plugin constructor: only set it if not already set.
    if (!instance.$element.data('zfPlugin')) {
      instance.$element.data('zfPlugin', instance);
    }
  }
}

function clearZfPlugin(instance) {
  if (instance.$element && instance.$element.data('zfPlugin') === instance) {
    instance.$element.removeData('zfPlugin');
  }
}

function focusLink(item) {
  const link = item && item.querySelector('a');
  if (link) {
    link.focus();
  }
  return link;
}

/* ====================================================================== */
/* Accordion                                                              */
/* ====================================================================== */

export const accordionDefaults = {
  slideSpeed: 250,
  multiExpand: false,
  allowAllClosed: false,
};

export class Accordion {
  constructor(element, options) {
    const existing = accordions.get(element);
    if (existing) {
      return existing;
    }
    this.element = element;
    this.options = Object.assign(
      {},
      accordionDefaults,
      readDataOptions(element),
      options || {},
    );
    accordions.set(element, this);
    setZfPlugin(this);

    this._onClick = (event) => this._handleClick(event);
    this._onKeydown = (event) => this._handleKeydown(event);
    this._unlisten = [
      listen(element, 'click', this._onClick),
      listen(element, 'keydown', this._onKeydown),
    ];

    this._init(true);
  }

  /**
   * Set up ARIA attributes and open the items marked .is-active. Runs again
   * from reinit() when the items were replaced (modular-list.js rebuilds the
   * list filter accordion and calls new Foundation.Accordion() on it).
   */
  _init(instant) {
    this.items = children(this.element, '[data-accordion-item]');
    this.items.forEach((item) => {
      const content = this._contentOf(item);
      if (!content) {
        return;
      }
      const id = content.id || uniqueId('accordion');
      const linkId = item.id ? `${item.id}-label` : `${id}-label`;
      const link = item.querySelector('a');
      if (link) {
        link.setAttribute('aria-controls', id);
        link.id = linkId;
        link.setAttribute('aria-expanded', 'false');
      }
      content.setAttribute('role', 'region');
      content.setAttribute('aria-labelledby', linkId);
      content.setAttribute('aria-hidden', 'true');
      content.id = id;
    });

    // Like Foundation: every .is-active descendant (not just direct items),
    // so a nested, uninitialized accordion marked .is-active is opened too.
    // The list page's split-by results rely on this.
    const initial = [];
    this.element.querySelectorAll('.is-active').forEach((active) => {
      children(active, '[data-tab-content]').forEach((content) =>
        initial.push(content),
      );
    });
    if (initial.length) {
      // Foundation slid these open on page load; open them instantly instead
      // so the page doesn't animate while loading.
      this._openSingleTab(initial, instant);
    }
  }

  /** Apply new options and re-scan the items (new Foundation.Accordion()). */
  reinit(options) {
    if (options) {
      Object.assign(this.options, options);
    }
    this._init(true);
    return this;
  }

  _contentOf(item) {
    return children(item, '[data-tab-content]')[0] || null;
  }

  /** The item (direct child [data-accordion-item]) owning a title link. */
  _itemForLink(link) {
    const item = link && link.parentElement;
    if (
      item &&
      item.parentElement === this.element &&
      item.matches('[data-accordion-item]')
    ) {
      return item;
    }
    return null;
  }

  _handleClick(event) {
    const link = event.target.closest ? event.target.closest('a') : null;
    const item = this._itemForLink(link);
    const content = item && this._contentOf(item);
    if (!content) {
      return;
    }
    event.preventDefault();
    this.toggle(content);
  }

  _handleKeydown(event) {
    const link = event.target.closest ? event.target.closest('a') : null;
    const item = this._itemForLink(link);
    const content = item && this._contentOf(item);
    if (!content) {
      return;
    }
    const items = this.items.filter((el) => el.isConnected);
    const index = items.indexOf(item);
    let target = null;
    switch (event.key) {
      case 'Enter':
      case ' ':
      case 'Spacebar':
        event.preventDefault();
        this.toggle(content);
        return;
      case 'ArrowDown':
        target = item.nextElementSibling;
        break;
      case 'ArrowUp':
        target = item.previousElementSibling;
        break;
      case 'Home':
        target = items[0];
        break;
      case 'End':
        target = items[items.length - 1];
        break;
      default:
        return;
    }
    event.preventDefault();
    if (!target || index === -1) {
      return;
    }
    focusLink(target);
    const targetContent = this._contentOf(target);
    if (!this.options.multiExpand && targetContent) {
      this.down(targetContent);
    }
  }

  /**
   * Resolve a target to content panes: accepts the content pane (Foundation's
   * contract), its .accordion-item, an id/selector, or a jQuery object.
   */
  _resolve(target) {
    return resolveElements(target)
      .map((el) =>
        el.matches('[data-tab-content]') ? el : this._contentOf(el),
      )
      .filter(Boolean);
  }

  _isDisabled(contents) {
    return contents.some((content) => {
      const root = content.closest(ACCORDION_SELECTOR);
      return root && root.hasAttribute('disabled');
    });
  }

  toggle(target) {
    const contents = this._resolve(target);
    if (!contents.length) {
      return;
    }
    if (this._isDisabled(contents)) {
      console.info('Cannot toggle an accordion that is disabled.');
      return;
    }
    if (contents[0].parentElement.classList.contains('is-active')) {
      this.up(contents);
    } else {
      this.down(contents);
    }
  }

  down(target) {
    const contents = this._resolve(target);
    if (!contents.length) {
      return;
    }
    if (this._isDisabled(contents)) {
      console.info('Cannot call down on an accordion that is disabled.');
      return;
    }
    if (this.options.multiExpand) {
      this._openTab(contents);
    } else {
      this._openSingleTab(contents);
    }
  }

  up(target) {
    if (this.element.hasAttribute('disabled')) {
      console.info('Cannot call up on an accordion that is disabled.');
      return;
    }
    const contents = this._resolve(target);
    const item = contents[0] && contents[0].parentElement;
    // Don't close an item that is already closed.
    if (!item || !item.classList.contains('is-active')) {
      return;
    }
    // Don't close the last open item unless allowAllClosed.
    const othersOpen = Array.prototype.some.call(
      item.parentElement ? item.parentElement.children : [],
      (sibling) => sibling !== item && sibling.classList.contains('is-active'),
    );
    if (!this.options.allowAllClosed && !othersOpen) {
      return;
    }
    this._closeTab(contents);
  }

  // Aliases matching DtUI.modal / ResponsiveAccordionTabs naming.
  open(target) {
    this.down(target);
  }

  close(target) {
    this.up(target);
  }

  _openSingleTab(contents, instant) {
    const active = [];
    children(this.element, '.is-active').forEach((item) => {
      children(item, '[data-tab-content]').forEach((content) => {
        if (contents.indexOf(content) === -1) {
          active.push(content);
        }
      });
    });
    if (active.length) {
      this._closeTab(active, instant);
    }
    this._openTab(contents, instant);
  }

  _openTab(contents, instant) {
    contents.forEach((content) => {
      content.setAttribute('aria-hidden', 'false');
      content.parentElement.classList.add('is-active');
      this._setExpanded(content, true);
      slide(content, true, instant ? 0 : this.options.slideSpeed, () => {
        emit(
          this.element,
          'down.zf.accordion',
          'dt:accordion:down',
          { accordion: this, content: content },
          [wrap(content)],
        );
      });
    });
  }

  _closeTab(contents, instant) {
    contents.forEach((content) => {
      content.setAttribute('aria-hidden', 'true');
      content.parentElement.classList.remove('is-active');
      this._setExpanded(content, false);
      slide(content, false, instant ? 0 : this.options.slideSpeed, () => {
        emit(
          this.element,
          'up.zf.accordion',
          'dt:accordion:up',
          { accordion: this, content: content },
          [wrap(content)],
        );
      });
    });
  }

  _setExpanded(content, expanded) {
    const linkId = content.getAttribute('aria-labelledby');
    const link = linkId && document.getElementById(linkId);
    if (link) {
      link.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    }
  }

  destroy() {
    this.element.querySelectorAll('[data-tab-content]').forEach((content) => {
      content.style.display = '';
    });
    this._unlisten.forEach((off) => off());
    accordions.delete(this.element);
    clearZfPlugin(this);
  }

  // Foundation method name.
  _destroy() {
    this.destroy();
  }
}

/* ====================================================================== */
/* AccordionMenu                                                          */
/* ====================================================================== */

export const accordionMenuDefaults = {
  slideSpeed: 250,
  multiOpen: true,
};

export class AccordionMenu {
  constructor(element, options) {
    const existing = menus.get(element);
    if (existing) {
      return existing;
    }
    this.element = element;
    this.options = Object.assign(
      {},
      accordionMenuDefaults,
      readDataOptions(element),
      options || {},
    );
    menus.set(element, this);
    setZfPlugin(this);

    this._onClick = (event) => this._handleClick(event);
    this._onKeydown = (event) => this._handleKeydown(event);
    this._unlisten = [
      listen(element, 'click', this._onClick),
      listen(element, 'keydown', this._onKeydown),
    ];

    this._init();
  }

  _init() {
    const element = this.element;
    feather(element);

    element.querySelectorAll('[data-submenu]').forEach((submenu) => {
      if (!submenu.classList.contains('is-active')) {
        submenu.style.display = 'none';
      }
    });
    element.setAttribute(
      'aria-multiselectable',
      this.options.multiOpen ? 'true' : 'false',
    );

    element
      .querySelectorAll('.is-accordion-submenu-parent')
      .forEach((parent) => {
        const submenu = children(parent, '[data-submenu]')[0];
        if (!submenu) {
          return;
        }
        const linkId = parent.id || uniqueId('acc-menu-link');
        const subId = submenu.id || uniqueId('acc-menu');
        const isActive = submenu.classList.contains('is-active');
        parent.setAttribute('aria-controls', subId);
        parent.setAttribute('aria-expanded', isActive ? 'true' : 'false');
        parent.id = linkId;
        submenu.setAttribute('aria-labelledby', linkId);
        submenu.setAttribute('aria-hidden', isActive ? 'false' : 'true');
        submenu.setAttribute('role', 'group');
        submenu.id = subId;
      });

    element.querySelectorAll('.is-active').forEach((pane) => {
      this.down(pane, true);
    });
  }

  /** Re-scan the menu after its items changed. */
  reinit(options) {
    if (options) {
      Object.assign(this.options, options);
    }
    this._init();
    return this;
  }

  _submenuOf(item) {
    return item ? children(item, '[data-submenu]')[0] || null : null;
  }

  /** The menu <li> owning a direct-child link, if it's inside this menu. */
  _itemForLink(link) {
    const item = link && link.parentElement;
    if (item && item.nodeName === 'LI' && this.element.contains(item)) {
      return item;
    }
    return null;
  }

  _handleClick(event) {
    const link = event.target.closest ? event.target.closest('a') : null;
    const submenu = this._submenuOf(this._itemForLink(link));
    if (!submenu) {
      return;
    }
    event.preventDefault();
    this.toggle(submenu);
  }

  _visibleLinks() {
    return Array.prototype.filter.call(
      this.element.querySelectorAll('li > a'),
      (link) => {
        let node = link.parentElement;
        while (node && node !== this.element) {
          if (node.matches('[data-submenu]') && isHidden(node)) {
            return false;
          }
          node = node.parentElement;
        }
        return true;
      },
    );
  }

  _handleKeydown(event) {
    const link = event.target.closest ? event.target.closest('a') : null;
    const item = this._itemForLink(link);
    if (!item) {
      return;
    }
    const submenu = this._submenuOf(item);
    const links = this._visibleLinks();
    const index = links.indexOf(link);
    switch (event.key) {
      case 'Enter':
      case ' ':
      case 'Spacebar':
        if (submenu) {
          event.preventDefault();
          this.toggle(submenu);
        }
        return;
      case 'ArrowRight':
        if (submenu && isHidden(submenu)) {
          this.down(submenu);
          focusLink(submenu.querySelector('li'));
        }
        break;
      case 'ArrowLeft': {
        const parentSubmenu = item.parentElement.closest('[data-submenu]');
        if (submenu && !isHidden(submenu)) {
          this.up(submenu);
        } else if (parentSubmenu && this.element.contains(parentSubmenu)) {
          this.up(parentSubmenu);
          focusLink(parentSubmenu.parentElement);
        }
        break;
      }
      case 'ArrowDown':
        if (index !== -1 && links[index + 1]) {
          links[index + 1].focus();
        }
        break;
      case 'ArrowUp':
        if (index > 0) {
          links[index - 1].focus();
        }
        break;
      case 'Escape':
        this.hideAll();
        break;
      default:
        return;
    }
    event.preventDefault();
  }

  _resolve(target) {
    return resolveElements(target);
  }

  hideAll() {
    this.up(Array.from(this.element.querySelectorAll('[data-submenu]')));
  }

  showAll() {
    this.down(Array.from(this.element.querySelectorAll('[data-submenu]')));
  }

  toggle(target) {
    const submenus = this._resolve(target);
    if (!submenus.length || submenus.some(isSliding)) {
      return;
    }
    if (!isHidden(submenus[0])) {
      this.up(submenus);
    } else {
      this.down(submenus);
    }
  }

  /**
   * Open the submenu(s). Called by plugins as
   * $('#metrics-sidemenu').foundation('down', $('#my-menu')).
   */
  down(target, instant) {
    const submenus = this._resolve(target);
    if (!submenus.length) {
      return;
    }
    if (!this.options.multiOpen) {
      // Close active submenus outside the branch of the target(s).
      const branch = new Set();
      submenus.forEach((submenu) => {
        let node = submenu;
        while (node && node !== this.element) {
          branch.add(node);
          node = node.parentElement;
        }
        submenu
          .querySelectorAll('.is-active')
          .forEach((active) => branch.add(active));
      });
      const others = Array.prototype.filter.call(
        this.element.querySelectorAll('.is-active'),
        (active) => !branch.has(active),
      );
      if (others.length) {
        this.up(others);
      }
    }

    submenus.forEach((submenu) => {
      submenu.classList.add('is-active');
      submenu.setAttribute('aria-hidden', 'false');
      const parent = submenu.parentElement;
      if (parent && parent.classList.contains('is-accordion-submenu-parent')) {
        parent.setAttribute('aria-expanded', 'true');
      }
      slide(submenu, true, instant ? 0 : this.options.slideSpeed, () => {
        emit(
          this.element,
          'down.zf.accordionMenu',
          'dt:accordion-menu:down',
          { menu: this, submenu: submenu },
          [wrap(submenu)],
        );
      });
    });
  }

  /** Close the submenu(s) and every submenu nested in them. */
  up(target) {
    const submenus = this._resolve(target);
    submenus.forEach((submenu) => {
      const nested = Array.from(submenu.querySelectorAll('[data-submenu]'));
      nested.forEach((el) => {
        el.style.display = 'none';
      });
      [submenu].concat(nested).forEach((el) => {
        el.classList.remove('is-active');
        el.setAttribute('aria-hidden', 'true');
        const parent = el.parentElement;
        if (
          parent &&
          parent.classList.contains('is-accordion-submenu-parent')
        ) {
          parent.setAttribute('aria-expanded', 'false');
        }
      });
      slide(submenu, false, this.options.slideSpeed, () => {
        emit(
          this.element,
          'up.zf.accordionMenu',
          'dt:accordion-menu:up',
          { menu: this, submenu: submenu },
          [wrap(submenu)],
        );
      });
    });
  }

  // Aliases matching DtUI naming.
  open(target) {
    this.down(target);
  }

  close(target) {
    this.up(target);
  }

  destroy() {
    this.element.querySelectorAll('[data-submenu]').forEach((submenu) => {
      submenu.style.display = '';
    });
    this._unlisten.forEach((off) => off());
    burn(this.element);
    menus.delete(this.element);
    clearZfPlugin(this);
  }

  _destroy() {
    this.destroy();
  }
}

/**
 * Same classes and roles as Foundation's Nest.Feather(menu, 'accordion'):
 * Foundation's accordion-menu CSS (arrows, nested padding) relies on them.
 */
function feather(menu) {
  menu.setAttribute('role', 'menubar');
  menu.querySelectorAll('a').forEach((a) => a.setAttribute('role', 'menuitem'));
  menu.querySelectorAll('li').forEach((item) => {
    item.setAttribute('role', 'none');
    const sub = children(item, 'ul')[0];
    if (sub) {
      item.classList.add('is-accordion-submenu-parent');
      sub.classList.add('submenu', 'is-accordion-submenu');
      sub.setAttribute('data-submenu', '');
      sub.setAttribute('role', 'menubar');
    }
    if (item.parentElement && item.parentElement.matches('[data-submenu]')) {
      item.classList.add('is-submenu-item', 'is-accordion-submenu-item');
    }
  });
}

function burn(menu) {
  menu
    .querySelectorAll(
      ':scope > li, :scope > li > ul, .menu, .menu > li, [data-submenu] > li',
    )
    .forEach((el) => {
      el.classList.remove(
        'is-accordion-submenu',
        'is-accordion-submenu-item',
        'is-accordion-submenu-parent',
        'is-submenu-item',
        'submenu',
        'is-active',
      );
      el.removeAttribute('data-submenu');
      el.style.display = '';
    });
}

/* ====================================================================== */
/* Registry helpers                                                       */
/* ====================================================================== */

/**
 * The component a [data-responsive-accordion-tabs] element becomes: its base
 * (small-screen) rule, e.g. "accordion medium-tabs large-accordion" ->
 * "accordion". DtUI doesn't switch components per breakpoint (see
 * docs/foundation-js-removal.md, ResponsiveAccordionTabs).
 */
export function responsiveBase(element) {
  const rules = String(
    element.getAttribute('data-responsive-accordion-tabs') || '',
  )
    .split(/\s+/)
    .filter(Boolean);
  const base =
    rules.filter((rule) => rule.indexOf('-') === -1)[0] || rules[0] || '';
  return base.split('-').pop() === 'tabs' ? 'tabs' : 'accordion';
}

function responsiveIsAccordion(element) {
  return responsiveBase(element) === 'accordion';
}

export function isAccordionElement(element) {
  return Boolean(
    element &&
    element.nodeType === 1 &&
    (accordions.has(element) ||
      element.matches(ACCORDION_SELECTOR) ||
      (element.matches(RESPONSIVE_SELECTOR) && responsiveIsAccordion(element))),
  );
}

export function isAccordionMenuElement(element) {
  return Boolean(
    element &&
    element.nodeType === 1 &&
    (menus.has(element) || element.matches(ACCORDION_MENU_SELECTOR)),
  );
}

export function getAccordion(target) {
  const element = resolveElement(target);
  return element ? accordions.get(element) || null : null;
}

export function getAccordionMenu(target) {
  const element = resolveElement(target);
  return element ? menus.get(element) || null : null;
}

/**
 * Get the accordion for an element, creating it if the element has accordion
 * markup or `force` is true. Also accepts an element inside an accordion (an
 * item or content pane) and returns the enclosing accordion.
 */
export function ensureAccordion(target, options, force) {
  const element = resolveElement(target);
  if (!element) {
    return null;
  }
  const existing = accordions.get(element);
  if (existing) {
    return existing;
  }
  if (force || isAccordionElement(element)) {
    return new Accordion(element, options);
  }
  return null;
}

export function ensureAccordionMenu(target, options, force) {
  const element = resolveElement(target);
  if (!element) {
    return null;
  }
  const existing = menus.get(element);
  if (existing) {
    return existing;
  }
  if (force || isAccordionMenuElement(element)) {
    return new AccordionMenu(element, options);
  }
  return null;
}

/**
 * The accordion that owns a content pane or item, for DtUI.accordion.open(x)
 * called with a pane instead of the accordion itself.
 */
export function accordionForPane(target) {
  const element = resolveElement(target);
  if (!element) {
    return null;
  }
  const own = ensureAccordion(element);
  if (own) {
    return own;
  }
  const root = element.parentElement
    ? element.parentElement.closest(
        `${ACCORDION_SELECTOR}, ${RESPONSIVE_SELECTOR}`,
      )
    : null;
  return root ? ensureAccordion(root, null, true) : null;
}

function safeInit(element, create) {
  try {
    create(element);
  } catch (error) {
    console.error('[DtUI] Could not initialize', element, error);
  }
}

function eachMatch(roots, selector, callback) {
  const list = roots ? [].concat(roots) : [document];
  list.forEach((root) => {
    if (!root) {
      return;
    }
    if (root.nodeType === 1 && root.matches(selector)) {
      callback(root);
    }
    if (typeof root.querySelectorAll === 'function') {
      root.querySelectorAll(selector).forEach(callback);
    }
  });
}

/**
 * Initialize every accordion in the given root(s), like Foundation's reflow:
 * existing instances are left alone and one broken element doesn't stop the
 * rest.
 */
export function initAccordions(roots) {
  eachMatch(roots, `${ACCORDION_SELECTOR}, ${RESPONSIVE_SELECTOR}`, (el) => {
    if (isAccordionElement(el)) {
      safeInit(el, (node) => ensureAccordion(node));
    }
  });
}

export function initAccordionMenus(roots) {
  eachMatch(roots, ACCORDION_MENU_SELECTOR, (el) =>
    safeInit(el, (node) => ensureAccordionMenu(node)),
  );
}

/**
 * Legacy constructors exposed as window.Foundation.Accordion /
 * .AccordionMenu / .ResponsiveAccordionTabs. `new Foundation.Accordion($el,
 * options)` returns the element's DtUI instance; on an existing instance it
 * applies the options and re-scans the items (the theme's list page rebuilds
 * its filter accordion this way).
 */
export function FoundationAccordion(element, options) {
  deprecated(
    'Foundation.Accordion',
    'new Foundation.Accordion() is deprecated; use DtUI.accordion.init(el) or just add data-accordion.',
  );
  const el = resolveElement(element);
  if (!el) {
    return {};
  }
  if (!el.hasAttribute('data-accordion')) {
    el.setAttribute('data-accordion', '');
  }
  const existing = accordions.get(el);
  return existing
    ? existing.reinit(options)
    : ensureAccordion(el, options, true);
}
FoundationAccordion.defaults = accordionDefaults;

export function FoundationAccordionMenu(element, options) {
  deprecated(
    'Foundation.AccordionMenu',
    'new Foundation.AccordionMenu() is deprecated; use DtUI.accordionMenu.init(el) or just add data-accordion-menu.',
  );
  const el = resolveElement(element);
  if (!el) {
    return {};
  }
  if (!el.hasAttribute('data-accordion-menu')) {
    el.setAttribute('data-accordion-menu', '');
  }
  const existing = menus.get(el);
  return existing
    ? existing.reinit(options)
    : ensureAccordionMenu(el, options, true);
}
FoundationAccordionMenu.defaults = accordionMenuDefaults;
