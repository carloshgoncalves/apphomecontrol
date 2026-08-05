document.addEventListener('click', function (event) {
    if (event.target.matches('[data-menu-toggle]')) {
        document.body.classList.toggle('menu-open');
    }
});

