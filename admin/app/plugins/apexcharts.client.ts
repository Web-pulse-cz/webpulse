import VueApexCharts from 'vue3-apexcharts';
import { defineNuxtPlugin } from '#app';

export default defineNuxtPlugin((nuxtApp) => {
  // Grafy jinak kreslí Helveticou/Arialem – sjednotit s písmem adminu.
  (window as unknown as { Apex?: Record<string, unknown> }).Apex = {
    chart: { fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif' },
  };
  nuxtApp.vueApp.use(VueApexCharts);
});
