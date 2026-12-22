import Swal from 'sweetalert2';
import { Notyf } from 'notyf';
import 'notyf/notyf.min.css';
import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';
import 'flatpickr/dist/flatpickr.min.css';
import AOS from 'aos';
import 'aos/dist/aos.css';
import $ from 'jquery';
import select2 from 'select2';
import 'select2/dist/css/select2.min.css';

window.$ = window.jQuery = $;
select2($);
window.Swal = Swal;
window.Notyf = Notyf;
window.flatpickr = flatpickr;
window.AOS = AOS;

const initSelect2 = () => {
    document.querySelectorAll('main select:not(.dt-size):not([data-no-select2])').forEach((el) => {
        const $el = $(el);
        if ($el.hasClass('select2-hidden-accessible')) return;
        const modalParent = el.closest('.fixed');
        $el.select2({
            width: el.classList.contains('w-full') ? '100%' : 'resolve',
            dropdownParent: modalParent ? $(modalParent) : $(document.body),
            language: {
                noResults: () => 'Data tidak ditemukan',
                searching: () => 'Mencari...',
            },
        });
        $el.on('select2:select select2:clear', () => {
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
};

const initFlatpickr = () => {
    document.querySelectorAll('input[type="date"], input.flatpickr-input').forEach((el) => {
        if (el.classList.contains('flatpickr-input') && el.type !== 'hidden' && !el._flatpickr) {
            return;
        }
        let preservedDate = el.value || '';
        if (el._flatpickr) {
            const fp = el._flatpickr;
            const altConnected = !fp.altInput || fp.altInput.isConnected;
            const fpDate = fp.selectedDates[0] ? fp.formatDate(fp.selectedDates[0], 'Y-m-d') : '';
            if (!preservedDate && fpDate) {
                preservedDate = fpDate;
            }
            if (el.type === 'date' || !altConnected) {
                fp.destroy();
                if (preservedDate) {
                    el.value = preservedDate;
                }
            } else {
                if (preservedDate !== fpDate) {
                    fp.setDate(preservedDate || null, false);
                }
                return;
            }
        }
        flatpickr(el, {
            locale: Indonesian,
            dateFormat: 'Y-m-d',
            defaultDate: preservedDate || undefined,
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
    initSelect2();
});

document.addEventListener('livewire:navigated', () => {
    AOS.refreshHard();
    initFlatpickr();
    initSelect2();
});

document.addEventListener('livewire:init', () => {
    if (window.Livewire && Livewire.hook) {
        Livewire.hook('commit', ({ succeed }) => {
            succeed(() => queueMicrotask(() => {
                initFlatpickr();
                initSelect2();
            }));
        });
    }
});
