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
 *   DtUI.debug = true          log deprecation notices for legacy APIs
 *
 * Must be imported after Foundation is initialized (init-foundation.js) and
 * before footer-scripts.js runs $(document).foundation().
 */

import {
  ensureModal,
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
import { installFoundationCompat } from './foundation-compat.js';
import { initLayout } from './layout.js';
import { installTriggers, registerTriggerTarget } from './triggers.js';
import { getJQuery, resolveElement } from './util.js';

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

window.DtUI = DtUI;

registerTriggerTarget((element) =>
  isModalElement(element) ? ensureModal(element) : null,
);
registerTriggerTarget((element) =>
  isDrawerElement(element) ? ensureDrawer(element) : null,
);
installTriggers();
installFoundationCompat(getJQuery());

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
