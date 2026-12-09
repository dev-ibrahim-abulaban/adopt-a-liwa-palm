import { initDraw, initMap } from './map';
import { initAutoSubmit, initBarMenus, initChat, initConfirm, initNav } from './dashboard';
import { initFarmMap } from './farm';

initBarMenus();
document.querySelectorAll('[data-map]').forEach(initMap);
document.querySelectorAll('[data-draw]').forEach(initDraw);
document.querySelectorAll('[data-farm-map]').forEach(initFarmMap);
document.querySelectorAll('[data-chat]').forEach(initChat);
initAutoSubmit();
initNav();
initConfirm();

// Demo accounts on the local sign-in page fill the form.
document.querySelectorAll('[data-demo-email]').forEach((button) => {
    button.addEventListener('click', () => {
        const form = button.closest('[data-login]').querySelector('form');
        form.email.value = button.dataset.demoEmail;
        form.password.value = button.dataset.demoPassword || '';
        form.querySelector('button[type="submit"]').focus();
    });
});
