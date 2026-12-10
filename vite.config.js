import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
    'resources/css/app.css',
    'resources/css/auth-controls.css',
    'resources/js/app.js',
    'resources/css/questionnaire-builder.css',
    'resources/js/questionnaire-builder.js',
    'resources/js/questionnaire-preview.js',
    'resources/js/private-panel.js',
    'resources/css/professional-profile.css',
    'resources/js/professional-id.js',
    'resources/css/questionnaire-reading.css',
    'resources/js/questionnaire-progress.js',
    'resources/js/password-visibility.js',
    'resources/js/interactive-games.js',
    'resources/js/lumina-playground.js',
    'resources/js/foxy-chat.js',
    'resources/js/student-dialogs.js',
],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
