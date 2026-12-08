import { createApp } from 'vue';
import App from './App.vue';
import axios from 'axios';
import './bootstrap';
import BaseSelect from './Components/ui/BaseSelect.vue';
// Polices Poppins (design system refonte dashboard)
import '@fontsource/poppins/400.css';
import '@fontsource/poppins/500.css';
import '@fontsource/poppins/600.css';
import '@fontsource/poppins/700.css';
import router from './router';
import i18n, { initI18n } from './i18n';
import { applyTheme } from './composables/useTheme';

axios.defaults.baseURL = '/api/v1';

axios.interceptors.request.use((config) => {
    const token = localStorage.getItem('token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

axios.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            localStorage.removeItem('company');
            window.location.href = '/login';
        }
        // Compte suspendu (entreprise bloquée ou essai terminé) : déconnecter
        // et afficher le motif sur la page de connexion.
        if (error.response?.status === 403) {
            const message = error.response?.data?.message || '';
            if (/suspend/i.test(message)) {
                localStorage.removeItem('token');
                localStorage.removeItem('user');
                localStorage.removeItem('company');
                sessionStorage.setItem('account_suspended', message);
                if (!window.location.pathname.startsWith('/login')) {
                    window.location.href = '/login';
                }
            }
        }
        return Promise.reject(error);
    }
);

applyTheme();

const app = createApp(App);
app.component('BaseSelect', BaseSelect);
app.use(router);
app.use(i18n);
initI18n();
app.mount('#app');
