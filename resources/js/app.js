import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

// Core registers shared Alpine components/stores (e.g. the toast bus) here.
import '../../modules/Core/resources/js/app.js';
// A module registers its own Alpine components the same way, imported
// explicitly here — there's no glob/auto-discovery mechanism.
import '../../modules/Entry/resources/js/app.js';
import '../../modules/FuelVolume/resources/js/app.js';
import '../../modules/Employee/resources/js/app.js';
import '../../modules/WorkHours/resources/js/app.js';

Alpine.plugin(collapse);

window.Alpine = Alpine;

Alpine.start();
