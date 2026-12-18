/**
 * Foundation compatibility bridge.
 *
 * Keeps the legacy Foundation JS API working for components DtUI has taken
 * over, while delegating everything else to the real Foundation (until each
 * plugin is migrated):
 *
 *   $(document).foundation()          also initializes DtUI components
 *                                     (modals, accordions, accordion menus,
 *                                     tabs) in the collection
 *   $('#modal').foundation('open')     routed to the DtUI instance
 *   $('#menu').foundation('down', $s)  (any method of the instance)
 *   new Foundation.Reveal($el)         returns the DtUI instance (also
 *                                     .Accordion, .AccordionMenu, .Tabs,
 *                                     .ResponsiveAccordionTabs)
 *   Foundation.Reveal.defaults         DtUI defaults (same for the others)
 *
 * Each component registers itself with registerFoundationComponent(). Once
 * Foundation's JS is removed entirely, this file keeps providing a minimal
 * window.Foundation / $.fn.foundation so older plugins don't throw.
 */

import { deprecated } from './util.js';

const components = [];

/**
 * @param {Object} component
 * @param {string} component.name        label for messages, e.g. 'modal'
 * @param {string} component.api         replacement API named in deprecation
 *                                       notices, e.g. 'DtUI.modal.open(el)'
 * @param {(roots: Array) => void} component.init
 *   initialize the component's markup inside roots ($(root).foundation())
 * @param {(element: Element) => Object|null} component.resolve
 *   return the element's instance (creating it from markup if needed), or
 *   null if the element isn't this component
 * @param {Object<string, Function>} [component.constructors]
 *   legacy constructors to expose on window.Foundation, by name
 */
export function registerFoundationComponent(component) {
  components.push(component);
  if (component.constructors) {
    window.Foundation = window.Foundation || {};
    Object.keys(component.constructors).forEach((name) => {
      window.Foundation[name] = component.constructors[name];
    });
  }
}

function scopeRoots($collection) {
  return $collection
    .toArray()
    .map((node) => (node === window ? document : node));
}

function resolveInstance(element) {
  for (let i = 0; i < components.length; i++) {
    const instance = components[i].resolve(element);
    if (instance) {
      return { component: components[i], instance: instance };
    }
  }
  return null;
}

export function installFoundationCompat($) {
  window.Foundation = window.Foundation || {};

  if (!$ || !$.fn) {
    return;
  }

  const original = $.fn.foundation;

  $.fn.foundation = function foundation(method) {
    if (typeof method === 'undefined') {
      const roots = scopeRoots(this);
      components.forEach((component) => component.init(roots));
      return typeof original === 'function'
        ? original.apply(this, arguments)
        : this;
    }

    if (typeof method === 'string') {
      const args = Array.prototype.slice.call(arguments, 1);
      let handled = false;

      this.each(function () {
        const match = resolveInstance(this);
        if (!match) {
          return;
        }
        handled = true;
        const { component, instance } = match;
        deprecated(
          `foundation:${component.name}:${method}`,
          `$(el).foundation('${method}') is deprecated for ${component.name}s; use ${component.api}.`,
        );
        if (typeof instance[method] === 'function') {
          instance[method].apply(instance, args);
        } else {
          console.warn(
            `[DtUI] ${component.name} has no method "${method}".`,
            this,
          );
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
