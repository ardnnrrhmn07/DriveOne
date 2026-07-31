/**
 * DriveOne - File Manager Scripts
 * Handles file operations, rendering, upload, and navigation
 * Full features: Star, Trash, Restore, Permanent Delete, Share
 */

$(document).ready(function() {
    let currentFolderId = getUrlParameter('folder') || null;
    let currentView = localStorage.getItem('driveone_view') || 'grid';
    let currentSort = { field: 'name', dir: 'asc' };
    let activeView = getUrlParameter('view') || 'drive'; // drive, starred, trash, shared, recent
    
    const isDrivePage = $('#fileGrid').length > 0 || $('#fileList').length > 0;
    
    // UI Elements
    const $fileGrid = $('#fileGrid');
    const $fileList = $('#fileList');
    const $breadcrumb = $('#breadcrumb');
    const $emptyState = $('#emptyState');
    const $viewToggle = $('#viewToggle');
    
    // Upload Elements
    const $btnUploadFile = $('#btnUploadFile');
    const $btnUploadFolder = $('#btnUploadFolder');
    const $fileUploadInput = $('#fileUploadInput');
    const $folderUploadInput = $('#folderUploadInput');
    const $dropzone = $('#dropzoneOverlay');

    // Initialize
    if (isDrivePage) {
        initView();
        loadFiles();
    }

    // ----------------------------------------------------------------------
    // 1. Navigation & Data Loading
    // ----------------------------------------------------------------------
    
    function loadFiles(searchQuery = '') {
        if (!isDrivePage) return;
        const loadingHtml = '<div class="text-center p-5"><div class="spinner-border text-primary" role="status"></div></div>';
        if (currentView === 'grid') $fileGrid.html(loadingHtml);
        else $fileList.find('.list-body').html(loadingHtml);
        
        $emptyState.hide();

        $.ajax({
            url: (APP.baseUrl || '') + '/ajax/files.php',
            type: 'GET',
            data: {
                action: searchQuery ? 'search' : 'list',
                folder_id: currentFolderId,
                query: searchQuery,
                view: activeView,
                sort: currentSort.field,
                dir: currentSort.dir
            },
            dataType: 'json',
            success: function(res) {
                if (res.status) {
                    renderFiles(res.data.folders, res.data.files);
                    if (!searchQuery && activeView === 'drive') {
                        updateBreadcrumb(res.data.breadcrumb);
                    } else if (searchQuery) {
                        $breadcrumb.html(`
                            <div class="breadcrumb-item">
                                <span>Search results for "${searchQuery}"</span>
                            </div>
                        `);
                    }
                    // Update empty state text based on view
                    updateEmptyState();
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            },
            error: function() {
                Swal.fire('Error', 'Failed to load files', 'error');
            }
        });
    }

    function updateEmptyState() {
        const $emptyTitle = $emptyState.find('.empty-title');
        const $emptyText = $emptyState.find('.empty-text');
        const $emptyBtn = $emptyState.find('button');

        if (activeView === 'trash') {
            $emptyTitle.text('Trash kosong');
            $emptyText.text('Item yang dihapus akan muncul di sini.');
            $emptyBtn.hide();
        } else if (activeView === 'starred') {
            $emptyTitle.text('Belum ada yang ditandai');
            $emptyText.text('Tandai file atau folder dengan bintang agar mudah ditemukan.');
            $emptyBtn.hide();
        } else if (activeView === 'shared') {
            $emptyTitle.text('Belum ada yang dibagikan');
            $emptyText.text('File atau folder yang dibagikan ke Anda akan muncul di sini.');
            $emptyBtn.hide();
        } else if (activeView === 'recent') {
            $emptyTitle.text('Belum ada file terbaru');
            $emptyText.text('File yang baru saja Anda buka atau upload akan muncul di sini.');
            $emptyBtn.hide();
        } else {
            $emptyTitle.text('Tempat yang tepat untuk file Anda');
            $emptyText.text('Gunakan tombol Baru atau tarik file ke sini untuk menyimpan file pertama Anda.');
            $emptyBtn.show();
        }
    }

    function renderFiles(folders, files) {
        $fileGrid.empty();
        const $listBody = $fileList.find('.list-body').empty();
        
        if (folders.length === 0 && files.length === 0) {
            $fileGrid.hide();
            $fileList.hide();
            $emptyState.show();
            return;
        }

        $emptyState.hide();
        if (currentView === 'grid') {
            $fileGrid.show();
            $fileList.hide();
        } else {
            $fileGrid.hide();
            $fileList.show();
        }

        // Render Folders
        folders.forEach(folder => {
            const starIcon = folder.is_starred ? '<i class="fas fa-star text-warning" style="font-size:0.7rem; position:absolute; top:8px; right:8px;"></i>' : '';
            const sharedBadge = folder.shared_by_name ? `<small class="text-muted d-block" style="font-size:0.7rem;">dari ${folder.shared_by_name}</small>` : '';

            if (currentView === 'grid') {
                $fileGrid.append(`
                    <div class="folder-card" data-id="${folder.id}" data-type="folder" data-starred="${folder.is_starred || 0}" style="position:relative;" oncontextmenu="showContextMenu(event, 'folder', ${folder.id}, '${escapeHtml(folder.nama)}')">
                        ${starIcon}
                        <i class="fas fa-folder folder-icon" style="color: ${folder.color || 'var(--text-secondary)'}"></i>
                        <span class="folder-name" title="${escapeHtml(folder.nama)}">${escapeHtml(folder.nama)}</span>
                        ${sharedBadge}
                    </div>
                `);
            } else {
                $listBody.append(`
                    <div class="list-item" data-id="${folder.id}" data-type="folder" data-starred="${folder.is_starred || 0}" oncontextmenu="showContextMenu(event, 'folder', ${folder.id}, '${escapeHtml(folder.nama)}')">
                        <div class="list-item-name">
                            <i class="fas fa-folder text-secondary"></i>
                            <span>${escapeHtml(folder.nama)}</span>
                            ${folder.is_starred ? '<i class="fas fa-star text-warning ms-2" style="font-size:0.7rem;"></i>' : ''}
                            ${sharedBadge}
                        </div>
                        <div class="list-item-date">${formatDate(folder.created_at)}</div>
                        <div class="list-item-size">-</div>
                        <div class="list-item-actions">
                            <button class="action-btn" onclick="event.stopPropagation(); showContextMenu(event, 'folder', ${folder.id}, '${escapeHtml(folder.nama)}', this)"><i class="fas fa-ellipsis-v"></i></button>
                        </div>
                    </div>
                `);
            }
        });

        // Render Files
        files.forEach(file => {
            const iconClass = getFileIconClass(file.nama_asli);
            const starIcon = file.is_starred ? '<i class="fas fa-star text-warning" style="font-size:0.7rem; position:absolute; top:8px; right:8px;"></i>' : '';
            const sharedBadge = file.shared_by_name ? `<small class="text-muted d-block" style="font-size:0.7rem;">dari ${file.shared_by_name}</small>` : '';

            if (currentView === 'grid') {
                let previewHtml = `<i class="${iconClass}"></i>`;
                $fileGrid.append(`
                    <div class="file-card" data-id="${file.id}" data-type="file" data-starred="${file.is_starred || 0}" style="position:relative;" oncontextmenu="showContextMenu(event, 'file', ${file.id}, '${escapeHtml(file.nama_asli)}')">
                        ${starIcon}
                        <div class="file-preview">
                            ${previewHtml}
                        </div>
                        <div class="file-info">
                            <i class="${iconClass} file-icon"></i>
                            <span class="file-name" title="${escapeHtml(file.nama_asli)}">${escapeHtml(file.nama_asli)}</span>
                            ${sharedBadge}
                        </div>
                    </div>
                `);
            } else {
                $listBody.append(`
                    <div class="list-item" data-id="${file.id}" data-type="file" data-starred="${file.is_starred || 0}" oncontextmenu="showContextMenu(event, 'file', ${file.id}, '${escapeHtml(file.nama_asli)}')">
                        <div class="list-item-name">
                            <i class="${iconClass}"></i>
                            <span title="${escapeHtml(file.nama_asli)}">${escapeHtml(file.nama_asli)}</span>
                            ${file.is_starred ? '<i class="fas fa-star text-warning ms-2" style="font-size:0.7rem;"></i>' : ''}
                            ${sharedBadge}
                        </div>
                        <div class="list-item-date">${formatDate(file.created_at)}</div>
                        <div class="list-item-size">${formatBytes(file.ukuran)}</div>
                        <div class="list-item-actions">
                            <button class="action-btn" onclick="event.stopPropagation(); showContextMenu(event, 'file', ${file.id}, '${escapeHtml(file.nama_asli)}', this)"><i class="fas fa-ellipsis-v"></i></button>
                        </div>
                    </div>
                `);
            }
        });

        // Bind Click Events
        $('.folder-card, .list-item[data-type="folder"]').on('click', function(e) {
            if ($(e.target).closest('button').length) return;
            if (activeView === 'trash') return; // Don't navigate inside trashed folders
            const id = $(this).data('id');
            navigateToFolder(id);
        });

        $('.file-card, .list-item[data-type="file"]').on('click', function(e) {
            if ($(e.target).closest('button').length) return;
            $('.file-card, .list-item').removeClass('selected');
            $(this).addClass('selected');
        });
        
        $('.file-card, .list-item[data-type="file"]').on('dblclick', function() {
            const id = $(this).data('id');
            downloadFile(id);
        });
    }

    function updateBreadcrumb(pathArray) {
        $breadcrumb.empty();
        $breadcrumb.append(`
            <div class="breadcrumb-item ${pathArray.length === 0 ? 'active' : ''}">
                <a href="#" class="crumb-link" data-id="">My Drive</a>
            </div>
        `);
        if (pathArray.length > 0) {
            pathArray.forEach((crumb, index) => {
                $breadcrumb.append(`<i class="fas fa-chevron-right breadcrumb-separator"></i>`);
                const isActive = index === pathArray.length - 1;
                $breadcrumb.append(`
                    <div class="breadcrumb-item ${isActive ? 'active' : ''}">
                        ${isActive ? 
                            `<span>${escapeHtml(crumb.nama)}</span>` : 
                            `<a href="#" class="crumb-link" data-id="${crumb.id}">${escapeHtml(crumb.nama)}</a>`
                        }
                    </div>
                `);
            });
        }
        $('.crumb-link').on('click', function(e) {
            e.preventDefault();
            const id = $(this).data('id');
            navigateToFolder(id || null);
        });
    }

    function navigateToFolder(folderId) {
        currentFolderId = folderId;
        const newUrl = (APP.baseUrl || '') + '/drive/' + (folderId ? '?folder=' + folderId : '');
        window.history.pushState({ path: newUrl }, '', newUrl);
        activeView = 'drive';
        loadFiles();
    }

    window.addEventListener('popstate', function() {
        currentFolderId = getUrlParameter('folder') || null;
        activeView = getUrlParameter('view') || 'drive';
        loadFiles();
    });

    // ----------------------------------------------------------------------
    // 2. View Toggle (Grid/List)
    // ----------------------------------------------------------------------
    
    function initView() {
        $viewToggle.find('button').removeClass('active');
        $viewToggle.find(`[data-view="${currentView}"]`).addClass('active');
    }

    $viewToggle.find('button').on('click', function() {
        const view = $(this).data('view');
        if (view === currentView) return;
        currentView = view;
        localStorage.setItem('driveone_view', view);
        initView();
        loadFiles();
    });

    // ----------------------------------------------------------------------
    // 3. Folder Creation
    // ----------------------------------------------------------------------
    
    $('#btnNewFolder').on('click', function() {
        $('#newDropdown').removeClass('show');
        
        Swal.fire({
            title: 'Folder Baru',
            input: 'text',
            inputAttributes: {
                autocapitalize: 'off',
                placeholder: 'Nama Folder'
            },
            showCancelButton: true,
            confirmButtonText: 'Buat',
            cancelButtonText: 'Batal',
            showLoaderOnConfirm: true,
            preConfirm: (name) => {
                if (!name.trim()) {
                    Swal.showValidationMessage('Nama folder tidak boleh kosong');
                    return false;
                }
                return $.ajax({
                    url: (APP.baseUrl || '') + '/ajax/folders.php',
                    type: 'POST',
                    data: {
                        action: 'create',
                        nama: name,
                        parent_id: currentFolderId,
                        csrf_token: APP.csrfToken
                    },
                    dataType: 'json'
                }).catch(err => {
                    Swal.showValidationMessage(`Request failed: ${err.statusText}`);
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            if (result.isConfirmed && result.value.status) {
                loadFiles();
            } else if (result.isConfirmed && !result.value.status) {
                Swal.fire('Error', result.value.message, 'error');
            }
        });
    });

    // ----------------------------------------------------------------------
    // 4. File Upload (Button & Drag-Drop)
    // ----------------------------------------------------------------------
    
    $btnUploadFile.on('click', function() {
        $('#newDropdown').removeClass('show');
        $fileUploadInput[0].click();
    });

    $btnUploadFolder.on('click', function() {
        $('#newDropdown').removeClass('show');
        $folderUploadInput[0].click();
    });

    $fileUploadInput.on('change', function(e) {
        handleFilesSelected(e.target.files);
        this.value = '';
    });
    
    $folderUploadInput.on('change', function(e) {
        handleFilesSelected(e.target.files, true);
        this.value = '';
    });

    // Drag & Drop
    const dropZoneNode = document.querySelector('.content-area');
    
    if (dropZoneNode) {
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZoneNode.addEventListener(eventName, preventDefaults, false);
        });
        function preventDefaults(e) { e.preventDefault(); e.stopPropagation(); }
        ['dragenter', 'dragover'].forEach(eventName => {
            dropZoneNode.addEventListener(eventName, () => $dropzone.addClass('active'), false);
        });
        ['dragleave', 'drop'].forEach(eventName => {
            dropZoneNode.addEventListener(eventName, () => $dropzone.removeClass('active'), false);
        });
        dropZoneNode.addEventListener('drop', function(e) {
            handleFilesSelected(e.dataTransfer.files);
        }, false);
    }

    function handleFilesSelected(files, isFolder = false) {
        if (!files || files.length === 0) return;
        if (files.length > APP.maxUploadFiles) {
            Swal.fire('Error', `Maksimal ${APP.maxUploadFiles} file dalam satu waktu.`, 'error');
            return;
        }
        $('#uploadPanel').show();
        Array.from(files).forEach(file => {
            if (file.size > APP.maxFileSize) {
                addUploadItem(file.name, file.size, 'Gagal: File terlalu besar (Max 100MB)', true);
                return;
            }
            const uploadId = 'up_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
            addUploadItemUI(uploadId, file.name);
            let folderPath = '';
            if (isFolder && file.webkitRelativePath) {
                const parts = file.webkitRelativePath.split('/');
                parts.pop(); 
                folderPath = parts.join('/');
            }
            uploadFileAJAX(file, uploadId, folderPath);
        });
    }

    function addUploadItemUI(id, filename) {
        const iconClass = getFileIconClass(filename);
        $('#uploadPanelBody').prepend(`
            <div class="upload-item" id="${id}">
                <i class="${iconClass} upload-item-icon"></i>
                <div class="upload-item-info">
                    <div class="upload-item-name" title="${filename}">${filename}</div>
                    <div class="upload-progress">
                        <div class="upload-progress-bar" id="${id}_bar"></div>
                    </div>
                    <div class="upload-item-status" id="${id}_status">0%</div>
                </div>
            </div>
        `);
    }
    
    function addUploadItem(filename, size, errorMsg, isError) {
        const iconClass = getFileIconClass(filename);
        $('#uploadPanelBody').prepend(`
            <div class="upload-item">
                <i class="${iconClass} upload-item-icon ${isError ? 'text-danger' : ''}"></i>
                <div class="upload-item-info">
                    <div class="upload-item-name" title="${filename}">${filename}</div>
                    <div class="upload-item-status ${isError ? 'text-danger' : ''}">${errorMsg}</div>
                </div>
            </div>
        `);
    }

    function uploadFileAJAX(file, uploadId, folderPath) {
        const formData = new FormData();
        formData.append('action', 'upload');
        formData.append('file', file);
        formData.append('folder_id', currentFolderId || '');
        formData.append('folder_path', folderPath);
        formData.append('csrf_token', APP.csrfToken);

        $.ajax({
            url: (APP.baseUrl || '') + '/ajax/files.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function() {
                const xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener("progress", function(evt) {
                    if (evt.lengthComputable) {
                        const percentComplete = Math.round((evt.loaded / evt.total) * 100);
                        $(`#${uploadId}_bar`).css('width', percentComplete + '%');
                        $(`#${uploadId}_status`).text(percentComplete + '%');
                    }
                }, false);
                return xhr;
            },
            success: function(res) {
                if (res.status) {
                    $(`#${uploadId}_bar`).css('background-color', 'var(--success)');
                    $(`#${uploadId}_status`).text('Selesai').addClass('text-success');
                    if (!folderPath) {
                        clearTimeout(window.reloadTimeout);
                        window.reloadTimeout = setTimeout(loadFiles, 500);
                    }
                } else {
                    $(`#${uploadId}_bar`).css('background-color', 'var(--danger)');
                    $(`#${uploadId}_status`).text('Gagal: ' + res.message).addClass('text-danger');
                }
            },
            error: function() {
                $(`#${uploadId}_bar`).css('background-color', 'var(--danger)');
                $(`#${uploadId}_status`).text('Gagal: Network Error').addClass('text-danger');
            }
        });
    }

    // ----------------------------------------------------------------------
    // 5. Context Menu & Actions (Full Features)
    // ----------------------------------------------------------------------
    
    window.showContextMenu = function(e, type, id, name, btnElement = null) {
        e.preventDefault();
        
        const isFolder = type === 'folder';
        const isTrashView = activeView === 'trash';
        const isSharedView = activeView === 'shared';
        
        if (isTrashView) {
            // Trash view: Restore or Permanent Delete
            Swal.fire({
                title: name,
                text: 'Pilih aksi untuk item di Trash:',
                icon: 'question',
                showDenyButton: true,
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-undo"></i> Pulihkan',
                denyButtonText: '<i class="fas fa-trash"></i> Hapus Permanen',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#10b981',
                denyButtonColor: '#ef4444',
            }).then((result) => {
                if (result.isConfirmed) {
                    restoreItem(type, id, name);
                } else if (result.isDenied) {
                    permanentDeleteItem(type, id, name);
                }
            });
        } else if (isSharedView) {
            // Shared view: only download
            if (!isFolder) {
                Swal.fire({
                    title: name,
                    text: 'File ini dibagikan kepada Anda',
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-download"></i> Download',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) downloadFile(id);
                });
            }
        } else {
            // Normal view: Rename, Star, Share, Delete
            Swal.fire({
                title: name,
                html: `
                    <div class="d-flex flex-column gap-2 mt-2">
                        <button class="btn btn-outline-primary btn-sm ctx-btn" id="ctxRename"><i class="fas fa-edit me-2"></i>Rename</button>
                        <button class="btn btn-outline-warning btn-sm ctx-btn" id="ctxStar"><i class="fas fa-star me-2"></i>Tandai Bintang</button>
                        <button class="btn btn-outline-info btn-sm ctx-btn" id="ctxShare"><i class="fas fa-share-alt me-2"></i>Bagikan</button>
                        ${!isFolder ? `<button class="btn btn-outline-success btn-sm ctx-btn" id="ctxDownload"><i class="fas fa-download me-2"></i>Download</button>` : ''}
                        <button class="btn btn-outline-danger btn-sm ctx-btn" id="ctxDelete"><i class="fas fa-trash me-2"></i>Hapus</button>
                    </div>
                `,
                showConfirmButton: false,
                showCancelButton: true,
                cancelButtonText: 'Tutup',
                didOpen: () => {
                    $('#ctxRename').on('click', () => { Swal.close(); renameItem(type, id, name); });
                    $('#ctxStar').on('click', () => { Swal.close(); starItem(type, id); });
                    $('#ctxShare').on('click', () => { Swal.close(); shareItem(type, id, name); });
                    $('#ctxDelete').on('click', () => { Swal.close(); deleteItem(type, id, name); });
                    if (!isFolder) {
                        $('#ctxDownload').on('click', () => { Swal.close(); downloadFile(id); });
                    }
                }
            });
        }
    };

    function renameItem(type, id, oldName) {
        Swal.fire({
            title: 'Rename ' + (type === 'folder' ? 'Folder' : 'File'),
            input: 'text',
            inputValue: oldName,
            showCancelButton: true,
            confirmButtonText: 'Simpan',
            preConfirm: (newName) => {
                if (!newName.trim() || newName === oldName) return false;
                return $.ajax({
                    url: (APP.baseUrl || '') + `/ajax/${type}s.php`,
                    type: 'POST',
                    data: { action: 'rename', id: id, new_name: newName, csrf_token: APP.csrfToken },
                    dataType: 'json'
                });
            }
        }).then((result) => {
            if (result.isConfirmed) {
                if (result.value.status) loadFiles();
                else Swal.fire('Error', result.value.message, 'error');
            }
        });
    }

    function deleteItem(type, id, name) {
        Swal.fire({
            title: 'Pindahkan ke Trash?',
            text: `"${name}" akan dipindahkan ke Trash. Anda bisa memulihkannya nanti.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Pindahkan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: (APP.baseUrl || '') + `/ajax/${type}s.php`,
                    type: 'POST',
                    data: { action: 'delete', id: id, csrf_token: APP.csrfToken },
                    dataType: 'json',
                    success: function(res) {
                        if (res.status) {
                            Swal.fire({ title: 'Berhasil', text: res.message, icon: 'success', timer: 1500, showConfirmButton: false });
                            loadFiles();
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    }
                });
            }
        });
    }

    function restoreItem(type, id, name) {
        $.ajax({
            url: (APP.baseUrl || '') + `/ajax/${type}s.php`,
            type: 'POST',
            data: { action: 'restore', id: id, csrf_token: APP.csrfToken },
            dataType: 'json',
            success: function(res) {
                if (res.status) {
                    Swal.fire({ title: 'Dipulihkan!', text: res.message, icon: 'success', timer: 1500, showConfirmButton: false });
                    loadFiles();
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            }
        });
    }

    function permanentDeleteItem(type, id, name) {
        Swal.fire({
            title: 'Hapus Permanen?',
            text: `"${name}" akan dihapus secara permanen dan TIDAK bisa dipulihkan!`,
            icon: 'error',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Hapus Permanen!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: (APP.baseUrl || '') + `/ajax/${type}s.php`,
                    type: 'POST',
                    data: { action: 'permanent_delete', id: id, csrf_token: APP.csrfToken },
                    dataType: 'json',
                    success: function(res) {
                        if (res.status) {
                            Swal.fire({ title: 'Terhapus!', text: res.message, icon: 'success', timer: 1500, showConfirmButton: false });
                            loadFiles();
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    }
                });
            }
        });
    }

    function starItem(type, id) {
        $.ajax({
            url: (APP.baseUrl || '') + `/ajax/${type}s.php`,
            type: 'POST',
            data: { action: 'star', id: id, csrf_token: APP.csrfToken },
            dataType: 'json',
            success: function(res) {
                if (res.status) {
                    Swal.fire({ title: res.message, icon: 'success', timer: 1200, showConfirmButton: false });
                    loadFiles();
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            }
        });
    }

    function shareItem(type, id, name) {
        Swal.fire({
            title: `Bagikan "${name}"`,
            input: 'email',
            inputLabel: 'Masukkan email pengguna tujuan:',
            inputPlaceholder: 'user@email.com',
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-share-alt"></i> Bagikan',
            cancelButtonText: 'Batal',
            showLoaderOnConfirm: true,
            preConfirm: (email) => {
                if (!email.trim()) {
                    Swal.showValidationMessage('Email tidak boleh kosong');
                    return false;
                }
                return $.ajax({
                    url: (APP.baseUrl || '') + `/ajax/${type}s.php`,
                    type: 'POST',
                    data: { action: 'share', id: id, email: email, csrf_token: APP.csrfToken },
                    dataType: 'json'
                }).catch(err => {
                    Swal.showValidationMessage(`Request failed: ${err.statusText}`);
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                if (result.value.status) {
                    Swal.fire('Berhasil!', result.value.message, 'success');
                } else {
                    Swal.fire('Gagal', result.value.message, 'error');
                }
            }
        });
    }

    // Export to global for inline usage
    window.downloadFile = function(id) {
        window.location.href = (APP.baseUrl || '') + `/ajax/files.php?action=download&id=${id}`;
    };

    // ----------------------------------------------------------------------
    // 6. Search
    // ----------------------------------------------------------------------
    let searchTimeout;
    const $searchInput = $('#searchInput');
    const $searchClear = $('#searchClear');

    $searchInput.on('input', function() {
        const query = $(this).val().trim();
        if (query.length > 0) $searchClear.show();
        else $searchClear.hide();

        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            if (query.length >= 2) {
                if ($('#fileGrid').length > 0) {
                    loadFiles(query);
                } else {
                    window.location.href = (APP.baseUrl || '') + '/drive/?q=' + encodeURIComponent(query);
                }
            } else if (query.length === 0) {
                if ($('#fileGrid').length > 0) loadFiles();
            }
        }, 500);
    });

    $searchClear.on('click', function() {
        $searchInput.val('');
        $(this).hide();
        if ($('#fileGrid').length > 0) loadFiles();
    });

    const qParam = getUrlParameter('q');
    if (qParam && $('#fileGrid').length > 0) {
        $searchInput.val(qParam);
        $searchClear.show();
        loadFiles(qParam);
    }

    // ----------------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------------
    function getUrlParameter(sParam) {
        const sPageURL = window.location.search.substring(1);
        const sURLVariables = sPageURL.split('&');
        for (let i = 0; i < sURLVariables.length; i++) {
            const sParameterName = sURLVariables[i].split('=');
            if (sParameterName[0] === sParam) {
                return typeof sParameterName[1] === undefined ? true : decodeURIComponent(sParameterName[1]);
            }
        }
        return false;
    }
    
    function formatDate(dateString) {
        if (!dateString) return '-';
        const d = new Date(dateString);
        return d.toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' });
    }

    function escapeHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.replace(/[&<>"']/g, m => map[m]);
    }
});
