import '@tabler/core/dist/css/tabler.min.css';
import { bootstrap } from '@tabler/core';

import Alpine from 'alpinejs';
import { initializeCongressFollowups } from './congress-followups';
import { initializeActivityModals } from './activity-modal';

import TomSelect from 'tom-select';
import 'tom-select/dist/css/tom-select.bootstrap5.css'; // O el CSS base de tom-select

// Hacerlo disponible globalmente para los scripts inline o de Alpine

window.Alpine = Alpine;
window.bootstrap = bootstrap;
window.TomSelect = TomSelect;

Alpine.start();
initializeCongressFollowups(bootstrap.Popover);
initializeActivityModals(bootstrap.Modal);

