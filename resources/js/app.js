// Release any scroll lock (mobile menu, album viewer) when leaving a page via wire:navigate.
document.addEventListener('livewire:navigating', () => {
    document.documentElement.classList.remove('overflow-hidden');
});

// Opens the app-wide confirmation dialog (see components/confirm-dialog.blade.php).
// Use from Alpine: x-on:click="askConfirm({ title, body, confirm, run: () => $wire.method() })"
window.askConfirm = (options) => window.dispatchEvent(new CustomEvent('confirm-action', { detail: options }));

import './livestream-viewer.js';
