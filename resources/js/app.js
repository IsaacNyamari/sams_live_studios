// Release any scroll lock (mobile menu, album viewer) when leaving a page via wire:navigate.
document.addEventListener('livewire:navigating', () => {
    document.documentElement.classList.remove('overflow-hidden');
});

import './livestream-viewer.js';
