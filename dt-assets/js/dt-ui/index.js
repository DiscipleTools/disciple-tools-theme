/**
 * DtUI: vanilla replacements for Foundation's JavaScript plugins.
 *
 * Public API (window.DtUI):
 *
 *   DtUI.modal.open(target)    target: element, jQuery object, id or selector
 *   DtUI.modal.close(target)
 *   DtUI.modal.toggle(target)
 *   DtUI.modal.get(target)     -> Modal | null
 *   DtUI.modal.init(root?)     initialize [data-reveal] elements in root
 *   DtUI.drawer.open(target)   slide-in <dialog data-dt-drawer> (mobile nav)
 *   DtUI.drawer.close(target)
 *   DtUI.drawer.toggle(target)
 *   DtUI.drawer.get(target)    -> Drawer | null
 *
 *   DtUI.accordion.open(pane)  pane: .accordion-content or its .accordion-item
 *   DtUI.accordion.close(pane)       (element, jQuery object, id or selector)
 *   DtUI.accordion.toggle(pane)
 *   DtUI.accordion.get(el)     -> Accordion | null
 *   DtUI.accordion.init(root?) initialize [data-accordion] elements in root
 *
 *   DtUI.accordionMenu.open(menu, submenu)    open a nested <ul>
 *   DtUI.accordionMenu.close(menu, submenu)
 *   DtUI.accordionMenu.toggle(menu, submenu)
 *   DtUI.accordionMenu.get(el) / .init(root?)
 *
 *   DtUI.tabs.select(panel)        panel (id, element or jQuery object)
 *                                  inside a [data-tabs-content] container
 *   DtUI.tabs.select(tabs, panel)  or name the tabs element explicitly
 *   DtUI.tabs.get(el) / .init(root?)
 *
 *   DtUI.debug = true          log deprecation notices for legacy APIs
 *
 * Must be imported after Foundation is initialized (init-foundation.js) and
 * before footer-scripts.js runs $(document).foundation().
 */

import {
  ensureModal,
  FoundationReveal,
  getModal,
  initModals,
  isModalElement,
  Modal,
} from './modal.js';
import {
  Drawer,
  ensureDrawer,
  getDrawer,
  initDrawers,
  isDrawerElement,
} from './drawer.js';
import {
  Accordion,
  AccordionMenu,
  accordionForPane,
  ensureAccordion,
  ensureAccordionMenu,
  FoundationAccordion,
  FoundationAccordionMenu,
  getAccordion,
  getAccordionMenu,
  initAccordionMenus,
  initAccordions,
  responsiveBase,
} from './accordion.js';
import { ensureTabs, FoundationTabs, getTabs, initTabs, Tabs } from './tabs.js';
import {
  installFoundationCompat,
  registerFoundationComponent,
} from './foundation-compat.js';
import { initLayout } from './layout.js';
import { installTriggers, registerTriggerTarget } from './triggers.js';
import { getJQuery, resolveElement } from './util.js';

function initRoot(init) {
  return (root) => init(root ? resolveElement(root) || root : document);
}

/** The tabs instance for a tabs element or a panel in its container. */
function tabsForPanel(target) {
  // Panel ids are often field keys that also appear elsewhere on the page,
  // so prefer a match inside a [data-tabs-content] container.
  const inContainer =
    typeof target === 'string'
      ? document.querySelector(
          `[data-tabs-content] [id="${target.replace(/^#/, '').replace(/["\\]/g, '\\$&')}"]`,
        )
      : null;
  const element = inContainer || resolveElement(target);
  if (!element) {
    return null;
  }
  const own = ensureTabs(element);
  if (own) {
    return own;
  }
  const container = element.closest('[data-tabs-content]');
  const id = container && container.getAttribute('data-tabs-content');
  const tabsElement = id && document.getElementById(id);
  if (tabsElement) {
    return ensureTabs(tabsElement);
  }
  return null;
}

function paneAction(action) {
  return (pane) => {
    const accordion = accordionForPane(pane);
    if (accordion) {
      accordion[action](pane);
    }
    return accordion;
  };
}

function menuAction(action) {
  return (menu, submenu) => {
    const instance = ensureAccordionMenu(menu);
    if (instance) {
      instance[action](submenu);
    }
    return instance;
  };
}

