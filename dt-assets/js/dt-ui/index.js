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
import { installFoundationCompat } from './foundation-compat.js';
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

window.DtUI = DtUI;

registerTriggerTarget((element) =>
  isModalElement(element) ? ensureModal(element) : null,
);
installTriggers();
installFoundationCompat(getJQuery());

export default DtUI;
