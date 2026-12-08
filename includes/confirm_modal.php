  <!-- Modal Konfirmasi Hapus / Aksi Sensitif -->
  <div id="confirmModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-slate-200 space-y-4">
      <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
      </div>
      <div>
        <h3 id="confirmTitle" class="text-base font-extrabold text-slate-900">Konfirmasi Aksi</h3>
        <p id="confirmText" class="text-xs text-slate-500 mt-1 leading-relaxed">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
      </div>
      <div class="flex gap-2.5 pt-1">
        <button id="confirmCancel" type="button" class="flex-1 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50">Batal</button>
        <a id="confirmOk" href="#" class="flex-1 text-center py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-sm">Ya, Lanjutkan</a>
      </div>
    </div>
  </div>
  <script>
    (function(){
      var modal = document.getElementById('confirmModal');
      var okBtn = document.getElementById('confirmOk');
      var cancelBtn = document.getElementById('confirmCancel');
      var titleEl = document.getElementById('confirmTitle');
      var textEl = document.getElementById('confirmText');
      document.querySelectorAll('[data-confirm]').forEach(function(el){
        el.addEventListener('click', function(e){
          e.preventDefault();
          okBtn.href = el.getAttribute('href');
          titleEl.textContent = el.getAttribute('data-confirm-title') || 'Konfirmasi';
          textEl.textContent = el.getAttribute('data-confirm');
          modal.classList.remove('hidden');
          modal.classList.add('flex');
        });
      });
      if (cancelBtn) cancelBtn.addEventListener('click', function(){ modal.classList.add('hidden'); modal.classList.remove('flex'); });
      var mBtn = document.getElementById('mobileMenuBtn');
      var mNav = document.getElementById('mobileMenu');
      if (mBtn && mNav) mBtn.addEventListener('click', function(){ mNav.classList.toggle('hidden'); });
    })();
  </script>
