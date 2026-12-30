import { vi } from 'vitest';

// The wp-plugin-* submodules are shared with other projects, so their tests are still written for Jest
globalThis.jest = vi;
