document.addEventListener('DOMContentLoaded', function() {
    const themeSwitcher = document.getElementById('theme-switcher');

    if (themeSwitcher) {
        themeSwitcher.addEventListener('change', function() {
            const newTheme = this.checked ? 'dark' : 'light';
            document.body.className = newTheme + '-mode';

            // Send the preference to the server
            saveThemePreference(newTheme);
        });
    }

    function saveThemePreference(theme) {
        if (!window.AppConfig || !window.AppConfig.csrfToken) {
            console.error('AppConfig or CSRF token not found. Cannot save theme preference.');
            return;
        }

        const formData = new FormData();
        formData.append('action', 'update_theme');
        formData.append('theme', theme);
        formData.append('csrf_token', window.AppConfig.csrfToken);

        const actionUrl = window.AppConfig.baseUrl + '/user_actions.php';

        fetch(actionUrl, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.status !== 'success') {
                console.error('Failed to save theme preference:', data.message);
            }
        })
        .catch(error => {
            console.error('Error saving theme preference:', error);
        });
    }
});