function modalAction(action) {
  return (target, options) => {
    const modal = ensureModal(target, options, true);
    if (modal) {
      modal[action]();
    }
    return modal;
  };
}

const DtUI = window.DtUI || {};

DtUI.version = '0.1.0';
DtUI.Modal = Modal;
DtUI.modal = {
  open: modalAction('open'),
  close: (target) => {
    const modal = getModal(target);
    if (modal) {
      modal.close();
    }
    return modal;
  },
  toggle: modalAction('toggle'),
  get: getModal,
  init: (root) => initModals(root ? resolveElement(root) || root : document),
};

DtUI.Drawer = Drawer;
DtUI.drawer = {
  open: (target) => drawerAction(target, 'open'),
  close: (target) => drawerAction(target, 'close'),
  toggle: (target) => drawerAction(target, 'toggle'),
  get: getDrawer,
  init: (root) => initDrawers(root ? resolveElement(root) || root : document),
};

function drawerAction(target, action) {
  const drawer = ensureDrawer(target);
  if (drawer) {
    drawer[action]();
  }
  return drawer;
}

DtUI.Accordion = Accordion;
DtUI.accordion = {
  open: paneAction('down'),
  close: paneAction('up'),
  toggle: paneAction('toggle'),
  get: getAccordion,
  init: initRoot(initAccordions),
};

DtUI.AccordionMenu = AccordionMenu;
DtUI.accordionMenu = {
  open: menuAction('down'),
  close: menuAction('up'),
  toggle: menuAction('toggle'),
  get: getAccordionMenu,
  init: initRoot(initAccordionMenus),
};

DtUI.Tabs = Tabs;
DtUI.tabs = {
  select: (tabsOrPanel, panel) => {
    const tabs =
      typeof panel === 'undefined'
        ? tabsForPanel(tabsOrPanel)
        : ensureTabs(tabsOrPanel);
    if (tabs) {
      tabs.selectTab(typeof panel === 'undefined' ? tabsOrPanel : panel);
    }
    return tabs;
  },
  get: getTabs,
  init: initRoot(initTabs),
};

window.DtUI = DtUI;

registerTriggerTarget((element) =>
  isModalElement(element) ? ensureModal(element) : null,
);
registerTriggerTarget((element) =>
  isDrawerElement(element) ? ensureDrawer(element) : null,
);
installTriggers();

registerFoundationComponent({
  name: 'modal',
  api: 'DtUI.modal.open/close/toggle(el)',
  init: initModals,
  resolve: (element) => getModal(element) || ensureModal(element),
  constructors: { Reveal: FoundationReveal },
});
registerFoundationComponent({
  name: 'accordion menu',
  api: 'DtUI.accordionMenu.open/close/toggle(menu, submenu)',
  init: initAccordionMenus,
  resolve: (element) => ensureAccordionMenu(element),
  constructors: { AccordionMenu: FoundationAccordionMenu },
});
registerFoundationComponent({
  name: 'accordion',
  api: 'DtUI.accordion.open/close/toggle(pane)',
  init: initAccordions,
  resolve: (element) => ensureAccordion(element),
  constructors: { Accordion: FoundationAccordion },
});
registerFoundationComponent({
  name: 'tabs component',
  api: 'DtUI.tabs.select(panel)',
  init: initTabs,
  resolve: (element) => ensureTabs(element),
  constructors: {
    Tabs: FoundationTabs,
    // DT only uses ResponsiveAccordionTabs as a plain accordion; the shim
    // returns whichever component the element's base rule names.
    ResponsiveAccordionTabs: FoundationResponsiveAccordionTabs,
  },
});

installFoundationCompat(getJQuery());

function FoundationResponsiveAccordionTabs(element, options) {
  const el = resolveElement(element);
  if (!el) {
    return {};
  }
  return responsiveBase(el) === 'tabs'
    ? FoundationTabs(el, options)
    : FoundationAccordion(el, options);
}
FoundationResponsiveAccordionTabs.defaults = {};

// Drawers are static page markup (the mobile nav), so set them up now: this
// also sets $el.data('zfPlugin') for $('#off-canvas').foundation('open').
// The layout publishes the header heights the sticky CSS uses.
function initPage() {
  initDrawers(document);
  initLayout();
}
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initPage);
} else {
  initPage();
}

export default DtUI;
