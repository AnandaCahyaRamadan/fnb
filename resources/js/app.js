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

document.addEventListener('DOMContentLoaded', () => {
    AOS.init({ duration: 700, easing: 'ease-out-cubic', once: true, offset: 60 });
});

document.addEventListener('livewire:navigated', () => {
    AOS.refreshHard();
});
