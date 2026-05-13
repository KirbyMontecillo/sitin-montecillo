// Dark Mode Toggle Handler
(function() {
    const DARK_MODE_KEY = 'darkModeEnabled';
    
    // Initialize dark mode on page load
    function initDarkMode() {
        const isDarkMode = localStorage.getItem(DARK_MODE_KEY) === 'true';
        if (isDarkMode) {
            enableDarkMode();
        }
    }
    
    // Enable dark mode
    function enableDarkMode() {
        document.documentElement.classList.add('dark-mode');
        localStorage.setItem(DARK_MODE_KEY, 'true');
        updateToggleButton();
    }
    
    // Disable dark mode
    function disableDarkMode() {
        document.documentElement.classList.remove('dark-mode');
        localStorage.setItem(DARK_MODE_KEY, 'false');
        updateToggleButton();
    }
    
    // Toggle dark mode
    function toggleDarkMode() {
        if (document.documentElement.classList.contains('dark-mode')) {
            disableDarkMode();
        } else {
            enableDarkMode();
        }
    }
    
    // Update toggle button icon
    function updateToggleButton() {
        const toggle = document.getElementById('darkModeToggle');
        if (toggle) {
            const isDarkMode = document.documentElement.classList.contains('dark-mode');
            toggle.innerHTML = isDarkMode ? '☀️' : '🌙';
        }
    }
    
    // Attach event listener to toggle button
    function attachToggleListener() {
        const toggle = document.getElementById('darkModeToggle');
        if (toggle) {
            toggle.addEventListener('click', toggleDarkMode);
            updateToggleButton();
        }
    }
    
    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            initDarkMode();
            attachToggleListener();
        });
    } else {
        initDarkMode();
        attachToggleListener();
    }
    
    // Expose functions globally for external use
    window.darkMode = {
        toggle: toggleDarkMode,
        enable: enableDarkMode,
        disable: disableDarkMode
    };
})();
