<?php
$page_title = 'Manage Users';
include 'views/layout/header.php';
$users = $users ?? null;
?>
<div class="card">
    <div class="card-header">
        <h2>All Users</h2>
        <button class="btn btn-primary" onclick="openModal('addUserModal')"><i class="fas fa-plus"></i> Add User</button>
    </div>
    <?php $filters = $filters ?? []; ?>
    <div class="table-controls">
        <div class="controls-left">
            <div class="card-filters" style="padding:12px;">
                <form method="GET" action="index.php" style="display:flex; gap:8px; flex-wrap:nowrap; align-items:center; overflow-x:auto;">
            <input type="hidden" name="page" value="admin/users">
            <div class="form-group" style="margin:0;">
                <select name="role" aria-label="Role" class="form-control form-control-sm" style="width:160px;" onchange="this.form.submit()">
                    <option value="">All Roles</option>
                    <option value="admin" <?= (isset($filters['role']) && $filters['role']==='admin') ? 'selected' : '' ?>>Admin</option>
                    <option value="reviewer" <?= (isset($filters['role']) && $filters['role']==='reviewer') ? 'selected' : '' ?>>Reviewer</option>
                    <option value="researcher" <?= (isset($filters['role']) && $filters['role']==='researcher') ? 'selected' : '' ?>>Researcher</option>
                </select>
            </div>
            <div class="form-group" style="margin:0;">
                <select name="department" aria-label="Department" class="form-control form-control-sm" style="width:160px;" onchange="this.form.submit()">
                    <option value="">All Departments</option>
                    <option value="School of Advanced Studies (SAS)" <?= (isset($filters['department']) && $filters['department']==='School of Advanced Studies (SAS)') ? 'selected' : '' ?>>School of Advanced Studies (SAS)</option>
                    <option value="College of Fisheries and Marine Sciences (CFMS)" <?= (isset($filters['department']) && $filters['department']==='College of Fisheries and Marine Sciences (CFMS)') ? 'selected' : '' ?>>College of Fisheries and Marine Sciences (CFMS)</option>
                    <option value="College of Teacher Education (CTE)" <?= (isset($filters['department']) && $filters['department']==='College of Teacher Education (CTE)') ? 'selected' : '' ?>>College of Teacher Education (CTE)</option>
                    <option value="College of Business and Management (CBM)" <?= (isset($filters['department']) && $filters['department']==='College of Business and Management (CBM)') ? 'selected' : '' ?>>College of Business and Management (CBM)</option>
                    <option value="College of Sciences (COS)" <?= (isset($filters['department']) && $filters['department']==='College of Sciences (COS)') ? 'selected' : '' ?>>College of Sciences (COS)</option>
                </select>
            </div>
            <div class="form-group" style="margin:0;">
                <select name="course" aria-label="Course" class="form-control form-control-sm" style="width:160px;" data-selected="<?= isset($filters['course']) ? htmlspecialchars($filters['course']) : '' ?>" onchange="this.form.submit()">
                    <option value="">All Courses</option>
                </select>
            </div>
            <div class="form-group" style="margin:0;">
                <select name="position" aria-label="Position" class="form-control form-control-sm" style="width:160px;" onchange="this.form.submit()">
                    <option value="">All Positions</option>
                    <option value="Student" <?= (isset($filters['position']) && $filters['position']==='Student') ? 'selected' : '' ?>>Student</option>
                    <option value="Faculty" <?= (isset($filters['position']) && $filters['position']==='Faculty') ? 'selected' : '' ?>>Faculty</option>
                    <option value="Non-teaching" <?= (isset($filters['position']) && $filters['position']==='Non-teaching') ? 'selected' : '' ?>>Non-teaching</option>
                </select>
            </div>
                    <div style="margin-left:auto; display:flex; gap:10px; align-items:center;">
                        <a href="index.php?page=admin/users" class="btn btn-secondary btn-sm">Reset</a>
                    </div>
                </form>
            </div>
        </div>
        <div class="controls-right">
            <div class="table-toolbar">
                <input id="users-search" class="search" placeholder="Search users..." aria-label="Search users">
            </div>
        </div>
    </div>
    <div class="table-responsive resizable-table" id="users-table-wrapper">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Department</th>
                <th>Course</th>
                <th>Position</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($users && $users->rowCount() > 0):
                $rows = $users->fetchAll();
                usort($rows, function($a,$b){ return (int)$a['id'] <=> (int)$b['id']; });
                foreach ($rows as $row): ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                <td><?= htmlspecialchars($row['email']) ?></td>
                <td><span class="badge badge-<?= $row['role'] === 'admin' ? 'danger' : ($row['role'] === 'reviewer' ? 'warning' : 'success') ?>"><?= ucfirst($row['role']) ?></span></td>
                <td><?= htmlspecialchars($row['department'] ?? '') ?></td>
                <td><?= htmlspecialchars($row['course'] ?? '') ?></td>
                <td><?= htmlspecialchars($row['position'] ?? '') ?></td>
                <td>
                    <div class="actions-dropdown">
                        <button type="button" class="actions-btn" aria-haspopup="menu" aria-expanded="false"><i class="fas fa-ellipsis-h"></i></button>
                        <div class="actions-menu" role="menu" aria-hidden="true">
                            <?php $ret = rawurlencode($_SERVER['REQUEST_URI']); ?>
                            <a role="menuitem" href="index.php?page=admin/users/view&id=<?= $row['id'] ?>&return_to=<?= $ret ?>" onclick="window.location.href=this.href; return false;">View</a>
                            <a role="menuitem" href="index.php?page=admin/users/edit&id=<?= $row['id'] ?>&return_to=<?= $ret ?>" onclick="window.location.href=this.href; return false;">Edit</a>
                            <a role="menuitem" class="danger" href="index.php?page=admin/users/delete&id=<?= $row['id'] ?>" onclick="if(confirm('Delete this user?')){ window.location.href=this.href; } return false;">Delete</a>
                        </div>
                    </div>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="8">No users found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<div id="addUserModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add New User</h3>
            <span class="close" onclick="closeModal('addUserModal')">&times;</span>
        </div>
        <form method="POST" action="index.php?page=admin/users/create" id="addUserForm">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
            <div class="modal-body">
                <?php if (isset($_SESSION['add_user_error'])): ?>
                    <div class="alert alert-danger" style="margin-bottom:12px;" id="addUserModalError">
                        <i class="fas fa-exclamation-circle alert-icon"></i>
                        <?php echo $_SESSION['add_user_error']; unset($_SESSION['add_user_error']); ?>
                    </div>
                <?php endif; ?>
                <div id="roleChooser" class="form-group">
                    <label>Choose role to add</label>
                    <div style="display:flex; gap:12px; align-items:center;">
                        <button type="button" class="btn btn-outline-primary" id="chooseAdmin"><i class="fas fa-user-shield"></i> Add Admin</button>
                        <button type="button" class="btn btn-outline-warning" id="chooseReviewer"><i class="fas fa-user-tie"></i> Add Reviewer</button>
                        <button type="button" class="btn btn-outline-secondary" id="cancelChoose" style="display:none;">Cancel</button>
                    </div>
                </div>
                <input type="hidden" name="role" id="roleInput" value="">
                <div id="addUserFields" style="display:none;">
                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label>First Name</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label>Last Name</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone_number" class="form-control">
                </div>
                <!-- role is selected via the role chooser above -->
                <div class="form-group" id="roleLabel" style="display:none;">
                    <label>Role</label>
                    <div id="selectedRoleText" style="font-weight:600"></div>
                </div>
                <div class="form-group">
                    <label>Department</label>
                    <select name="department" class="form-control">
                        <option value="">Select Department</option>
                        <option value="School of Advanced Studies (SAS)">School of Advanced Studies (SAS)</option>
                        <option value="College of Fisheries and Marine Sciences (CFMS)">College of Fisheries and Marine Sciences (CFMS)</option>
                        <option value="College of Teacher Education (CTE)">College of Teacher Education (CTE)</option>
                        <option value="College of Business and Management (CBM)">College of Business and Management (CBM)</option>
                        <option value="College of Sciences (COS)">College of Sciences (COS)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Course</label>
                    <select name="course" class="form-control">
                        <option value="">Select Course</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Position</label>
                    <select name="position" class="form-control">
                        <option value="">Select Position</option>
                        <option value="Student">Student</option>
                        <option value="Faculty">Faculty</option>
                        <option value="Non-teaching">Non-teaching</option>
                    </select>
                </div>
                <div class="form-group" id="expertiseField">
                    <label>Expertise</label>
                    <div style="position:relative;">
                        <button type="button" class="btn btn-light" id="expertiseToggle" aria-expanded="false" style="width:100%; text-align:left;">Select expertise ▼</button>
                        <div id="expertiseDropdown" style="display:none; position:absolute; z-index:9999; left:0; right:0; margin-top:6px; background:#fff; border:1px solid #e6e6e6; border-radius:8px; box-shadow:0 6px 18px rgba(0,0,0,0.06); max-height:60vh; overflow:auto;">
                            <div style="padding:8px;">
                                <input id="expertiseSearch" placeholder="Search expertise..." class="form-control" style="margin-bottom:8px;">
                                <div id="expertiseList" style="max-height:220px; overflow-y:auto; display:block; padding-right:6px;">
                                    <?php if (isset($all_expertise) && $all_expertise && $all_expertise->rowCount() > 0): while($e = $all_expertise->fetch()):
                                        $label = htmlspecialchars($e['name'] ?? $e['expertise_name'] ?? $e['title'] ?? $e['expertise']); ?>
                                        <label class="expertise-item" style="font-weight:400;"><input type="checkbox" name="expertise_ids[]" value="<?= $e['id'] ?>"> <?= $label ?></label>
                                    <?php endwhile; else: ?>
                                        <div>No expertise entries found in database.</div>
                                    <?php endif; ?>
                                </div>
                                <div style="margin-top:8px; display:flex; gap:8px;">
                                    <button type="button" class="btn btn-sm" id="expertiseClear">Clear</button>
                                    <button type="button" class="btn btn-sm btn-primary" id="expertiseDone">Done</button>
                                </div>
                                <div style="margin-top:8px;">
                                    <input type="text" name="expertise_other" class="form-control" placeholder="Other expertise (will be created)">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addUserModal')">Cancel</button>
                <button type="submit" id="createUserBtn" class="btn btn-primary" disabled style="background: linear-gradient(180deg, var(--color-primary,#2563EB), #1e40af) !important; color: #fff !important; border: none !important;">Create User</button>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/courses.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    const chooseAdmin = document.getElementById('chooseAdmin');
    const chooseReviewer = document.getElementById('chooseReviewer');
    const cancelChoose = document.getElementById('cancelChoose');
    const roleInput = document.getElementById('roleInput');
    const addUserFields = document.getElementById('addUserFields');
    const roleLabel = document.getElementById('roleLabel');
    const selectedRoleText = document.getElementById('selectedRoleText');
    const expertiseField = document.getElementById('expertiseField');

    function start(role){
        roleInput.value = role;
        selectedRoleText.textContent = role.charAt(0).toUpperCase() + role.slice(1);
        roleLabel.style.display = 'block';
        addUserFields.style.display = 'block';
        cancelChoose.style.display = 'inline-block';
        // show expertise only for reviewer
        expertiseField.style.display = (role === 'reviewer') ? 'block' : 'none';
        // visually mark selected
        chooseAdmin.classList.remove('active'); chooseReviewer.classList.remove('active');
        if(role === 'admin') chooseAdmin.classList.add('active');
        if(role === 'reviewer') chooseReviewer.classList.add('active');
        // enable create button now that role is chosen
        const createBtn = document.getElementById('createUserBtn'); if(createBtn) createBtn.disabled = false;
        // focus first name for faster entry
        const firstInput = document.querySelector('#addUserForm input[name="first_name"]'); if(firstInput) firstInput.focus();
    }

    function resetChooser(){
        roleInput.value = '';
        selectedRoleText.textContent = '';
        roleLabel.style.display = 'none';
        addUserFields.style.display = 'none';
        cancelChoose.style.display = 'none';
        const createBtn = document.getElementById('createUserBtn'); if(createBtn) createBtn.disabled = true;
        chooseAdmin.classList.remove('active'); chooseReviewer.classList.remove('active');
    }

    chooseAdmin.addEventListener('click', function(){ start('admin'); });
    chooseReviewer.addEventListener('click', function(){ start('reviewer'); });
    cancelChoose.addEventListener('click', resetChooser);

    // ensure create remains disabled until role selected
    const createBtn = document.getElementById('createUserBtn'); if(createBtn) createBtn.disabled = true;
    // reset chooser when opening modal
    const openModalButtons = document.querySelectorAll('[onclick*="openModal(\'addUserModal\')"]');
    openModalButtons.forEach(function(btn){ btn.addEventListener('click', function(){ resetChooser(); }); });
});
</script>

