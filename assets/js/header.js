document.addEventListener('DOMContentLoaded', function() {
    const avatarBtn = document.getElementById('avatarBtn');
    const profileDropdown = document.getElementById('profileDropdown');
    const dropBtns = document.querySelectorAll('.nav-dropbtn');
    const globalSearch = document.getElementById('globalSearchInput');
    const headerNav = document.querySelector('.main-header .header-nav');

    function closeAllDropdowns() {
        document.querySelectorAll('.nav-dropdown-menu.show').forEach(menu => {
            menu.classList.remove('show');
        });
    }

    function positionDropdown(btn, dropdownMenu) {
        dropdownMenu.classList.add('show');
        requestAnimationFrame(() => {
            const rect = btn.getBoundingClientRect();
            const menuWidth = dropdownMenu.offsetWidth || 220;
            const maxLeft = window.innerWidth - menuWidth - 10;
            const left = Math.max(10, Math.min(rect.left, maxLeft));
            dropdownMenu.style.top = `${rect.bottom + 2}px`;
            dropdownMenu.style.left = `${left}px`;
        });
    }

    if (globalSearch) {
        globalSearch.addEventListener('input', function(e) {
            let keyword = e.target.value.toLowerCase();
            let localSearch = document.getElementById('searchInput') || document.getElementById('search');
            
            if (localSearch) {
                localSearch.value = keyword;
                localSearch.dispatchEvent(new Event('input', { bubbles: true }));
                localSearch.dispatchEvent(new KeyboardEvent('keyup', { bubbles: true }));
            }
        });
    }

    dropBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const dropdownMenu = this.nextElementSibling;
            const isShown = dropdownMenu && dropdownMenu.classList.contains('show');

            closeAllDropdowns();

            if (!isShown && dropdownMenu) {
                positionDropdown(this, dropdownMenu);
            }

            if (profileDropdown && profileDropdown.classList.contains('show')) {
                profileDropdown.classList.remove('show');
            }
        });
    });

    if (headerNav) {
        headerNav.addEventListener('scroll', closeAllDropdowns);
    }

    window.addEventListener('resize', closeAllDropdowns);

    if (avatarBtn && profileDropdown) {
        avatarBtn.addEventListener('click', function(e) {
            e.stopPropagation(); 
            profileDropdown.classList.toggle('show');
            closeAllDropdowns();
        });
    }

    document.addEventListener('click', function(e) {
        if (profileDropdown && !profileDropdown.contains(e.target) && !avatarBtn.contains(e.target)) {
            profileDropdown.classList.remove('show');
        }
        if (!e.target.closest('.nav-dropdown')) {
            closeAllDropdowns();
        }
    });
});