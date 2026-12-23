'use strict';
document.querySelector('[data-menu]')?.addEventListener('click',()=>document.querySelector('.sidebar')?.classList.toggle('open'));
document.querySelectorAll('[data-print]').forEach(b=>b.addEventListener('click',()=>window.print()));
