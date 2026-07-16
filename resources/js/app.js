import './bootstrap';
import ApexCharts from 'apexcharts';

// Expose ApexCharts for the investor portal's analytics views. Livewire 3
// bundles Alpine, so we do not register Alpine ourselves here.
window.ApexCharts = ApexCharts;
