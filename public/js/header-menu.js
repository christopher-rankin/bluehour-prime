(function () {
    const menuItems = Array.from(document.querySelectorAll('.menu-item.has-submenu'));
    if (menuItems.length === 0) {
        return;
    }

    function closeAllMenus() {
        menuItems.forEach(function (item) {
            item.classList.remove('is-open');
            const trigger = item.querySelector('.menu-trigger');
            if (trigger) {
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    }

    menuItems.forEach(function (item, index) {
        const trigger = item.querySelector('.menu-trigger');
        const submenu = item.querySelector('.submenu');
        if (!trigger || !submenu) {
            return;
        }

        if (!submenu.id) {
            submenu.id = 'submenu-' + String(index + 1);
        }

        trigger.setAttribute('aria-controls', submenu.id);
        trigger.setAttribute('aria-expanded', 'false');

        trigger.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            const isOpen = item.classList.contains('is-open');
            closeAllMenus();
            if (!isOpen) {
                item.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
            }
        });

        trigger.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' && event.key !== ' ' && event.key !== 'ArrowDown') {
                return;
            }
            event.preventDefault();
            const isOpen = item.classList.contains('is-open');
            closeAllMenus();
            if (!isOpen) {
                item.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
            }
        });

        submenu.addEventListener('click', function (event) {
            if (event.target instanceof HTMLElement && event.target.closest('a[role="menuitem"]')) {
                closeAllMenus();
            }
        });
    });

    document.addEventListener('click', function (event) {
        const target = event.target;
        if (!(target instanceof Node)) {
            return;
        }

        const clickedInsideAnyMenu = menuItems.some(function (item) {
            return item.contains(target);
        });

        if (!clickedInsideAnyMenu) {
            closeAllMenus();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeAllMenus();
        }
    });
})();
