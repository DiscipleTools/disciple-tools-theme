/**
 * Main entry point for Vite
 */

import './init-foundation.js';

// Vanilla replacements for Foundation JS plugins (must load before footer-scripts)
import './dt-ui/index.js';

import 'what-input';

// Masonry
import 'masonry-layout';

// Custom theme logic
import './footer-scripts.js';
