document.addEventListener('DOMContentLoaded', function() {
    const actionStatusMessage = document.getElementById('action-status-message');
    const csrfToken = document.querySelector('input[name="csrf_token"]').value;

    // --- Share Modal Logic ---
    const shareModal = document.getElementById('shareModal');
    if (shareModal) {
        const modal = new bootstrap.Modal(shareModal);
        const shareFileIdInput = document.getElementById('shareFileId');
        const generateShareLinkBtn = document.getElementById('generateShareLinkBtn');
        const shareLinkContainer = document.getElementById('shareLinkContainer');
        const shareLinkInput = document.getElementById('shareLinkInput');
        const copyLinkBtn = document.getElementById('copyLinkBtn');
        const shareStatusMessage = document.getElementById('share-status-message');

        shareModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const fileId = button.dataset.fileId;
            shareFileIdInput.value = fileId;

            // Reset form for new use
            document.getElementById('shareForm').reset();
            shareLinkContainer.style.display = 'none';
            shareStatusMessage.innerHTML = '';
        });

        generateShareLinkBtn.addEventListener('click', function() {
            const formData = new FormData(document.getElementById('shareForm'));
            formData.append('action', 'share');
            formData.append('csrf_token', csrfToken);

            fetch('file_actions.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    shareLinkInput.value = data.share_link;
                    shareLinkContainer.style.display = 'block';
                    shareStatusMessage.innerHTML = `<div class="alert alert-success">${data.message}</div>`;
                } else {
                    shareStatusMessage.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
                }
            })
            .catch(err => {
                shareStatusMessage.innerHTML = `<div class="alert alert-danger">An unexpected error occurred.</div>`;
            });
        });

        copyLinkBtn.addEventListener('click', function() {
            shareLinkInput.select();
            document.execCommand('copy');
            this.innerHTML = '<i class="fas fa-check"></i>';
            setTimeout(() => { this.innerHTML = '<i class="fas fa-copy"></i>'; }, 2000);
        });
    }

    // --- Favorite Toggle Logic ---
    document.body.addEventListener('click', function(e) {
        const favoriteBtn = e.target.closest('.favorite-btn');
        if (favoriteBtn) {
            e.preventDefault();
            const fileId = favoriteBtn.dataset.fileId;
            const icon = favoriteBtn.querySelector('i');

            const formData = new FormData();
            formData.append('action', 'toggle_favorite');
            formData.append('file_id', fileId);
            formData.append('csrf_token', csrfToken);

            fetch('file_actions.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (data.new_status === 'favorited') {
                        icon.classList.remove('far');
                        icon.classList.add('fas');
                    } else {
                        icon.classList.remove('fas');
                        icon.classList.add('far');
                    }
                } else {
                    alert('Error: ' + data.message);
                }
            }).catch(err => alert('An unexpected error occurred.'));
        }
    });

    // --- Batch Action Logic ---
    const selectAllCheckbox = document.getElementById('selectAllCheckbox');
    const fileCheckboxes = document.querySelectorAll('.file-checkbox');
    const batchActionBar = document.getElementById('batchActionBar');
    const selectedCountSpan = document.getElementById('selectedCount');
    const batchDeleteBtn = document.getElementById('batchDeleteBtn');

    function updateBatchActionBar() {
        const selectedCheckboxes = document.querySelectorAll('.file-checkbox:checked');
        const count = selectedCheckboxes.length;

        if (count > 0) {
            selectedCountSpan.textContent = count;
            batchActionBar.style.display = 'block';
        } else {
            batchActionBar.style.display = 'none';
        }

        if (selectAllCheckbox) {
            selectAllCheckbox.checked = (count === fileCheckboxes.length && count > 0);
        }
    }

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            fileCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateBatchActionBar();
        });
    }

    fileCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateBatchActionBar);
    });

    if (batchDeleteBtn) {
        batchDeleteBtn.addEventListener('click', function() {
            const selectedIds = Array.from(document.querySelectorAll('.file-checkbox:checked')).map(cb => cb.value);
            if (selectedIds.length === 0) {
                alert('Please select at least one item to delete.');
                return;
            }

            if (confirm(`Are you sure you want to move ${selectedIds.length} items to the trash?`)) {
                const formData = new FormData();
                formData.append('action', 'batch_delete');
                formData.append('file_ids', JSON.stringify(selectedIds));
                formData.append('csrf_token', csrfToken);

                fetch('file_actions.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        displayMessage(data.message, 'success');
                        // Remove deleted items from the view
                        selectedIds.forEach(id => {
                            document.querySelectorAll(`.file-item[data-file-id="${id}"]`).forEach(el => el.remove());
                        });
                        updateBatchActionBar();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(err => alert('An unexpected error occurred.'));
            }
        });
    }


    // --- View Switcher Logic ---
    const listViewBtn = document.getElementById('list-view-btn');
    const gridViewBtn = document.getElementById('grid-view-btn');
    const listView = document.getElementById('list-view');
    const gridView = document.getElementById('grid-view');
    const savedView = localStorage.getItem('file_view_mode') || 'list';

    function setView(view) {
        if (view === 'grid') {
            listView.style.display = 'none';
            gridView.style.display = 'block';
            listViewBtn.classList.remove('active');
            gridViewBtn.classList.add('active');
            localStorage.setItem('file_view_mode', 'grid');
        } else {
            gridView.style.display = 'none';
            listView.style.display = 'block';
            gridViewBtn.classList.remove('active');
            listViewBtn.classList.add('active');
            localStorage.setItem('file_view_mode', 'list');
        }
    }

    if (listViewBtn && gridViewBtn && listView && gridView) {
        listViewBtn.addEventListener('click', () => setView('list'));
        gridViewBtn.addEventListener('click', () => setView('grid'));
        // Set initial view based on localStorage
        setView(savedView);
    }

    const createFolderSubmitBtn = document.getElementById('createFolderSubmit');
    if (createFolderSubmitBtn) {
        createFolderSubmitBtn.addEventListener('click', function() {
            const folderNameInput = document.getElementById('folderName');
            const folderName = folderNameInput.value.trim();
            if (!folderName) {
                alert('Folder name cannot be empty.');
                return;
            }

            const currentUrlParams = new URLSearchParams(window.location.search);
            const parentId = currentUrlParams.get('folder_id') || null;

            const formData = new FormData();
            formData.append('action', 'create_folder');
            formData.append('folder_name', folderName);
            if (parentId) {
                formData.append('parent_id', parentId);
            }
            formData.append('csrf_token', csrfToken);

            fetch('file_actions.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    // Close the modal and reload the page
                    const modalInstance = bootstrap.Modal.getInstance(document.getElementById('createFolderModal'));
                    modalInstance.hide();
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An unexpected error occurred.');
            });
        });
    }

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
                // This case is now handled by the modal logic, so we can remove it from here.
                break;
            default:
                resetButton(target); // Use the target passed to the function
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