</main>

  <footer class="relative z-10 text-center text-pink-500 pb-8 text-sm">
    ( made with 💗 & PHP · happy holidays 🎁 )
  </footer>

  <script>
    // New entry popup modal
    const newModal = document.getElementById('newModal');
    const closeModalBtn = document.getElementById('closeModalBtn');
    const openBtns = document.querySelectorAll('[data-open-modal]');

    function openNewModal() {
      if (!newModal) return;
      newModal.classList.remove('hidden');
      document.getElementById('title')?.focus();
    }

    function closeNewModal() {
      if (!newModal) return;
      newModal.classList.add('hidden');
    }

    openBtns.forEach((btn) => btn.addEventListener('click', openNewModal));
    closeModalBtn?.addEventListener('click', closeNewModal);

    newModal?.addEventListener('click', (e) => {
      if (e.target === newModal) {
        closeNewModal();
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && newModal && !newModal.classList.contains('hidden')) {
        closeNewModal();
      }
    });

    // Toggle Read / Search results container
    const readSection = document.getElementById('readSection');
    const readToggleBtns = document.querySelectorAll('[data-toggle-read]');

    readToggleBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        if (!readSection) return;
        const isNowHidden = readSection.classList.toggle('hidden');
        btn.setAttribute('aria-expanded', String(!isNowHidden));
        if (!isNowHidden) {
          readSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    });
  </script>
</body>
</html>