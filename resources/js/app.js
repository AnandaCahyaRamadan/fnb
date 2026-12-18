import Swal from 'sweetalert2';
import { Notyf } from 'notyf';
import 'notyf/notyf.min.css';
import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';
import 'flatpickr/dist/flatpickr.min.css';
import AOS from 'aos';
import 'aos/dist/aos.css';

window.Swal = Swal;
window.Notyf = Notyf;
window.flatpickr = flatpickr;
window.AOS = AOS;

const initFlatpickr = () => {
    document.querySelectorAll('input[type="date"]').forEach((el) => {
        if (el._flatpickr) return;
        flatpickr(el, {
            locale: Indonesian,
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd F Y',
            allowInput: true,
            disableMobile: true,
            onChange: () => {
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            },
        });
    });
};

document.addEventListener('DOMContentLoaded', () => {
    AOS.init({ duration: 700, easing: 'ease-out-cubic', once: true, offset: 60 });
    initFlatpickr();
});

document.addEventListener('livewire:navigated', () => {
    AOS.refreshHard();
    initFlatpickr();
});

document.addEventListener('livewire:init', () => {
    if (window.Livewire && Livewire.hook) {
        Livewire.hook('commit', ({ succeed }) => {
            succeed(() => setTimeout(initFlatpickr, 80));
        });
    }
});
