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
  </script>
</body>
</html>