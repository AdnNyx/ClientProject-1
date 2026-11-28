import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.pkbUnitConverter = {
    psiToKpa(psi) {
        const num = parseFloat(psi);
        if (Number.isNaN(num)) {
            return '';
        }
        return (Math.round(num * 6.89476 * 100) / 100).toFixed(2);
    },
    kpaToPsi(kpa) {
        const num = parseFloat(kpa);
        if (Number.isNaN(num)) {
            return '';
        }
        return (Math.round(num * 0.145038 * 100) / 100).toFixed(2);
    },
};

Alpine.start();
