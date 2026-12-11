import Alpine from 'alpinejs';
import jsQR from 'jsqr';

window.Alpine = Alpine;
window.jsQR = jsQR;

Alpine.store('theme', {
    theme: localStorage.getItem('sc_theme') === 'dark' ? 'dark' : 'light',

    init() {
        this.apply();
    },

    toggle() {
        this.theme = this.theme === 'dark' ? 'light' : 'dark';
        localStorage.setItem('sc_theme', this.theme);
        this.apply();
    },

    apply() {
        const isDark = this.theme === 'dark';
        document.documentElement.classList.toggle('dark', isDark);
        document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
    },
});

Alpine.store('sidebar', {
    isExpanded: window.innerWidth >= 1280 ? localStorage.getItem('sc_sidebar_expanded') !== 'false' : false,
    isMobileOpen: false,
    isHovered: false,

    init() {
        window.addEventListener('resize', () => {
            if (window.innerWidth < 1280) {
                this.isExpanded = false;
            } else {
                this.isMobileOpen = false;
                this.isExpanded = localStorage.getItem('sc_sidebar_expanded') !== 'false';
            }
        });
    },

    toggleExpanded() {
        this.isExpanded = !this.isExpanded;
        this.isMobileOpen = false;
        if (window.innerWidth >= 1280) {
            localStorage.setItem('sc_sidebar_expanded', String(this.isExpanded));
        }
    },

    toggleMobileOpen() {
        this.isMobileOpen = !this.isMobileOpen;
    },

    closeMobile() {
        this.isMobileOpen = false;
    },

    setHovered(val) {
        if (window.innerWidth >= 1280 && !this.isExpanded) {
            this.isHovered = val;
        }
    },
});

Alpine.start();
