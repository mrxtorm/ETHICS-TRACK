<?php
/**
 * Layout: Sidebar - Navigation menu shown on all authenticated pages
 *
 * Shows different menu items by role (admin, researcher, reviewer). The active
 * link is highlighted using isActive(): exact match or current page starts with "page/".
 */
$role = $_SESSION['user_role'] ?? '';
$current_page = isset($sidebar_current_page) ? $sidebar_current_page : (isset($_GET['page']) ? $_GET['page'] : 'home');
function isActive($page) {
    global $current_page;
    if ($current_page === $page) return 'active';
    if ($current_page !== '' && strpos((string)$current_page, $page . '/') === 0) return 'active';
    return '';
}
?>
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <i class="fas fa-shield-alt"></i>
            <span>EthicsTrack</span>
        </div>
        <button class="toggle-btn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
    </div>
    <ul class="sidebar-nav">
        <?php if ($role === 'admin'): ?>
            <li class="<?= isActive('admin/dashboard'); ?>"><a href="index.php?page=admin/dashboard"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
            <li class="<?= isActive('admin/users'); ?>"><a href="index.php?page=admin/users"><i class="fas fa-users"></i> <span>Manage Users</span></a></li>
            <li class="<?= isActive('admin/proposals'); ?>"><a href="index.php?page=admin/proposals"><i class="fas fa-file-alt"></i> <span>All Proposals</span></a></li>
            <li class="<?= isActive('admin/pending'); ?>"><a href="index.php?page=admin/pending"><i class="fas fa-clock"></i> <span>Pending Proposals</span></a></li>
            
            <li class="<?= isActive('admin/assignments'); ?>"><a href="index.php?page=admin/assignments"><i class="fas fa-tasks"></i> <span>Assignments</span></a></li>
        <?php endif; ?>

        <?php if ($role === 'researcher'): ?>
            <li class="<?= isActive('researcher/dashboard'); ?>"><a href="index.php?page=researcher/dashboard"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
            <li class="<?= isActive('researcher/submit'); ?>"><a href="index.php?page=researcher/submit"><i class="fas fa-upload"></i> <span>Submit Proposal</span></a></li>
            <li class="<?= isActive('researcher/my_proposals'); ?>"><a href="index.php?page=researcher/my_proposals"><i class="fas fa-list"></i> <span>My Proposals</span></a></li>
        <?php endif; ?>

        <?php if ($role === 'reviewer'): ?>
            <li class="<?= isActive('reviewer/dashboard'); ?>"><a href="index.php?page=reviewer/dashboard"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
            <li class="<?= isActive('reviewer/assignments'); ?>"><a href="index.php?page=reviewer/assignments"><i class="fas fa-inbox"></i> <span>My Assignments</span></a></li>
            <li class="<?= isActive('reviewer/my_reviews'); ?>"><a href="index.php?page=reviewer/my_reviews"><i class="fas fa-check-circle"></i> <span>My Reviews</span></a></li>
        <?php endif; ?>
    </ul>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('collapsed');
}
</script>
<script>
// Ensure only one sidebar item is active at a time. Priority: URL page > stored click > server-side > referrer
;(function(){
    try{
        const params = new URLSearchParams(window.location.search);
        const page = params.get('page') || '';
        const items = Array.from(document.querySelectorAll('.sidebar-nav a'));

        // capture server-side active (if any) before we clear it
        const serverActiveLi = document.querySelector('.sidebar-nav li.active');
        const serverActivePage = (function(){
            if(!serverActiveLi) return '';
            const a = serverActiveLi.querySelector('a');
            if(!a) return '';
            const href = a.getAttribute('href') || '';
            const m = href.match(/[?&]page=([^&]+)/);
            return m ? decodeURIComponent(m[1]) : '';
        })();

        // remember last-clicked sidebar link
        items.forEach(function(a){
            const href = a.getAttribute('href') || '';
            const m = href.match(/[?&]page=([^&]+)/);
            const linkPage = m ? decodeURIComponent(m[1]) : '';
            a.addEventListener('click', function(){ if(linkPage) localStorage.setItem('sidebar_current_page', linkPage); });
        });

        const stored = localStorage.getItem('sidebar_current_page') || '';

        // clear all existing active classes so we can set exactly one
        document.querySelectorAll('.sidebar-nav li.active').forEach(function(li){ li.classList.remove('active'); });

        function tryMatch(candidate){
            if(!candidate) return false;
            for(const a of items){
                const href = a.getAttribute('href') || '';
                const m = href.match(/[?&]page=([^&]+)/);
                const linkPage = m ? decodeURIComponent(m[1]) : '';
                const li = a.closest('li');
                if(!li) continue;
                if(linkPage && (candidate === linkPage || candidate.indexOf(linkPage + '/') === 0 || linkPage.indexOf(candidate + '/') === 0)){
                    li.classList.add('active');
                    return true;
                }
            }
            return false;
        }

        let matched = false;
        if(page) matched = tryMatch(page);
        if(!matched && stored) matched = tryMatch(stored);
        if(!matched && serverActivePage) matched = tryMatch(serverActivePage);
        if(!matched){
            const ref = document.referrer || '';
            const m = ref.match(/[?&]page=([^&]+)/);
            const refPage = m ? decodeURIComponent(m[1]) : '';
            if(refPage) tryMatch(refPage);
        }

    }catch(e){/* ignore */}
})();
</script>