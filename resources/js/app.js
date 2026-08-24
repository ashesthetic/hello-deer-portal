import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

// Core registers shared Alpine components/stores (e.g. the toast bus) here.
import '../../modules/Core/resources/js/app.js';

Alpine.plugin(collapse);

window.Alpine = Alpine;

Alpine.start();
