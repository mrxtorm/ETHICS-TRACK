        </div> <!-- end .content -->
        <!-- Footer and modal helpers: every page that uses header.php must include footer.php to close .main and .app-container -->
        <div class="footer">
            &copy; <?= date('Y'); ?> EthicsTrack - Research Ethics Review System | Academic Project
        </div>
    </div> <!-- end .main -->
    </div> <!-- end .app-container -->
    <script>
    // Used by Add User and any other modal: show/hide by ID; clicking overlay closes modal
    function openModal(modalId) {
        document.getElementById(modalId).style.display = 'flex';
    }
    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    window.onclick = function(event) {
        // Close modals when clicking overlay
        if (event.target.classList && event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
        // Close actions dropdowns when clicking outside
        if (!event.target.closest || !event.target.closest('.actions-dropdown')) {
            document.querySelectorAll('.actions-dropdown.open').forEach(function(d){ d.classList.remove('open'); d.querySelector('.actions-btn').setAttribute('aria-expanded','false'); d.querySelector('.actions-menu').setAttribute('aria-hidden','true'); });
        }
    }

    // Attach toggle handlers to .actions-btn (handles dynamic rows too)
    document.addEventListener('click', function(e){
        var btn = e.target.closest && e.target.closest('.actions-btn');
        if (!btn) return;
        e.stopPropagation();
        var wrapper = btn.closest('.actions-dropdown');
        var open = wrapper.classList.toggle('open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        var menu = wrapper.querySelector('.actions-menu');
        menu.setAttribute('aria-hidden', open ? 'false' : 'true');
        // Position the menu as fixed so it's not clipped by table overflow containers
        if (open) {
            // ensure menu is visible to measure
            // compute button rect and place menu below it, aligning right edge
            var rect = btn.getBoundingClientRect();
            // allow menu to render then measure width
            // set temporary visibility to compute size
            menu.style.position = 'fixed';
            menu.style.top = (rect.bottom + 6) + 'px';
            // place menu so its right aligns with button right
            // try to read menu width; fallback to 220
            var mw = menu.offsetWidth || 220;
            var left = rect.right - mw;
            // ensure it stays within viewport
            var vw = Math.max(document.documentElement.clientWidth || 0, window.innerWidth || 0);
            if (left + mw > vw - 8) left = Math.max(8, vw - mw - 8);
            if (left < 8) left = 8;
            menu.style.left = left + 'px';
        } else {
            // clear inline positioning
            menu.style.position = '';
            menu.style.top = '';
            menu.style.left = '';
        }
    });

    /* Resizable table and search - applies to tables wrapped in .resizable-table */
    (function(){
        // Column resizer
        function makeResizable(tableWrapper){
            var table = tableWrapper.querySelector('table');
            if (!table) return;
            var ths = table.querySelectorAll('th');
            // Ensure initial widths
            ths.forEach(function(th){ if (!th.style.width) th.style.width = (th.offsetWidth) + 'px'; });
            // add resizers except for the last header
            for (var i=0;i<ths.length-1;i++){
                (function(i){
                    var th = ths[i];
                    var resizer = document.createElement('div');
                    resizer.className = 'resizer';
                    th.appendChild(resizer);
                    var startX, startWidth;
                    function onMouseMove(e){
                        var dx = e.clientX - startX;
                        th.style.width = Math.max(40, startWidth + dx) + 'px';
                    }
                    function onMouseUp(){
                        document.removeEventListener('mousemove', onMouseMove);
                        document.removeEventListener('mouseup', onMouseUp);
                    }
                    resizer.addEventListener('mousedown', function(e){
                        e.preventDefault();
                        startX = e.clientX;
                        startWidth = th.offsetWidth;
                        document.addEventListener('mousemove', onMouseMove);
                        document.addEventListener('mouseup', onMouseUp);
                    });
                })(i);
            }
        }

        // initialize existing wrappers
        document.querySelectorAll('.resizable-table').forEach(makeResizable);

        // Generic search/filter for tables: any input with class 'search' will filter the nearest .table-responsive tbody rows
        document.querySelectorAll('.search').forEach(function(input){
            input.addEventListener('input', function(){
                var q = this.value.trim().toLowerCase();
                var container = this.closest('.table-container') || this.closest('.card') || document;
                var wrapper = container.querySelector('.table-responsive');
                // fallback: try global wrapper ids if present
                if (!wrapper) {
                    var id = this.id;
                    if (id && document.getElementById(id.replace(/-search$/, '-wrapper'))) wrapper = document.getElementById(id.replace(/-search$/, '-wrapper'));
                }
                if (!wrapper) return;
                var rows = wrapper.querySelectorAll('tbody tr');
                rows.forEach(function(r){
                    var text = r.textContent.toLowerCase();
                    r.style.display = q === '' || text.indexOf(q) !== -1 ? '' : 'none';
                });
            });
        });
    })();
    </script>
</body>
</html>