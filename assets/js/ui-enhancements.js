// ui-enhancements.js — small interactive helpers: ripple, dropdown toggles, input focus classes
(function(){
  document.addEventListener('click', function(e){
    // ripple effect for elements with .ripple
    var btn = e.target.closest('.ripple');
    if(btn){
      var ink = document.createElement('span');
      ink.className = 'ink';
      var rect = btn.getBoundingClientRect();
      var size = Math.max(rect.width, rect.height);
      ink.style.width = ink.style.height = size + 'px';
      ink.style.left = (e.clientX - rect.left - size/2) + 'px';
      ink.style.top = (e.clientY - rect.top - size/2) + 'px';
      btn.appendChild(ink);
      setTimeout(function(){ ink.remove(); }, 650);
    }

    // dropdown toggles (elements with data-toggle="actions")
    var toggle = e.target.closest('[data-toggle="actions"]');
    if(toggle){
      var parent = toggle.closest('.actions-dropdown');
      if(parent) parent.classList.toggle('open');
    } else {
      // close any open dropdowns when clicking outside
      document.querySelectorAll('.actions-dropdown.open').forEach(function(dd){
        if(!dd.contains(e.target)) dd.classList.remove('open');
      });
    }
  });

  // add focused class to input parent for easier styling
  document.querySelectorAll('.form-control').forEach(function(input){
    input.addEventListener('focus', function(){
      input.closest('.input-with-label')?.classList.add('focused');
    });
    input.addEventListener('blur', function(){
      input.closest('.input-with-label')?.classList.remove('focused');
    });
  });

  // accessible keyboard toggles for actions-dropdown
  document.addEventListener('keydown', function(e){
    if(e.key === 'Escape') document.querySelectorAll('.actions-dropdown.open').forEach(function(dd){ dd.classList.remove('open'); });
  });
})();
