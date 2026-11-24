document.addEventListener('DOMContentLoaded', function() {
    const avatarBtn = document.getElementById('avatarBtn');
    const profileDropdown = document.getElementById('profileDropdown');
    const dropBtns = document.querySelectorAll('.nav-dropbtn');
    const globalSearch = document.getElementById('globalSearchInput');

    // Logic tìm kiếm toàn cục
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
            e.stopPropagation();
            const dropdownMenu = this.nextElementSibling;
            document.querySelectorAll('.nav-dropdown-menu.show').forEach(menu => {
                if (menu !== dropdownMenu) menu.classList.remove('show');
            });
            dropdownMenu.classList.toggle('show');
            if (profileDropdown && profileDropdown.classList.contains('show')) {
                profileDropdown.classList.remove('show');
            }
        });
    });

    if (avatarBtn && profileDropdown) {
        avatarBtn.addEventListener('click', function(e) {
            e.stopPropagation(); 
            profileDropdown.classList.toggle('show');
            document.querySelectorAll('.nav-dropdown-menu.show').forEach(menu => menu.classList.remove('show'));
        });
    }

    document.addEventListener('click', function(e) {
        if (profileDropdown && !profileDropdown.contains(e.target) && !avatarBtn.contains(e.target)) {
            profileDropdown.classList.remove('show');
        }
        document.querySelectorAll('.nav-dropdown-menu.show').forEach(menu => {
            if (!menu.parentElement.contains(e.target)) menu.classList.remove('show');
        });
    });
});