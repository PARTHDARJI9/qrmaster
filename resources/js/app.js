import './bootstrap';
import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';
import { createIcons, icons } from 'lucide';

window.bootstrap = bootstrap;
window.Chart = Chart;
window.lucide = { createIcons, icons };

document.addEventListener('DOMContentLoaded', () => {
    // Auto-initialize Lucide Icons
    try {
        createIcons({ icons });
    } catch (e) {
        // Fallback gracefully
    }

    // Auto-initialize Bootstrap Tooltips
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipTriggerList.forEach((el) => new bootstrap.Tooltip(el));

    // Auto-initialize Bootstrap Popovers
    const popoverTriggerList = document.querySelectorAll('[data-bs-toggle="popover"]');
    popoverTriggerList.forEach((el) => new bootstrap.Popover(el));

    // Mobile Sidebar Drawer Toggle
    const sidebar = document.getElementById('ls-sidebar');
    const backdrop = document.getElementById('ls-sidebar-backdrop');
    const toggleButtons = document.querySelectorAll('[data-ls-toggle="sidebar"]');

    if (sidebar && backdrop) {
        toggleButtons.forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                sidebar.classList.toggle('show');
                backdrop.classList.toggle('show');
            });
        });

        backdrop.addEventListener('click', () => {
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
        });
    }
});
