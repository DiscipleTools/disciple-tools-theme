/**
 * Shared helpers for the DtUI layer.
 *
 * DtUI replaces Foundation's JavaScript plugins with small vanilla modules
 * while keeping Foundation's markup (data-reveal, data-open, data-close, ...)
 * and jQuery API ($el.foundation('open')) working for plugins that rely on it.
 */

const warned = new Set();

function isDebug() {
  try {
    return (
      Boolean(window.DtUI && window.DtUI.debug) ||
      window.localStorage.getItem('dtUiDebug') === '1'
    );
  } catch (e) {
    return false;
  }
}

/**
 * Log a one-time deprecation notice for a legacy Foundation API.
 * Silent unless debugging is enabled (window.DtUI.debug = true or
 * localStorage.dtUiDebug = '1') so production consoles stay quiet while the
 * theme itself still uses the legacy APIs.
 */
export function deprecated(key, message) {
  if (warned.has(key) || !isDebug()) {
    return;
  }
  warned.add(key);
  console.warn(`[DtUI] ${message}`);
}

export function getJQuery() {
  return window.jQuery || null;
}

/**
 * Resolve an element from an Element, a jQuery object, an id, or a selector.
 */
export function resolveElement(target) {
  if (!target) {
    return null;
  }
  if (target.jquery) {
    return target[0] || null;
  }
  if (target.nodeType === 1) {
    return target;
  }
  if (typeof target === 'string') {
    return (
      document.getElementById(target.replace(/^#/, '')) || safeQuery(target)
    );
  }
  return null;
}

function safeQuery(selector) {
  try {
    return document.querySelector(selector);
  } catch (e) {
    return null;
  }
}

/**
 * Read data-* options the same way Foundation does ($el.data()), so values
 * keep identical semantics: "true"/"false" become booleans, numeric strings
 * become numbers, and an empty attribute stays "" (falsy).
 */
export function readDataOptions(element) {
  return Object.assign(
    {},
    readDataAttributes(element),
    parseDataOptions(element.getAttribute('data-options')),
  );
}

/**
 * Parse data-options="closeOnEsc:false; multipleOpened:true;" the way
 * Foundation.reflow does: split on ";" then ":", trim, and convert
 * "true"/"false"/numbers. These override the single data-* attributes.
 */
export function parseDataOptions(value) {
  const options = {};
  if (!value) {
    return options;
  }
  String(value)
    .split(';')
    .forEach((pair) => {
      const parts = pair.split(':').map((part) => part.trim());
      if (parts[0]) {
        options[parts[0]] = parseOptionValue(parts[1]);
      }
    });
  return options;
}

function parseOptionValue(str) {
  if (str === 'true') {
    return true;
  }
  if (str === 'false') {
    return false;
  }
  if (!isNaN(str * 1)) {
    return parseFloat(str);
  }
  return str;
}

function readDataAttributes(element) {
  const $ = getJQuery();
  if ($) {
    const data = Object.assign({}, $(element).data());
    delete data.options;
    delete data.zfPlugin;
    return data;
  }
  const options = {};
  Object.keys(element.dataset).forEach((key) => {
    if (key === 'options') {
      return;
    }
    const value = element.dataset[key];
    if (value === 'true') {
      options[key] = true;
    } else if (value === 'false') {
      options[key] = false;
    } else if (value === 'null') {
      options[key] = null;
    } else if (value !== '' && String(Number(value)) === value) {
      options[key] = Number(value);
    } else {
      options[key] = value;
    }
  });
  return options;
}

/**
 * Fire both the legacy jQuery event (e.g. "open.zf.reveal") and the new
 * native CustomEvent (e.g. "dt:modal:open"). Both bubble.
 *
 * legacyArgs are passed as extra handler arguments to the jQuery event, the
 * way Foundation did (e.g. change.zf.tabs handlers receive ($tab, $panel)).
 */
export function emit(element, legacyEvent, nativeEvent, detail, legacyArgs) {
  const $ = getJQuery();
  if ($ && legacyEvent) {
    $(element).trigger(legacyEvent, legacyArgs);
  }
  if (nativeEvent) {
    element.dispatchEvent(
      new CustomEvent(nativeEvent, { bubbles: true, detail: detail || {} }),
    );
  }
}

const FOCUSABLE = [
  'a[href]',
  'area[href]',
  'button:not([disabled])',
  'input:not([disabled]):not([type="hidden"])',
  'select:not([disabled])',
  'textarea:not([disabled])',
  'iframe',
  'object',
  'embed',
  '[contenteditable]',
  '[tabindex]:not([tabindex="-1"])',
].join(',');

export function findFocusable(container) {
  return Array.prototype.filter.call(
    container.querySelectorAll(FOCUSABLE),
    (el) => el.offsetWidth > 0 || el.offsetHeight > 0,
  );
}

/**
 * Wrap elements in a jQuery object for legacy event arguments (or return the
 * plain array when jQuery isn't loaded).
 */
export function wrap(elements) {
  const $ = getJQuery();
  const list = [].concat(elements || []).filter(Boolean);
  return $ ? $(list) : list;
}

/**
 * Resolve a list of elements from an Element, a jQuery object, an array, an
 * id, or a selector (all matches).
 */
export function resolveElements(target) {
  if (!target) {
    return [];
  }
  if (target.jquery || Array.isArray(target)) {
    return Array.prototype.filter.call(target, (el) => el && el.nodeType === 1);
  }
  if (target.nodeType === 1) {
    return [target];
  }
  if (typeof target === 'string') {
    const byId = document.getElementById(target.replace(/^#/, ''));
    if (byId) {
      return [byId];
    }
    try {
      return Array.prototype.slice.call(document.querySelectorAll(target));
    } catch (e) {
      return [];
    }
  }
  return [];
}

/**
 * Listen for an event on an element. Uses jQuery when it's loaded, because
 * jQuery's .trigger('click') / .click() on an <a> runs jQuery handlers but
 * never dispatches a native click event, and theme and plugin code opens
 * accordions and tabs that way ($('#tabs a').click()). Returns a function
 * that removes the listener.
 */
export function listen(element, type, handler) {
  const $ = getJQuery();
  if ($) {
    const namespaced = `${type}.dtui`;
    $(element).on(namespaced, handler);
    return () => $(element).off(namespaced, handler);
  }
  element.addEventListener(type, handler);
  return () => element.removeEventListener(type, handler);
}

/* ---------- slide animations (replacing jQuery slideDown / slideUp) ---------- */

const slides = new WeakMap();
const defaultDisplays = {};

function defaultDisplay(element) {
  const tag = element.nodeName;
  if (!defaultDisplays[tag]) {
    const probe = document.createElement(tag);
    document.body.appendChild(probe);
    const display = window.getComputedStyle(probe).display;
    probe.remove();
    defaultDisplays[tag] = !display || display === 'none' ? 'block' : display;
  }
  return defaultDisplays[tag];
}

/**
 * Show an element the way jQuery's .show() does: drop an inline
 * display:none, and if a stylesheet still hides it (.accordion-content has
 * display: none in Foundation's CSS), use the element's default display.
 */
export function showElement(element) {
  if (element.style.display === 'none') {
    element.style.display = '';
  }
  if (window.getComputedStyle(element).display === 'none') {
    element.style.display = defaultDisplay(element);
  }
}

export function isHidden(element) {
  return window.getComputedStyle(element).display === 'none';
}

export function isSliding(element) {
  return slides.has(element);
}

/**
 * Jump an in-progress slide to its end state and run its callback (like
 * jQuery's .finish()).
 */
export function finishSlide(element) {
  const slide = slides.get(element);
  if (slide) {
    slide.finish();
  }
}

const SLIDE_PROPS = [
  'height',
  'paddingTop',
  'paddingBottom',
  'marginTop',
  'marginBottom',
];

function prefersReducedMotion() {
  return Boolean(
    window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches,
  );
}

/**
 * Slide an element open (show = true) or closed, like jQuery's slideDown /
 * slideUp: animates height, vertical padding and margins, then leaves the
 * element with an inline display (block or none) so Foundation's CSS
 * (.accordion-content { display: none }) and `:visible` checks keep working.
 * `done` always runs, also when there's nothing to animate.
 */
export function slide(element, show, duration, done) {
  finishSlide(element);

  const wasHidden = isHidden(element);
  if (show) {
    showElement(element);
  }

  const complete = () => {
    if (!show) {
      element.style.display = 'none';
    }
    if (done) {
      done();
    }
  };

  const animate =
    duration > 0 &&
    element.isConnected &&
    typeof element.animate === 'function' &&
    wasHidden === show &&
    !prefersReducedMotion();

  if (!animate) {
    complete();
    return;
  }

  const style = window.getComputedStyle(element);
  const open = {};
  const closed = {};
  SLIDE_PROPS.forEach((prop) => {
    open[prop] = style[prop];
    closed[prop] = '0px';
  });

  const previousOverflow = element.style.overflow;
  element.style.overflow = 'hidden';
  const animation = element.animate(show ? [closed, open] : [open, closed], {
    duration: duration,
    easing: 'ease-in-out',
  });

  let finished = false;
  const finish = () => {
    if (finished) {
      return;
    }
    finished = true;
    slides.delete(element);
    animation.onfinish = null;
    animation.cancel();
    element.style.overflow = previousOverflow;
    complete();
  };
  slides.set(element, { finish: finish });
  animation.onfinish = finish;
}
