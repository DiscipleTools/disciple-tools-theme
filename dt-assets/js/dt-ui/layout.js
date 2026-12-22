/**
 * DtUI layout: publishes the heights of the page header as CSS custom
 * properties on <html>, so CSS can place things relative to it:
 *
 *   --dt-header-height     header.header (top nav plus anything hooked into
 *                          dt_nav_add_before / dt_nav_add_after). The list
 *                          page actions bar and the settings side nav stick
 *                          below it.
 *   --dt-title-bar-height  the small-screen title bar. The mobile nav
 *                          drawer's header matches it.
 *
 * Heights are kept current with a ResizeObserver (window resize as a
 * fallback), so plugins that add to the header, wrapping nav items and
 * breakpoint changes are all covered.
 */

function trackHeight(element, property) {
  const root = document.documentElement;
  const update = () => {
    root.style.setProperty(
      property,
      `${element.getBoundingClientRect().height}px`,
    );
  };
  update();
  if (typeof window.ResizeObserver === 'function') {
    new window.ResizeObserver(update).observe(element);
  } else {
    window.addEventListener('resize', update);
  }
}

export function initLayout() {
  const header = document.querySelector('.dt-page-content > header.header');
  if (header) {
    trackHeight(header, '--dt-header-height');
  }
  const titleBar = document.querySelector(
    '.dt-page-content > header.header .title-bar',
  );
  if (titleBar) {
    trackHeight(titleBar, '--dt-title-bar-height');
  }
}
