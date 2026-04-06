/**
 * Auth page scripts (login & register)
 * - Toggles password visibility when the user clicks the eye icon next to the password field
 */
(function() {
    'use strict';
    var password = document.getElementById('password');
    var toggle = document.querySelector('.password-toggle');
    if (password && toggle) {
        toggle.addEventListener('click', function() {
            var icon = toggle.querySelector('i');
            if (password.type === 'password') {
                password.type = 'text';
                if (icon) icon.className = 'fas fa-eye';
            } else {
                password.type = 'password';
                if (icon) icon.className = 'fas fa-eye-slash';
            }
        });
    }
})();