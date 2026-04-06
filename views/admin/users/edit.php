<?php
$page_title = 'Edit User';
include 'views/layout/header.php';
$user = $this->user;
?>
<div class="card card-center">
    <div class="card-header">
        <h2>Edit User</h2>
    </div>
    <?php $return_to = isset($_GET['return_to']) ? rawurldecode($_GET['return_to']) : ''; ?>
    <form method="POST" action="index.php?page=admin/users/edit&id=<?= $user->id ?><?= $return_to ? '&return_to=' . rawurlencode($return_to) : '' ?>">
        <input type="hidden" name="return_to" value="<?= htmlspecialchars($return_to) ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
        <div class="row">
            <div class="col">
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($user->first_name) ?>" required>
                </div>
            </div>
            <div class="col">
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($user->last_name) ?>" required>
                </div>
            </div>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user->email) ?>" required>
        </div>
        <div class="form-group">
            <label>Password <small style="font-weight:400;">(leave blank to keep current password)</small></label>
            <input type="password" name="password" class="form-control" value="" placeholder="Enter new password to change">
        </div>
        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone_number" class="form-control" value="<?= htmlspecialchars($user->phone_number) ?>">
        </div>
        <div class="form-group">
            <label>Role</label>
            <select name="role" class="form-control" required>
                <option value="researcher" <?= $user->role == 'researcher' ? 'selected' : '' ?>>Researcher</option>
                <option value="reviewer" <?= $user->role == 'reviewer' ? 'selected' : '' ?>>Reviewer</option>
                <option value="admin" <?= $user->role == 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
        </div>
        <div class="form-group">
            <label>Department</label>
            <select name="department" class="form-control">
                <option value="">Select Department</option>
                <option value="School of Advanced Studies (SAS)" <?= $user->department == 'School of Advanced Studies (SAS)' ? 'selected' : '' ?>>School of Advanced Studies (SAS)</option>
                <option value="College of Fisheries and Marine Sciences (CFMS)" <?= $user->department == 'College of Fisheries and Marine Sciences (CFMS)' ? 'selected' : '' ?>>College of Fisheries and Marine Sciences (CFMS)</option>
                <option value="College of Teacher Education (CTE)" <?= $user->department == 'College of Teacher Education (CTE)' ? 'selected' : '' ?>>College of Teacher Education (CTE)</option>
                <option value="College of Business and Management (CBM)" <?= $user->department == 'College of Business and Management (CBM)' ? 'selected' : '' ?>>College of Business and Management (CBM)</option>
                <option value="College of Sciences (COS)" <?= $user->department == 'College of Sciences (COS)' ? 'selected' : '' ?>>College of Sciences (COS)</option>
            </select>
        </div>

        <div class="form-group">
            <label>Course</label>
            <select name="course" class="form-control" data-selected="<?= htmlspecialchars($user->course) ?>">
                <option value="">Select Course</option>
            </select>
        </div>

        <div class="form-group">
            <label>Position</label>
            <select name="position" class="form-control">
                <option value="">Select Position</option>
                <option value="Student" <?= $user->position == 'Student' ? 'selected' : '' ?>>Student</option>
                <option value="Faculty" <?= $user->position == 'Faculty' ? 'selected' : '' ?>>Faculty</option>
                <option value="Non-teaching" <?= $user->position == 'Non-teaching' ? 'selected' : '' ?>>Non-teaching</option>
            </select>
        </div>
            <div class="form-group" id="expertiseField">
                <label>Expertise</label>
                <div style="position:relative;">
                    <button type="button" class="btn btn-light" id="expertiseToggle" aria-expanded="false" style="width:100%; text-align:left;">Select expertise ▼</button>
                    <div id="expertiseDropdown" style="display:none; position:absolute; z-index:50; left:0; right:0; margin-top:6px; background:#fff; border:1px solid #e6e6e6; border-radius:8px; box-shadow:0 6px 18px rgba(0,0,0,0.06);">
                        <div style="padding:8px;">
                            <input id="expertiseSearch" placeholder="Search expertise..." class="form-control" style="margin-bottom:8px;">
                            <div id="expertiseList" style="max-height:220px; overflow-y:auto; display:block; padding-right:6px;">
                                <?php if (isset($all_expertise) && $all_expertise && $all_expertise->rowCount() > 0): while($e = $all_expertise->fetch()):
                                    $label = htmlspecialchars($e['name'] ?? $e['expertise_name'] ?? $e['title'] ?? $e['expertise']);
                                    $checked = in_array($e['id'], $user_expertise_ids ?? []) ? 'checked' : '';
                                ?>
                                    <label class="expertise-item" style="font-weight:400;"><input type="checkbox" name="expertise_ids[]" value="<?= $e['id'] ?>" <?= $checked ?>> <?= $label ?></label>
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
        <div class="form-group">
            <button type="submit" class="btn btn-primary" style="background: linear-gradient(180deg, var(--color-primary,#2563EB), #1e40af) !important; color: #fff !important; border: none !important;">Update User</button>
            <a href="index.php?page=admin/users" class="btn">Cancel</a>
        </div>
    </form>
