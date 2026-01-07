</div> <!-- end flex container -->

  <script>
    // Close modals with ESC key
    window.addEventListener('keydown', (e) => { 
      if(e.key === 'Escape') {
        document.querySelectorAll('[id^="modal-"]').forEach(m => m.classList.add('hidden'));
      }
    });
    
    // Highlight animation for search results
    document.addEventListener("DOMContentLoaded", () => {
      const urlParams = new URLSearchParams(window.location.search);
      const highlightId = urlParams.get("view") || urlParams.get("item");

      if (highlightId) {
        const row = document.getElementById("row-" + highlightId);
        if (row) {
          row.classList.add("highlight-row");
          row.scrollIntoView({ behavior: "smooth", block: "center" });
        }
      }
    });

    // Auto-hide flash messages after 5 seconds
    const flashMsg = document.querySelector('.flash-message');
    if (flashMsg) {
      setTimeout(() => {
        flashMsg.style.opacity = '0';
        setTimeout(() => flashMsg.remove(), 300);
      }, 5000);
    }
  </script>
</body>
</html>