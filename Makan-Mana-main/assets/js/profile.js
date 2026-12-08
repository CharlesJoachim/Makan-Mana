/*
 * assets/js/profile.js - small extras for Module A1 (User Profile).
 * Loaded with $extraJs = ['assets/js/profile.js'] on profile/edit.php and profile/delete.php.
 * The pages still work without JavaScript; the server checks everything again.
 */

/* 1. Edit page: show the chosen photo straight away, before saving. */
var avatarInput = document.getElementById('avatar');
var avatarPreview = document.getElementById('avatar-preview');

if (avatarInput && avatarPreview) {
    avatarInput.addEventListener('change', function () {
        var file = avatarInput.files[0];
        if (!file || !file.type.startsWith('image/')) {
            return;
        }
        // Make a temporary local URL for the file and show it as the avatar.
        var img = document.createElement('img');
        img.className = 'avatar avatar--xl';
        img.alt = 'New profile photo';
        img.src = URL.createObjectURL(file);
        avatarPreview.innerHTML = '';
        avatarPreview.appendChild(img);
    });
}

/* 2. Delete page: one last "are you sure?" before the account is deleted. */
var deleteForm = document.getElementById('delete-form');

if (deleteForm) {
    deleteForm.addEventListener('submit', function (event) {
        if (!window.confirm('Delete your Makan Mana account forever?')) {
            event.preventDefault(); // stay on the page
        }
    });
}
