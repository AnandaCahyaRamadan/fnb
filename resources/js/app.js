import Swal from 'sweetalert2';
import { Notyf } from 'notyf';
import 'notyf/notyf.min.css';
import flatpickr from 'flatpickr';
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
            dateFormat: 'Y-m-d',
            allowInput: true,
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

    new MutationObserver(() => initFlatpickr()).observe(document.body, {
        childList: true,
        subtree: true,
    });
});

document.addEventListener('livewire:navigated', () => {
    AOS.refreshHard();
    initFlatpickr();
});
