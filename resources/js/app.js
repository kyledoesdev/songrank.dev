import './bootstrap';
import './analytics';
import './support-bubble';
import '../../vendor/spatie/laravel-comments-livewire/resources/dist/comments.js';
import LivewireSweetAlert from './alerts';
import LivewireLoader from './loader';
import batchedCall from './batched-call';
import confetti from './confetti';
import postView from './post-view';
import AutoAnimate from '@marcreichel/alpine-auto-animate';

window.batchedCall = batchedCall;
window.confetti = confetti;
window.postView = postView;

document.addEventListener('livewire:init', () => {
    new LivewireLoader();
    new LivewireSweetAlert();
});

document.addEventListener('alpine:init', () => {
    Alpine.plugin(AutoAnimate);
});