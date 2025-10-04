document.addEventListener('DOMContentLoaded', function() {
    const actionStatusMessage = document.getElementById('action-status-message');
    const csrfToken = document.querySelector('input[name="csrf_token"]').value;

    // --- Role Management Modal Logic ---
    const roleModal = document.getElementById('roleModal');
    if (roleModal) {
        const modal = new bootstrap.Modal(roleModal);
        const modalTitle = document.getElementById('roleModalLabel');
        const roleForm = document.getElementById('roleForm');
        const roleIdInput = document.getElementById('roleId');
        const roleNameInput = document.getElementById('roleName');
        const storageLimitInput = document.getElementById('storageLimit');
        const uploadSizeInput = document.getElementById('uploadSize');
        const isAdminInput = document.getElementById('isAdmin');
        const saveRoleBtn = document.getElementById('saveRoleBtn');
        let currentAction = 'add';

        // Handle opening the modal for add/edit
        roleModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            currentAction = button.getAttribute('data-action');

            if (currentAction === 'edit') {
                modalTitle.textContent = 'Edit Role';
                roleIdInput.value = button.dataset.roleId;
                roleNameInput.value = button.dataset.roleName;
                storageLimitInput.value = button.dataset.storageLimit;
                uploadSizeInput.value = button.dataset.uploadSize;
                isAdminInput.checked = button.dataset.isAdmin == '1';
            } else {
                modalTitle.textContent = 'Add New Role';
                roleForm.reset();
                roleIdInput.value = '';
            }
        });

        // Handle form submission
        saveRoleBtn.addEventListener('click', function() {
            const formData = new FormData(roleForm);
            formData.append('action', currentAction + '_role');
            formData.append('csrf_token', csrfToken);
            if (!isAdminInput.checked) {
                formData.delete('is_admin'); // Ensure it's not sent if unchecked
            } else {
                 formData.set('is_admin', '1');
            }


            fetch('admin_actions.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    modal.hide();
                    displayMessage(data.message, 'success');
                    if (data.reload) {
                        setTimeout(() => location.reload(), 1000);
                    }
                } else {
                    alert('Error: ' + data.message);
                }
            }).catch(err => alert('An unexpected error occurred.'));
        });
    }

    // --- General Admin Action Handler (for buttons and selects) ---
    function handleAdminAction(target) {
        const action = target.dataset.action;
        const confirmMessage = target.dataset.confirm;

        if (confirmMessage && !confirm(confirmMessage)) {
            return;
        }

        target.disabled = true;
        if (target.tagName === 'BUTTON') {
             target.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
        }

        const formData = new FormData();
        formData.append('action', action);
        formData.append('csrf_token', csrfToken);

        // Add specific data based on action
        if (action === 'toggle_ban') {
            formData.append('user_id', target.dataset.userId);
            formData.append('current_status', target.dataset.currentStatus);
        } else if (action === 'admin_delete_file') {
            formData.append('file_id', target.dataset.fileId);
        } else if (action === 'delete_role') {
            formData.append('role_id', target.dataset.roleId);
        } else if (action === 'change_role') {
            formData.append('user_id', target.dataset.userId);
            formData.append('new_role_id', target.value);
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
                handleSuccess(action, target, data);
            } else {
                displayMessage(data.message || 'An unknown error occurred.', 'danger');
                resetButton(target, action);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            displayMessage('A network or server error occurred.', 'danger');
            resetButton(target, action);
        });
    }

    // Event listener for button clicks
    document.body.addEventListener('click', function(e) {
        const targetButton = e.target.closest('.admin-action-btn');
        if (targetButton) {
            e.preventDefault();
            handleAdminAction(targetButton);
        }
    });

    // Event listener for select changes
    document.body.addEventListener('change', function(e) {
        const targetSelect = e.target.closest('.admin-action-select');
        if (targetSelect) {
            handleAdminAction(targetSelect);
        }
    });

    function handleSuccess(action, target, data) {
        const tableRow = target.closest('tr');
        switch(action) {
            case 'toggle_ban':
                const statusBadge = tableRow.querySelector('.badge');
                statusBadge.textContent = data.new_status.charAt(0).toUpperCase() + data.new_status.slice(1);
                statusBadge.className = `badge bg-${data.new_status === 'active' ? 'success' : 'danger'}`;
                target.dataset.currentStatus = data.new_status;
                target.textContent = data.button_text;
                target.disabled = false;
                break;
            case 'admin_delete_file':
            case 'delete_role':
                tableRow.style.transition = 'opacity 0.5s ease';
                tableRow.style.opacity = '0';
                setTimeout(() => tableRow.remove(), 500);
                break;
            case 'change_role':
                // Re-enable the select after a successful change
                target.disabled = false;
                break;
        }
    }

    function resetButton(button, action) {
        if (!button) return;
        if (button.tagName === 'SELECT') {
            button.disabled = false;
            // Maybe revert to original value if we store it
            return;
        }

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