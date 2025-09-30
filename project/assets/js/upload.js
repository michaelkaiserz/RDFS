document.addEventListener('DOMContentLoaded', function () {
    const uploadForm = document.getElementById('uploadForm');
    const fileInput = document.getElementById('fileToUpload');
    const progressBarContainer = document.getElementById('progress-container');
    const progressBar = document.getElementById('progress-bar');
    const progressText = document.getElementById('progress-text');
    const statusMessage = document.getElementById('status-message');
    const submitButton = document.getElementById('submit-button');

    if (uploadForm) {
        uploadForm.addEventListener('submit', function (e) {
            e.preventDefault();

            if (!fileInput.files.length) {
                displayMessage('Please select a file to upload.', 'danger');
                return;
            }

            const file = fileInput.files[0];
            const formData = new FormData(uploadForm);

            // --- Setup AJAX request ---
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'upload.php', true);

            // --- Progress event handler ---
            xhr.upload.addEventListener('progress', function (e) {
                if (e.lengthComputable) {
                    const percentComplete = (e.loaded / e.total) * 100;
                    progressBarContainer.style.display = 'block';
                    progressBar.style.width = percentComplete.toFixed(2) + '%';
                    progressBar.setAttribute('aria-valuenow', percentComplete.toFixed(2));
                    progressText.textContent = percentComplete.toFixed(0) + '%';
                }
            });

            // --- Request complete handler ---
            xhr.onload = function () {
                submitButton.disabled = false;
                submitButton.innerHTML = '<i class="fas fa-upload"></i> Upload File';

                if (xhr.status === 200) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.status === 'success') {
                            displayMessage(response.message, 'success');
                            uploadForm.reset();
                            // Optionally, redirect or update file list here
                        } else {
                            displayMessage(response.message, 'danger');
                        }
                    } catch (err) {
                        displayMessage('An unexpected error occurred. The server returned an invalid response.', 'danger');
                        console.error("JSON Parse Error:", xhr.responseText);
                    }
                } else {
                    displayMessage('An error occurred during the upload. Server responded with status: ' + xhr.status, 'danger');
                }

                // Hide progress bar after a short delay
                setTimeout(() => {
                    progressBarContainer.style.display = 'none';
                    progressBar.style.width = '0%';
                    progressText.textContent = '0%';
                }, 3000);
            };

            // --- Error handler ---
            xhr.onerror = function () {
                submitButton.disabled = false;
                submitButton.innerHTML = '<i class="fas fa-upload"></i> Upload File';
                displayMessage('A network error occurred. Please check your connection and try again.', 'danger');
            };

            // --- Disable button and send request ---
            submitButton.disabled = true;
            submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Uploading...';
            statusMessage.innerHTML = ''; // Clear previous messages

            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.send(formData);
        });
    }

    function displayMessage(message, type) {
        statusMessage.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>`;
    }
});