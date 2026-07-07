document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.querySelector('.search-form input[name="q"]');
    if (!searchInput) {
        return;
    }

    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            searchInput.focus();
        }
    });
});
