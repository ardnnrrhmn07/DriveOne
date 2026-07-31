<?php
$user = currentUser();
$base_url = BASE_URL;
?>

<!-- =====================================================
     NAVBAR — DriveOne
     ===================================================== -->
<nav class="topbar" id="topbar">
    <div class="topbar-inner">
        <!-- Left: Sidebar Toggle + Search -->
        <div class="topbar-left">
            <button class="sidebar-toggle" id="sidebarToggle" title="Toggle Sidebar">
                <i class="fas fa-bars"></i>
            </button>
            
            <!-- Search Bar -->
            <div class="search-container">
                <div class="search-box" id="searchBox">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" 
                           id="searchInput" 
                           class="search-input" 
                           placeholder="Search in DriveOne" 
                           autocomplete="off">
                    <button class="search-clear" id="searchClear" style="display:none;">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <!-- Search Results Dropdown -->
                <div class="search-results" id="searchResults" style="display:none;">
                    <div class="search-results-inner" id="searchResultsInner">
                        <!-- Results populated by JS -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Actions -->
        <div class="topbar-right">
            <!-- View Toggle -->
            <div class="view-toggle" id="viewToggle">
                <button class="view-btn active" data-view="grid" title="Grid View">
                    <i class="fas fa-th"></i>
                </button>
                <button class="view-btn" data-view="list" title="List View">
                    <i class="fas fa-list"></i>
                </button>
            </div>

            <!-- Dark Mode Toggle -->
            <button class="topbar-btn" id="darkModeToggle" title="Toggle Dark Mode">
                <i class="fas fa-moon"></i>
            </button>

            <!-- Notifications -->
            <button class="topbar-btn" id="notifBtn" title="Notifications">
                <i class="fas fa-bell"></i>
            </button>

            <!-- User Profile -->
            <div class="user-menu" id="userMenu">
                <button class="user-avatar-btn" id="userAvatarBtn">
                    <?php if (!empty($user['avatar'])): ?>
                        <img src="<?php echo $base_url . $user['avatar']; ?>" alt="Avatar" class="user-avatar-img">
                    <?php else: ?>
                        <div class="user-avatar-placeholder">
                            <?php echo strtoupper(substr($user['nama'] ?? 'U', 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                </button>
                
                <!-- User Dropdown -->
                <div class="user-dropdown" id="userDropdown">
                    <div class="user-dropdown-header">
                        <div class="user-dropdown-avatar">
                            <?php echo strtoupper(substr($user['nama'] ?? 'U', 0, 1)); ?>
                        </div>
                        <div class="user-dropdown-info">
                            <div class="user-dropdown-name"><?php echo htmlspecialchars($user['nama'] ?? 'User'); ?></div>
                            <div class="user-dropdown-email"><?php echo htmlspecialchars($user['email'] ?? ''); ?></div>
                        </div>
                    </div>
                    <div class="user-dropdown-divider"></div>
                    <a href="<?php echo $base_url; ?>dashboard/" class="user-dropdown-item">
                        <i class="fas fa-th-large"></i> Dashboard
                    </a>
                    <a href="#" class="user-dropdown-item" onclick="return false;">
                        <i class="fas fa-cog"></i> Settings
                        <span class="nav-badge">Soon</span>
                    </a>
                    <div class="user-dropdown-divider"></div>
                    <a href="<?php echo $base_url; ?>logout.php" class="user-dropdown-item text-danger">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </div>
</nav>
