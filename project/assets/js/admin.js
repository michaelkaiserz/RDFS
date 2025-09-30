document.addEventListener('DOMContentLoaded', function() {
    const actionStatusMessage = document.getElementById('action-status-message');
    const csrfToken = document.querySelector('input[name="csrf_token"]').value;

    document.body.addEventListener('click', function(e) {
        const targetButton = e.target.closest('.admin-action-btn');
        if (!targetButton) {
            return;
        }

        e.preventDefault();

        const action = targetButton.dataset.action;
        const confirmMessage = targetButton.dataset.confirm;

        if (confirmMessage && !confirm(confirmMessage)) {
            return;
        }

        targetButton.disabled = true;
        targetButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';

        const formData = new FormData();
        formData.append('action', action);
        formData.append('csrf_token', csrfToken);

        // Add specific data based on action
        if (action === 'toggle_ban') {
            formData.append('user_id', targetButton.dataset.userId);
            formData.append('current_status', targetButton.dataset.currentStatus);
        } else if (action === 'admin_delete_file') {
            formData.append('file_id', targetButton.dataset.fileId);
        }

        fetch('admin_actions.php', {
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
                handleSuccess(action, targetButton, data);
            } else {
                displayMessage(data.message || 'An unknown error occurred.', 'danger');
                resetButton(targetButton, action);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            displayMessage('A network or server error occurred.', 'danger');
            resetButton(targetButton, action);
        });
    });

    function handleSuccess(action, button, data) {
        const tableRow = button.closest('tr');
        switch(action) {
            case 'toggle_ban':
                const statusBadge = tableRow.querySelector('.badge');
                statusBadge.textContent = data.new_status.charAt(0).toUpperCase() + data.new_status.slice(1);
                statusBadge.className = `badge bg-${data.new_status === 'active' ? 'success' : 'danger'}`;
                button.dataset.currentStatus = data.new_status;
                button.textContent = data.button_text;
                button.disabled = false;
                break;
            case 'admin_delete_file':
                tableRow.style.transition = 'opacity 0.5s ease';
                tableRow.style.opacity = '0';
                setTimeout(() => tableRow.remove(), 500);
                break;
        }
    }

    function resetButton(button, action) {
        if (!button) return;
        let originalText = '';
        if (action === 'toggle_ban') {
            originalText = button.dataset.currentStatus === 'active' ? 'Ban' : 'Unban';
        } else if (action === 'admin_delete_file') {
            originalText = 'Delete';
        }
        button.innerHTML = originalText;
        button.disabled = false;
    }

    function displayMessage(message, type) {
        actionStatusMessage.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>`;
        setTimeout(() => {
            const alert = actionStatusMessage.querySelector('.alert');
            if (alert) {
                bootstrap.Alert.getOrCreateInstance(alert).close();
            }
        }, 5000);
    }
});