<?php
$page_title = 'Edit Proposal';
include 'views/layout/header.php';
$proposal = $this->proposal;
$categories = $categories ?? null;
?>
<div class="card card-center">
    <div class="card-header">
        <h2>Edit Proposal</h2>
    </div>
    <form method="POST" action="index.php?page=researcher/update" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCSRFToken()) ?>">
        <input type="hidden" name="proposal_id" value="<?= $proposal->id ?>">
        <div class="form-group">
            <label>Title</label>
            <input type="text" name="research_title" class="form-control" value="<?= htmlspecialchars($proposal->research_title) ?>" required>
        </div>
        <div class="form-group">
            <label>Category</label>
            <select name="category_id" class="form-control" required>
                <?php if ($categories): while($cat = $categories->fetch()): ?>
                <option value="<?= $cat['category_id'] ?>" <?= $cat['category_id'] == $proposal->category_id ? 'selected' : '' ?>><?= htmlspecialchars($cat['category_name']) ?></option>
                <?php endwhile; endif; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Current Document</label>
            <?php if (!empty($proposal->research_document_path)): ?>
                <?php $filename = basename($proposal->research_document_path); ?>
                <a href="<?= htmlspecialchars($proposal->research_document_path) ?>" target="_blank">View</a>
                <span> — <?= htmlspecialchars($filename) ?></span>
            <?php else: ?>
                <span>No document uploaded</span>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label>Funding / Grants (optional)</label>
            <select name="funds_id" class="form-control">
                <option value="">-- None --</option>
                <?php if (!empty($funds) && $funds->rowCount()>0): while($f = $funds->fetch()): ?>
                    <option value="<?= $f['id'] ?>" <?= (isset($proposal->funds_id) && $proposal->funds_id==$f['id']) ? 'selected' : '' ?>><?= htmlspecialchars($f['source_of_funding']) ?></option>
                <?php endwhile; endif; ?>
            </select>
        </div>
        <!-- Proposal type is admin-managed; researchers cannot change it. -->
        <div class="form-group">
            <label>Proposed Start Date (optional)</label>
            <input type="date" name="proposed_start_date" class="form-control" value="<?= !empty($proposal->proposed_start_date) ? htmlspecialchars(date('Y-m-d', strtotime($proposal->proposed_start_date))) : '' ?>">
        </div>
        <div class="form-group">
            <label>Proposed End Date (optional)</label>
            <input type="date" name="proposed_end_date" class="form-control" value="<?= !empty($proposal->proposed_end_date) ? htmlspecialchars(date('Y-m-d', strtotime($proposal->proposed_end_date))) : '' ?>">
        </div>
        <div class="form-group">
            <label>Replace Document (optional)</label>
            <input type="file" name="document" class="form-control">
            <small>Optional. Allowed: PDF, DOC, DOCX. Max 10MB.</small>
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary" style="background: linear-gradient(180deg, var(--color-primary,#2563EB), #1e40af) !important; color: #fff !important; border: none !important;">Update Proposal</button>
            <a href="index.php?page=researcher/my_proposals" class="btn">Cancel</a>
        </div>
        <div id="coauthor-hidden-inputs"></div>
    </form>
</div>
<!-- Co-authors: add UI like submit form -->
<div style="max-width:980px; margin:8px auto 0;">
    <div class="card card-center">
        <div class="card-header"><h3>Co-Authors</h3></div>
        <div style="padding:12px;">
            <button type="button" id="open-coauthors-modal" class="btn">Add / Edit Co-authors</button>
            <div id="selected-coauthors" style="display:inline-block; margin-left:12px; vertical-align:middle;"></div>
        </div>
    </div>
</div>

<!-- Modal placeholder (populated by JS same as submit view) -->
<div id="coauthors-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000;">
    <div style="background:#fff; max-width:700px; margin:6% auto; padding:20px; border-radius:6px; position:relative;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
            <h3 style="margin:0;">Select Co-authors</h3>
            <button type="button" id="close-coauthors-modal" class="btn">Close</button>
        </div>
        <div style="margin-bottom:12px; display:flex; gap:8px;">
            <input type="search" id="coauthor-search" class="form-control" placeholder="Search researchers by name or email" style="flex:1;" />
            <div style="min-width:140px; color:#666; font-size:0.9em; display:flex; align-items:center;">Type 2+ characters</div>
        </div>
        <div id="coauthor-list" style="max-height:320px; overflow:auto; border:1px solid #eee; padding:8px;">
            <div id="coauthor-empty" style="color:#666;">Start typing to search researchers...</div>
        </div>
        <div style="margin-top:12px; text-align:right;">
            <button type="button" id="coauthors-done" class="btn btn-primary">Done</button>
        </div>
    </div>
</div>
<script>
(function(){
    // Existing co-authors passed from server
    var existingCoAuthors = [];
    <?php
        $existing = [];
        if (!empty($co_authors)) {
            while ($r = $co_authors->fetch()) {
                $existing[] = ['id' => $r['id'], 'name' => trim($r['first_name'] . ' ' . $r['last_name']), 'email' => $r['email']];
            }
        }
        echo 'existingCoAuthors = ' . json_encode($existing) . ";\n";
    ?>

    var modal = document.getElementById('coauthors-modal');
    if (!modal) return;
    var openBtn = document.getElementById('open-coauthors-modal');
    var closeBtn = document.getElementById('close-coauthors-modal');
    var doneBtn = document.getElementById('coauthors-done');
    var search = document.getElementById('coauthor-search');
    var list = document.getElementById('coauthor-list');
    var selectedContainer = document.getElementById('selected-coauthors');
    var hiddenInputsContainer = document.getElementById('coauthor-hidden-inputs');
    var form = document.querySelector('form[action="index.php?page=researcher/update"]');

    var selected = {}; // id -> {id,name,email}
    function renderSelectedBadges(){
        selectedContainer.innerHTML = '';
        var keys = Object.keys(selected);
        if (keys.length === 0) {
            selectedContainer.textContent = 'No co-authors selected';
            return;
        }
        keys.forEach(function(k){
            var s = selected[k];
            var span = document.createElement('span');
            span.style.display = 'inline-block';
            span.style.padding = '4px 8px';
            span.style.marginRight = '6px';
            span.style.background = '#eef2ff';
            span.style.border = '1px solid #c7d2fe';
            span.style.borderRadius = '16px';
            span.style.fontSize = '0.9em';
            span.textContent = s.name;
            selectedContainer.appendChild(span);
        });
    }

    // initialize from server-provided existing co-authors
    existingCoAuthors.forEach(function(r){ selected[r.id] = r; });
    renderSelectedBadges();

    if (openBtn) openBtn.addEventListener('click', function(){ modal.style.display = 'block'; if (search) search.focus(); populateListWithExisting(); });
    if (closeBtn) closeBtn.addEventListener('click', function(){ modal.style.display = 'none'; });
    if (doneBtn) doneBtn.addEventListener('click', function(){ modal.style.display = 'none'; renderSelectedBadges(); });

    // debounce helper
    function debounce(fn, delay){ var t; return function(){ var args = arguments; clearTimeout(t); t = setTimeout(function(){ fn.apply(null, args); }, delay); }; }

    function populateList(items){
        list.innerHTML = '';
        if (!items || items.length === 0) {
            var empty = document.createElement('div'); empty.style.color='#666'; empty.textContent = 'No researchers found'; list.appendChild(empty); return;
        }
        items.forEach(function(u){
            var row = document.createElement('div');
            row.style.display = 'flex'; row.style.justifyContent = 'space-between'; row.style.alignItems='center'; row.style.padding='6px 4px'; row.style.borderBottom='1px solid #f4f4f4';
            var left = document.createElement('div'); left.textContent = u.name + ' <' + u.email + '>';
            var cbWrap = document.createElement('div');
            var cb = document.createElement('input'); cb.type='checkbox'; cb.value = u.id; cb.dataset.name = u.name; cb.dataset.email = u.email; cb.className='coauthor-checkbox';
            if (selected[u.id]) cb.checked = true;
            cb.addEventListener('change', function(e){
                if (e.target.checked) selected[u.id] = {id:u.id, name:u.name, email:u.email};
                else delete selected[u.id];
            });
            cbWrap.appendChild(cb);
            row.appendChild(left); row.appendChild(cbWrap); list.appendChild(row);
        });
    }

    function populateListWithExisting(){
        // show currently selected first
        var items = Object.keys(selected).map(function(k){ return selected[k]; });
        populateList(items);
    }

    var doSearch = debounce(function(){
        var q = (search.value || '').trim();
        if (q.length < 2) { list.innerHTML = '<div id="coauthor-empty" style="color:#666;">Start typing to search researchers...</div>'; return; }
        fetch('index.php?page=ajax/users_search&q=' + encodeURIComponent(q))
            .then(function(r){ return r.json(); })
            .then(function(data){
                populateList(data);
            }).catch(function(){ list.innerHTML = '<div style="color:#666;">Search failed</div>'; });
    }, 250);

    if (search) search.addEventListener('input', doSearch);

    // ensure hidden inputs are appended to the form before submit
    if (form) {
        form.addEventListener('submit', function(e){
            // remove any previous hidden inputs
            var prev = hiddenInputsContainer.querySelectorAll('input[name="co_author_ids[]"]');
            prev.forEach(function(n){ n.parentNode.removeChild(n); });
            Object.keys(selected).forEach(function(k){
                var input = document.createElement('input');
                input.type = 'hidden'; input.name = 'co_author_ids[]'; input.value = k;
                hiddenInputsContainer.appendChild(input);
            });
        });
    }

    // click outside modal content to close
    modal.addEventListener('click', function(e){ if (e.target === modal) modal.style.display = 'none'; });

})();
</script>
<?php include 'views/layout/footer.php'; ?>