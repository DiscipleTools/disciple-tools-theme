/**
 * DtUI Tabs: a drop-in replacement for Foundation's Tabs plugin.
 *
 * Markup (unchanged from Foundation):
 *
 *   <ul class="tabs" data-tabs id="my-tabs">
 *     <li class="tabs-title is-active"><a href="#panel1">One</a></li>
 *     <li class="tabs-title"><a data-tabs-target="panel2" href="#panel2">Two</a></li>
 *   </ul>
 *   <div class="tabs-content" data-tabs-content="my-tabs">
 *     <div class="tabs-panel is-active" id="panel1">...</div>
 *     <div class="tabs-panel" id="panel2">...</div>
 *   </div>
 *
 * Options (data attributes or constructor options, Foundation names):
 * activeCollapse, wrapOnKeys, linkClass, linkActiveClass, panelClass,
 * panelActiveClass.
 *
 * Panels are only looked up inside the matching [data-tabs-content]
 * container(s). Foundation opened panels from there too, but closed them (and
 * set their ARIA attributes) with a page-wide id lookup, which hit the wrong
 * element when a panel id such as a field key was also used elsewhere on the
 * page. Tabs without a [data-tabs-content] container (the dispatcher's
 * #assign-role-tabs) just switch the active title.
 *
 * Events, fired on the tabs element:
 *   "change.zf.tabs" (jQuery, handler gets ($tab, $panel)) and
 *   "dt:tabs:change" (native, detail: { tabs, tab, panel });
 *   "collapse.zf.tabs" / "dt:tabs:collapse" with activeCollapse.
 */

import { responsiveBase, RESPONSIVE_SELECTOR } from './accordion.js';
import {
  deprecated,
  emit,
  getJQuery,
  listen,
  readDataOptions,
  resolveElement,
  wrap,
} from './util.js';

export const TABS_SELECTOR = '[data-tabs]';

const instances = new WeakMap();

export const tabsDefaults = {
  activeCollapse: false,
  wrapOnKeys: true,
  linkClass: 'tabs-title',
  linkActiveClass: 'is-active',
  panelClass: 'tabs-panel',
  panelActiveClass: 'is-active',
};

