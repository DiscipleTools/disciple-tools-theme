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
 */
export function emit(element, legacyEvent, nativeEvent, detail) {
  const $ = getJQuery();
  if ($ && legacyEvent) {
    $(element).trigger(legacyEvent);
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