<?php if (!empty($_SESSION['open_add_user_modal'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function(){
    // Pre-fill form fields from session and open modal
    var formData = <?= json_encode($_SESSION['add_user_form'] ?? []) ?>;
    if (formData) {
        // set role chooser if present
        if (formData.role) {
            // call the same start logic used by the chooser
            var evt = new Event('DOMContentLoaded');
            // directly call start() defined above by emulating button click
            if (formData.role === 'admin') document.getElementById('chooseAdmin').click();
            if (formData.role === 'reviewer') document.getElementById('chooseReviewer').click();
        }
        // fill inputs
        Object.keys(formData).forEach(function(k){
            var el = document.querySelector('#addUserForm [name="' + k + '"]');
            if (el && ['first_name','last_name','email','phone_number','department','course','position'].includes(k)) el.value = formData[k];
        });
    }
    openModal('addUserModal');
});
</script>
<?php
    unset($_SESSION['open_add_user_modal']);
    unset($_SESSION['add_user_form']);
endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function(){
    var toggle = document.getElementById('expertiseToggle');
    var dropdown = document.getElementById('expertiseDropdown');
    var search = document.getElementById('expertiseSearch');
    var list = document.getElementById('expertiseList');
    var clearBtn = document.getElementById('expertiseClear');
    var doneBtn = document.getElementById('expertiseDone');

    function closeDropdown(){
        if (!dropdown) return;
        dropdown.style.display = 'none';
        toggle && toggle.setAttribute('aria-expanded','false');
        dropdown.style.top = '';
        dropdown.style.bottom = '';
        dropdown.classList.remove('open-up');
    }

    function openDropdown(){
        if (!dropdown || !toggle) return;
        dropdown.style.maxHeight = '60vh';
        dropdown.style.overflowY = 'auto';
        dropdown.style.zIndex = '9999';
        // show to measure
        dropdown.style.display = 'block';
        toggle && toggle.setAttribute('aria-expanded','true');
        search && search.focus();

        var rect = dropdown.getBoundingClientRect();
        var toggleRect = toggle.getBoundingClientRect();
        var spaceBelow = window.innerHeight - toggleRect.bottom;
        // open upward if not enough space below
        if (spaceBelow < Math.min(rect.height, 240)) {
            dropdown.style.top = 'auto';
            dropdown.style.bottom = (toggle.offsetHeight + 6) + 'px';
            dropdown.classList.add('open-up');
        } else {
            dropdown.style.bottom = 'auto';
            dropdown.style.top = (toggle.offsetHeight + 6) + 'px';
            dropdown.classList.remove('open-up');
        }
    }

    if (toggle){
        toggle.addEventListener('click', function(e){
            if (!dropdown) return;
            if (dropdown.style.display === 'block') closeDropdown(); else openDropdown();
        });
    }

    // click outside to close
    document.addEventListener('click', function(e){
        if (!dropdown || !toggle) return;
        if (!dropdown.contains(e.target) && !toggle.contains(e.target)) closeDropdown();
    });

    // search filter
    if (search){
        search.addEventListener('input', function(){
            var q = (this.value || '').toLowerCase().trim();
            var items = list ? list.querySelectorAll('.expertise-item') : [];
            items.forEach(function(it){
                var txt = it.textContent.toLowerCase();
                it.style.display = txt.indexOf(q) === -1 ? 'none' : 'block';
            });
        });
    }

    if (clearBtn){
        clearBtn.addEventListener('click', function(){
            var checks = list.querySelectorAll('input[type="checkbox"]');
            checks.forEach(function(c){ c.checked = false; });
        });
    }

    if (doneBtn){
        doneBtn.addEventListener('click', function(){ closeDropdown(); });
    }

    window.addEventListener('resize', function(){ if (dropdown && dropdown.style.display === 'block') openDropdown(); });
});
</script>

<?php include 'views/layout/footer.php'; ?>