function cssEscape(value) {
  if (window.CSS && typeof window.CSS.escape === 'function') {
    return window.CSS.escape(value);
  }
  return String(value).replace(/["\\]/g, '\\$&');
}

export class Tabs {
  constructor(element, options) {
    const existing = instances.get(element);
    if (existing) {
      return existing;
    }
    this.element = element;
    this.options = Object.assign(
      {},
      tabsDefaults,
      readDataOptions(element),
      options || {},
    );
    instances.set(element, this);

    const $ = getJQuery();
    if ($) {
      this.$element = $(element);
      if (!this.$element.data('zfPlugin')) {
        this.$element.data('zfPlugin', this);
      }
    }

    this._onClick = (event) => this._handleClick(event);
    this._onKeydown = (event) => this._handleKeydown(event);
    this._unlisten = [
      listen(element, 'click', this._onClick),
      listen(element, 'keydown', this._onKeydown),
    ];

    this._init();
  }

  _init() {
    this.element.setAttribute('role', 'tablist');
    this._titles().forEach((title) => {
      const link = title.querySelector('a');
      if (!link) {
        return;
      }
      const isActive = title.classList.contains(this.options.linkActiveClass);
      const hash = this._hashOf(link);
      const linkId = link.id || `${hash}-label`;

      title.setAttribute('role', 'presentation');
      link.setAttribute('role', 'tab');
      link.setAttribute('aria-controls', hash);
      link.setAttribute('aria-selected', isActive ? 'true' : 'false');
      link.id = linkId;
      link.setAttribute('tabindex', isActive ? '0' : '-1');

      const panel = this._panelFor(hash);
      if (panel) {
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', linkId);
        if (!isActive) {
          panel.setAttribute('aria-hidden', 'true');
        }
      }
    });
  }

  /** Re-scan the tab titles after markup changed. */
  reinit(options) {
    if (options) {
      Object.assign(this.options, options);
    }
    this._init();
    return this;
  }

  _titles() {
    return Array.prototype.slice.call(
      this.element.querySelectorAll(`.${this.options.linkClass}`),
    );
  }

  _hashOf(link) {
    return (
      link.getAttribute('data-tabs-target') || (link.hash || '').slice(1) || ''
    );
  }

  _linkOf(title) {
    return title.querySelector('[role="tab"]') || title.querySelector('a');
  }

  _contentContainers() {
    if (!this.element.id) {
      return [];
    }
    return Array.prototype.slice.call(
      document.querySelectorAll(
        `[data-tabs-content="${cssEscape(this.element.id)}"]`,
      ),
    );
  }

  _panelFor(hash) {
    if (!hash) {
      return null;
    }
    const containers = this._contentContainers();
    for (let i = 0; i < containers.length; i++) {
      const panel = containers[i].querySelector(`#${cssEscape(hash)}`);
      if (panel) {
        return panel;
      }
    }
    return null;
  }

  _titleFromEvent(event) {
    const title =
      event.target && event.target.closest
        ? event.target.closest(`.${this.options.linkClass}`)
        : null;
    return title && this.element.contains(title) ? title : null;
  }

  _handleClick(event) {
    const title = this._titleFromEvent(event);
    if (!title) {
      return;
    }
    event.preventDefault();
    this._handleTabChange(title);
  }

  _handleKeydown(event) {
    const title = this._titleFromEvent(event);
    if (!title || event.key === 'Tab') {
      return;
    }
    const siblings = title.parentElement
      ? Array.prototype.filter.call(
          title.parentElement.children,
          (el) => el.nodeName === 'LI',
        )
      : [title];
    const index = siblings.indexOf(title);
    const last = siblings.length - 1;
    let target = null;
    switch (event.key) {
      case 'Enter':
      case ' ':
      case 'Spacebar':
        target = title;
        break;
      case 'ArrowRight':
      case 'ArrowDown':
        target =
          index === last
            ? this.options.wrapOnKeys
              ? siblings[0]
              : title
            : siblings[index + 1];
        break;
      case 'ArrowLeft':
      case 'ArrowUp':
        target =
          index === 0
            ? this.options.wrapOnKeys
              ? siblings[last]
              : title
            : siblings[index - 1];
        break;
      default:
        return;
    }
    event.preventDefault();
    const link = target && this._linkOf(target);
    if (link) {
      link.focus();
    }
    if (target) {
      this._handleTabChange(target);
    }
  }

  _activeTitles() {
    return this._titles().filter((title) =>
      title.classList.contains(this.options.linkActiveClass),
    );
  }

  _handleTabChange(title) {
    if (title.classList.contains(this.options.linkActiveClass)) {
      if (this.options.activeCollapse) {
        this._collapse();
      }
      return;
    }
    const link = this._linkOf(title);
    if (!link) {
      return;
    }
    const panel = this._panelFor(this._hashOf(link));

    this._activeTitles().forEach((old) => this._collapseTab(old));
    this._openTab(title);

    emit(
      this.element,
      'change.zf.tabs',
      'dt:tabs:change',
      { tabs: this, tab: title, panel: panel },
      [wrap(title), wrap(panel)],
    );
  }

  _openTab(title) {
    const link = this._linkOf(title);
    title.classList.add(this.options.linkActiveClass);
    if (!link) {
      return;
    }
    link.setAttribute('aria-selected', 'true');
    link.setAttribute('tabindex', '0');
    const panel = this._panelFor(this._hashOf(link));
    if (panel) {
      panel.classList.add(this.options.panelActiveClass);
      panel.removeAttribute('aria-hidden');
    }
  }

  _collapseTab(title) {
    title.classList.remove(this.options.linkActiveClass);
    const link = this._linkOf(title);
    if (!link) {
      return;
    }
    link.setAttribute('aria-selected', 'false');
    link.setAttribute('tabindex', '-1');
    const panel = this._panelFor(
      link.getAttribute('aria-controls') || this._hashOf(link),
    );
    if (panel) {
      panel.classList.remove(this.options.panelActiveClass);
      panel.setAttribute('aria-hidden', 'true');
    }
  }

  _collapse() {
    const active = this._activeTitles();
    if (!active.length) {
      return;
    }
    active.forEach((title) => this._collapseTab(title));
    emit(
      this.element,
      'collapse.zf.tabs',
      'dt:tabs:collapse',
      { tabs: this, tab: active[0] },
      [wrap(active)],
    );
  }

  /**
   * Select a tab by its panel: a panel id ("panel2" or "#panel2"), the panel
   * element, or a jQuery object (Foundation's selectTab contract).
   */
  selectTab(target) {
    let id = '';
    if (typeof target === 'string') {
      id = target.replace(/^#/, '');
    } else {
      const element = resolveElement(target);
      id = element ? element.id : '';
    }
    if (!id) {
      return;
    }
    const title = this._titles().filter((candidate) => {
      const link = candidate.querySelector(
        `[href$="#${cssEscape(id)}"], [data-tabs-target="${cssEscape(id)}"]`,
      );
      return Boolean(link);
    })[0];
    if (title) {
      this._handleTabChange(title);
    }
  }

  // Alias matching DtUI / ResponsiveAccordionTabs naming.
  open(target) {
    this.selectTab(target);
  }

  destroy() {
    this._unlisten.forEach((off) => off());
    instances.delete(this.element);
    if (this.$element && this.$element.data('zfPlugin') === this) {
      this.$element.removeData('zfPlugin');
    }
  }

  _destroy() {
    this.destroy();
  }
}

/* ---------- registry helpers ---------- */

export function isTabsElement(element) {
  return Boolean(
    element &&
    element.nodeType === 1 &&
    (instances.has(element) ||
      element.matches(TABS_SELECTOR) ||
      (element.matches(RESPONSIVE_SELECTOR) &&
        responsiveBase(element) === 'tabs')),
  );
}

export function getTabs(target) {
  const element = resolveElement(target);
  return element ? instances.get(element) || null : null;
}

export function ensureTabs(target, options, force) {
  const element = resolveElement(target);
  if (!element) {
    return null;
  }
  const existing = instances.get(element);
  if (existing) {
    return existing;
  }
  if (force || isTabsElement(element)) {
    return new Tabs(element, options);
  }
  return null;
}

/**
 * Initialize every [data-tabs] element in the given root(s). Existing
 * instances are left alone; one broken element doesn't stop the rest.
 */
export function initTabs(roots) {
  const list = roots ? [].concat(roots) : [document];
  const selector = `${TABS_SELECTOR}, ${RESPONSIVE_SELECTOR}`;
  const init = (element) => {
    if (!isTabsElement(element)) {
      return;
    }
    try {
      ensureTabs(element);
    } catch (error) {
      console.error('[DtUI] Could not initialize tabs', element, error);
    }
  };
  list.forEach((root) => {
    if (!root) {
      return;
    }
    if (root.nodeType === 1 && root.matches(selector)) {
      init(root);
    }
    if (typeof root.querySelectorAll === 'function') {
      root.querySelectorAll(selector).forEach(init);
    }
  });
}

/**
 * Legacy constructor exposed as window.Foundation.Tabs. Returns the element's
 * DtUI instance (re-scanning its titles if it already existed).
 */
export function FoundationTabs(element, options) {
  deprecated(
    'Foundation.Tabs',
    'new Foundation.Tabs() is deprecated; use DtUI.tabs.init(el) or just add data-tabs.',
  );
  const el = resolveElement(element);
  if (!el) {
    return {};
  }
  if (!el.hasAttribute('data-tabs')) {
    el.setAttribute('data-tabs', '');
  }
  const existing = instances.get(el);
  return existing ? existing.reinit(options) : ensureTabs(el, options, true);
}
FoundationTabs.defaults = tabsDefaults;
