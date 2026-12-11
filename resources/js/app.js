import './bootstrap';

import '@fontsource-variable/plus-jakarta-sans';
import '@fontsource/hind-siliguri/400.css';
import '@fontsource/hind-siliguri/500.css';
import '@fontsource/hind-siliguri/600.css';
import '@fontsource/hind-siliguri/700.css';

import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import collapse from '@alpinejs/collapse';

// Area scripts register their Alpine.data() components on the 'alpine:init' event.
import './areas/public';
import './areas/student';
import './areas/quiz';
import './areas/payment';
import './areas/admin';

Alpine.plugin(focus);
Alpine.plugin(collapse);

window.Alpine = Alpine;
Alpine.start();
