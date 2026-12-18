/**
 * Click delegation for Foundation-style trigger attributes:
 *
 *   data-open="id [id2]"    opens the target component(s)
 *   data-close="id [id2]"   closes the target component(s)
 *   data-close              (no value) closes the nearest enclosing component
 *   data-toggle="id [id2]"  toggles the target component(s)
 *
 * Component modules register a resolver; a trigger is only handled when a
 * registered component claims the target. Anything else is left alone, so
 * Foundation plugins that haven't been migrated yet (and Bootstrap-style
 * data-toggle values used by some plugins) keep their current behavior.
 */

const resolvers = [];

// A bare data-close stops at the nearest [data-closable]: Foundation's
// closable listener handles that one, and Reveal didn't close for it either.
// Other Foundation components (dropdowns, accordions, tabs) are not a
// boundary: the close event bubbled through them and Reveal still closed, so
// a Cancel button inside an accordion inside a modal closes the modal.
const BOUNDARY_SELECTOR = '[data-closable], [data-closeable]';

/**
 * @param {(element: Element) => ({open, close, toggle}|null)} resolve
 *   Return a controller for the element if this module owns it, else null.
 */
export function registerTriggerTarget(resolve) {
  resolvers.push(resolve);
}

function controllerFor(element) {
  for (let i = 0; i < resolvers.length; i++) {
    const controller = resolvers[i](element);
    if (controller) {
      return controller;
    }
  }
  return null;
}

function ids(value) {
  return String(value || '')
    .split(/\s+/)
    .filter(Boolean);
}

function run(action, value, trigger) {
  ids(value).forEach((id) => {
    const target = document.getElementById(id);
    const controller = target && controllerFor(target);
    if (controller && typeof controller[action] === 'function') {
      controller[action](trigger);
    }
  });
}

function closeNearest(trigger) {
  let node = trigger;
  while (node && node.nodeType === 1) {
    const controller = controllerFor(node);
    if (controller) {
      controller.close(trigger);
      return;
    }
    if (node.matches(BOUNDARY_SELECTOR)) {
      return;
    }
    node = node.parentElement;
  }
}

function onClick(event) {
  if (!event.target || typeof event.target.closest !== 'function') {
    return;
  }
  const trigger = event.target.closest(
    '[data-open], [data-close], [data-toggle]',
  );
  if (!trigger) {
    return;
  }
  if (trigger.hasAttribute('data-open')) {
    run('open', trigger.getAttribute('data-open'), trigger);
  } else if (trigger.hasAttribute('data-close')) {
    const value = trigger.getAttribute('data-close');
    if (value) {
      run('close', value, trigger);
    } else {
      closeNearest(trigger);
    }
  } else if (trigger.hasAttribute('data-toggle')) {
    run('toggle', trigger.getAttribute('data-toggle'), trigger);
  }
}

let installed = false;

export function installTriggers() {
  if (installed) {
    return;
  }
  installed = true;
  document.addEventListener('click', onClick);
}
