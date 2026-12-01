import './alert.js';

const themeChoices = document.querySelectorAll('[data-theme-choice]');
const savedTheme = document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';

themeChoices.forEach((choice) => {
    choice.checked = choice.value === savedTheme;
    choice.addEventListener('change', () => {
        if (!choice.checked) {
            return;
        }

        if (choice.value === 'dark') {
            document.documentElement.dataset.theme = 'dark';
        } else {
            delete document.documentElement.dataset.theme;
        }

        try {
            localStorage.setItem('cdo-theme', choice.value);
        } catch (error) {
            console.error('Unable to save the appearance preference.', error);
        }
    });
});

const sidebar = document.getElementById('dashboard-sidebar');
const sidebarToggle = document.getElementById('sidebar-toggle');
const sidebarLogoToggle = document.getElementById('sidebar-logo-toggle');
const mobileSidebarToggle = document.getElementById('sidebar-mobile-toggle');
const sidebarOverlay = document.getElementById('sidebar-overlay');
const dashboardContent = document.getElementById('dashboard-content');
const desktopViewport = window.matchMedia('(min-width: 1024px)');

if (sidebar && sidebarToggle && sidebarLogoToggle && mobileSidebarToggle && sidebarOverlay && dashboardContent) {
    const closeSidebar = () => {
        sidebar.classList.add('-translate-x-full');
        sidebarOverlay.classList.add('hidden');
        mobileSidebarToggle.setAttribute('aria-expanded', 'false');
        mobileSidebarToggle.setAttribute('aria-label', 'Open navigation');
        sidebarToggle.setAttribute('aria-expanded', 'false');
        sidebarToggle.setAttribute('aria-label', 'Open navigation');
    };

    const openSidebar = () => {
        sidebar.classList.remove('-translate-x-full');
        sidebarOverlay.classList.remove('hidden');
        mobileSidebarToggle.setAttribute('aria-expanded', 'true');
        mobileSidebarToggle.setAttribute('aria-label', 'Close navigation');
        sidebarToggle.setAttribute('aria-expanded', 'true');
        sidebarToggle.setAttribute('aria-label', 'Close navigation');
    };

    const setSidebarCollapsed = (collapsed) => {
        sidebar.classList.toggle('sidebar-collapsed', collapsed);
        dashboardContent.classList.toggle('sidebar-content-collapsed', collapsed);
        sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
        sidebarToggle.setAttribute('aria-label', 'Collapse sidebar');
        sidebarLogoToggle.setAttribute('aria-expanded', String(!collapsed));
    };

    sidebarToggle.addEventListener('click', () => {
        if (!desktopViewport.matches) {
            closeSidebar();

            return;
        }

        setSidebarCollapsed(true);
    });

    sidebarLogoToggle.addEventListener('click', () => setSidebarCollapsed(false));
    mobileSidebarToggle.addEventListener('click', openSidebar);
    sidebarOverlay.addEventListener('click', closeSidebar);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !desktopViewport.matches && mobileSidebarToggle.getAttribute('aria-expanded') === 'true') {
            closeSidebar();
        }
    });

    desktopViewport.addEventListener('change', () => {
        if (desktopViewport.matches) {
            sidebar.classList.remove('-translate-x-full');
            sidebarOverlay.classList.add('hidden');
            mobileSidebarToggle.setAttribute('aria-expanded', 'false');
            mobileSidebarToggle.setAttribute('aria-label', 'Open navigation');
            sidebarToggle.setAttribute('aria-expanded', String(!sidebar.classList.contains('sidebar-collapsed')));
            sidebarToggle.setAttribute('aria-label', 'Collapse sidebar');

            return;
        }

        setSidebarCollapsed(false);
        closeSidebar();
    });
}