</div>
<?php include 'views/layout/footer.php'; ?>
<script src="assets/js/courses.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    const roleSelect = document.querySelector('select[name="role"]');
    const expertiseField = document.getElementById('expertiseField');
    function toggleExpertise(){
        if (!roleSelect || !expertiseField) return;
        // show expertise only for reviewers
        expertiseField.style.display = (roleSelect.value === 'reviewer') ? 'block' : 'none';
    }
    toggleExpertise();
    roleSelect && roleSelect.addEventListener('change', toggleExpertise);
    // handle 'Other' expertise input visibility
    const expertiseSelect = document.querySelector('select[name="expertise_id"]');
    const expertiseOtherField = document.getElementById('expertiseOtherField');
    function toggleOtherField(){
        if (!expertiseSelect || !expertiseOtherField) return;
        expertiseOtherField.style.display = (expertiseSelect.value === 'other') ? 'block' : 'none';
    }
    toggleOtherField();
    expertiseSelect && expertiseSelect.addEventListener('change', toggleOtherField);

    // Expertise dropdown behavior (searchable checkbox list)
    (function(){
        var toggle = document.getElementById('expertiseToggle');
        var dropdown = document.getElementById('expertiseDropdown');
        var search = document.getElementById('expertiseSearch');
        var list = document.getElementById('expertiseList');
        var clearBtn = document.getElementById('expertiseClear');
        var doneBtn = document.getElementById('expertiseDone');

        function closeDropdown(){ if (!dropdown) return; dropdown.style.display = 'none'; toggle && toggle.setAttribute('aria-expanded','false'); dropdown.style.top = ''; dropdown.style.bottom = ''; dropdown.classList.remove('open-up'); }
        function openDropdown(){
            if (!dropdown || !toggle) return;
            dropdown.style.maxHeight = '60vh';
            dropdown.style.overflowY = 'auto';
            dropdown.style.zIndex = '9999';
            dropdown.style.display = 'block';
            toggle && toggle.setAttribute('aria-expanded','true');
            search && search.focus();

            var rect = dropdown.getBoundingClientRect();
            var toggleRect = toggle.getBoundingClientRect();
            var spaceBelow = window.innerHeight - toggleRect.bottom;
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

        if (toggle){ toggle.addEventListener('click', function(){ if (!dropdown) return; if (dropdown.style.display === 'block') closeDropdown(); else openDropdown(); }); }
        document.addEventListener('click', function(e){ if (!dropdown || !toggle) return; if (!dropdown.contains(e.target) && !toggle.contains(e.target)) closeDropdown(); });
        if (search){ search.addEventListener('input', function(){ var q = (this.value||'').toLowerCase().trim(); var items = list ? list.querySelectorAll('.expertise-item') : []; items.forEach(function(it){ var txt = it.textContent.toLowerCase(); it.style.display = txt.indexOf(q) === -1 ? 'none' : 'block'; }); }); }
        if (clearBtn){ clearBtn.addEventListener('click', function(){ var checks = list.querySelectorAll('input[type="checkbox"]'); checks.forEach(function(c){ c.checked = false; }); }); }
        if (doneBtn){ doneBtn.addEventListener('click', function(){ closeDropdown(); }); }
        window.addEventListener('resize', function(){ if (dropdown && dropdown.style.display === 'block') openDropdown(); });
    })();
});
</script>