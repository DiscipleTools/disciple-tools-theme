/**
 * Foundation compatibility bridge.
 *
 * Keeps the legacy Foundation JS API working for components DtUI has taken
 * over, while delegating everything else to the real Foundation (until each
 * plugin is migrated):
 *
 *   $(document).foundation()          also initializes [data-reveal] modals
 *   $('#modal').foundation('open')     routed to the DtUI Modal
 *   new Foundation.Reveal($el)         returns a DtUI Modal
 *   Foundation.Reveal.defaults         DtUI modal defaults
 *
 * Once Foundation's JS is removed entirely, this file keeps providing a
 * minimal window.Foundation / $.fn.foundation so older plugins don't throw.
 */

import {
  FoundationReveal,
  ensureModal,
  getModal,
  initModals,
} from './modal.js';
import { deprecated } from './util.js';

function scopeRoots($collection) {
  return $collection
    .toArray()
    .map((node) => (node === window ? document : node));
}

export function installFoundationCompat($) {
  window.Foundation = window.Foundation || {};
  window.Foundation.Reveal = FoundationReveal;

  if (!$ || !$.fn) {
    return;
  }

  const original = $.fn.foundation;

  $.fn.foundation = function foundation(method) {
    if (typeof method === 'undefined') {
      initModals(scopeRoots(this));
      return typeof original === 'function'
        ? original.apply(this, arguments)
        : this;
    }

    if (typeof method === 'string') {
      const args = Array.prototype.slice.call(arguments, 1);
      let handled = false;

      this.each(function () {
        const modal = getModal(this) || ensureModal(this);
        if (!modal) {
          return;
        }
        handled = true;
        deprecated(
          `foundation:${method}`,
          `$(el).foundation('${method}') is deprecated for modals; use DtUI.modal.open/close/toggle(el).`,
        );
        if (typeof modal[method] === 'function') {
          modal[method].apply(modal, args);
        } else {
          console.warn(`[DtUI] Modal has no method "${method}".`);
        }
      });

      if (handled) {
        return this;
      }
    }

    if (typeof original === 'function') {
      return original.apply(this, arguments);
    }
    return this;
  };
}
