document.querySelector('form').addEventListener('submit', function (e) {
    // Only validate confirm password if the field exists (i.e., on registration page)
    const passwordInput = document.querySelector('input[name="password"]');
    const confirmPasswordInput = document.querySelector('input[name="confirm_password"]');

    if (passwordInput && confirmPasswordInput) {
        if (passwordInput.value !== confirmPasswordInput.value) {
            e.preventDefault();
            alert('Passwords do not match!');
        }
    }
});