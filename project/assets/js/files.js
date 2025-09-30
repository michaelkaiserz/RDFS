document.addEventListener('DOMContentLoaded', function() {
    const actionStatusMessage = document.getElementById('action-status-message');
    const csrfToken = document.querySelector('input[name="csrf_token"]').value;

    document.body.addEventListener('click', function(e) {
        const targetButton = e.target.closest('.file-action-btn');
        if (!targetButton) {
            return;
        }

        e.preventDefault();

        const action = targetButton.dataset.action;
        const fileId = targetButton.dataset.fileId;
        const confirmMessage = targetButton.dataset.confirm;

        if (confirmMessage && !confirm(confirmMessage)) {
            return;
        }

        targetButton.disabled = true;
        targetButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';

        const formData = new FormData();
        formData.append('action', action);
        formData.append('file_id', fileId);
        formData.append('csrf_token', csrfToken);

        fetch('file_actions.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                displayMessage(data.message, 'success');
                handleSuccess(action, targetButton.closest('tr'), data);
            } else {
                displayMessage(data.message || 'An unknown error occurred.', 'danger');
                resetButton(targetButton);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            displayMessage('A network or server error occurred.', 'danger');
            resetButton(targetButton);
        });
    });

    function handleSuccess(action, tableRow, data) {
        switch(action) {
            case 'delete':
            case 'restore':
            case 'delete_permanent':
                // Fade out and remove the row
                tableRow.style.transition = 'opacity 0.5s ease';
                tableRow.style.opacity = '0';
                setTimeout(() => tableRow.remove(), 500);
                break;
            case 'toggle_status':
                const statusBadge = tableRow.querySelector('.badge');
                if (data.new_status === 'public') {
                    statusBadge.classList.remove('bg-secondary');
                    statusBadge.classList.add('bg-success');
                } else {
                    statusBadge.classList.remove('bg-success');
                    statusBadge.classList.add('bg-secondary');
                }
                statusBadge.textContent = data.new_status.charAt(0).toUpperCase() + data.new_status.slice(1);
                resetButton(tableRow.querySelector('.file-action-btn[data-action="toggle_status"]'));
                break;
            case 'share':
                const shareLink = data.share_link;
                // Using a simple prompt to display the link. A modal would be nicer in a real app.
                prompt("Copy this shareable link:", shareLink);
                resetButton(tableRow.querySelector('.file-action-btn[data-action="share"]'));
                break;
            default:
                resetButton(tableRow.querySelector('.file-action-btn'));
                break;
        }
    }

    function resetButton(button) {
        if (!button) return;
        // This is a bit simplistic, assumes icons. A better way would be to store original content.
        const action = button.dataset.action;
        let iconHtml = '';
        switch(action) {
            case 'delete': iconHtml = '<i class="fas fa-trash"></i>'; break;
            case 'restore': iconHtml = '<i class="fas fa-trash-restore"></i>'; break;
            case 'delete_permanent': iconHtml = '<i class="fas fa-times-circle"></i>'; break;
            case 'toggle_status': iconHtml = '<i class="fas fa-eye"></i>'; break;
            case 'share': iconHtml = '<i class="fas fa-share-alt"></i>'; break;
        }
        button.innerHTML = iconHtml;
        button.disabled = false;
    }

    function displayMessage(message, type) {
        actionStatusMessage.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>`;
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            const alert = actionStatusMessage.querySelector('.alert');
            if (alert) {
                bootstrap.Alert.getOrCreateInstance(alert).close();
            }
        }, 5000);
    }
});