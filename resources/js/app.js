import '@fontsource-variable/plus-jakarta-sans';
import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

// Chart.js hanya dimuat di halaman yang memang punya grafik.
if (document.querySelector('canvas[data-chart]')) {
    import('./charts.js');
}
