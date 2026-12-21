import { Foundation } from 'foundation-sites/js/foundation.core';
import { Accordion } from 'foundation-sites/js/foundation.accordion';
import { AccordionMenu } from 'foundation-sites/js/foundation.accordionMenu';
import { Drilldown } from 'foundation-sites/js/foundation.drilldown';
import { Dropdown } from 'foundation-sites/js/foundation.dropdown';
import { DropdownMenu } from 'foundation-sites/js/foundation.dropdownMenu';
import { Equalizer } from 'foundation-sites/js/foundation.equalizer';
import { Magellan } from 'foundation-sites/js/foundation.magellan';
import { OffCanvas } from 'foundation-sites/js/foundation.offcanvas';
import { Tabs } from 'foundation-sites/js/foundation.tabs';
import { ResponsiveAccordionTabs } from 'foundation-sites/js/foundation.responsiveAccordionTabs';
import { ResponsiveMenu } from 'foundation-sites/js/foundation.responsiveMenu';
import { SmoothScroll } from 'foundation-sites/js/foundation.smoothScroll';
import { Sticky } from 'foundation-sites/js/foundation.sticky';
import { Toggler } from 'foundation-sites/js/foundation.toggler';

import { Box } from 'foundation-sites/js/foundation.util.box';
import { Keyboard } from 'foundation-sites/js/foundation.util.keyboard';
import { MediaQuery } from 'foundation-sites/js/foundation.util.mediaQuery';
import { Nest } from 'foundation-sites/js/foundation.util.nest';
import { Triggers } from 'foundation-sites/js/foundation.util.triggers';
import { Touch } from 'foundation-sites/js/foundation.util.touch';

const DEPRECATION_DOCS_URL =
  'https://github.com/DiscipleTools/disciple-tools-theme/blob/develop/docs/foundation-js-removal.md';
const deprecationWarned = {};

// One console warning per plugin per page, naming the first element using it.
function warnDeprecatedPlugin(plugin, element, attribute, replacement) {
  if (deprecationWarned[plugin]) {
    return;
  }
  deprecationWarned[plugin] = true;
  const subject = element.id ? `#${element.id} uses` : 'This page uses';
  console.warn(
    `Disciple.Tools: ${subject} Foundation ${plugin} (${attribute}), which is deprecated and will be removed in a future theme release. ` +
      `${replacement} See ${DEPRECATION_DOCS_URL}`,
    element,
  );
}

/*
 * Deprecated plugins. The theme itself no longer uses OffCanvas (its mobile
 * nav is DtUI.drawer) or Sticky (CSS position: sticky). They stay registered
 * only because some plugins' magic link pages, which load this bundle, still
 * use them: data-off-canvas in streams, reporting-app, saturation-map and
 * prayer-list; data-sticky in prayer-list. Each logs one console warning per
 * page, so plugin authors notice, and will be removed along with Foundation
 * JS.
 */
class DeprecatedOffCanvas extends OffCanvas {
  _init() {
    warnDeprecatedPlugin(
      'OffCanvas',
      this.$element[0],
      'data-off-canvas',
      'Use a <dialog data-dt-drawer> (DtUI.drawer) or plain links instead.',
    );
    super._init();
  }
}

class DeprecatedSticky extends Sticky {
  _init() {
    warnDeprecatedPlugin(
      'Sticky',
      this.$element[0],
      'data-sticky',
      'Use CSS position: sticky instead (it needs no overflow: hidden wrapper, such as .off-canvas-wrapper, around it).',
    );
    super._init();
  }
}

// Register plugins
Foundation.plugin(Accordion, 'Accordion');
Foundation.plugin(AccordionMenu, 'AccordionMenu');
Foundation.plugin(Drilldown, 'Drilldown');
Foundation.plugin(Dropdown, 'Dropdown');
Foundation.plugin(DropdownMenu, 'DropdownMenu');
Foundation.plugin(Equalizer, 'Equalizer');
Foundation.plugin(Magellan, 'Magellan');
// Deprecated: the theme's mobile nav is DtUI.drawer (dt-assets/parts/nav-mobile.php).
// Registered only for plugins that still use data-off-canvas (see above).
Foundation.plugin(DeprecatedOffCanvas, 'OffCanvas');
Foundation.plugin(Tabs, 'Tabs');
Foundation.plugin(ResponsiveAccordionTabs, 'ResponsiveAccordionTabs');
Foundation.plugin(ResponsiveMenu, 'ResponsiveMenu');
// Reveal is replaced by DtUI.modal (dt-assets/js/dt-ui), which also provides
// window.Foundation.Reveal for backward compatibility.
Foundation.plugin(SmoothScroll, 'SmoothScroll');
// Deprecated: the theme uses CSS position: sticky (dt-assets/scss/_dt-ui-layout.scss).
// Registered only for plugins that still use data-sticky (see above).
Foundation.plugin(DeprecatedSticky, 'Sticky');
Foundation.plugin(Toggler, 'Toggler');

// Manual utility registration if needed (usually handled by plugins)
Foundation.Box = Box;
Foundation.Keyboard = Keyboard;
Foundation.MediaQuery = MediaQuery;
Foundation.Nest = Nest;
Foundation.Triggers = Triggers;
Foundation.Touch = Touch;

window.Foundation = Foundation;

// Register jQuery plugin
Foundation.addToJquery();
