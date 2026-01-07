<!-- GLOBAL SEARCH BOX -->
<div class="relative w-full mb-6">
  <div class="flex items-center bg-white border rounded-xl shadow-sm px-5 py-4 
              focus-within:ring-2 focus-within:ring-green-600 transition 
              max-w-3xl mx-auto w-full">
    
    <svg class="w-6 h-6 text-gray-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="m21 21-4.35-4.35m0 0a7.5 7.5 0 1 0-10.607-10.607 7.5 7.5 0 0 0 10.607 10.607z" />
    </svg>

    <input 
      id="globalSearchInput"
      type="text"
      placeholder="Search anything... (Patients, Staff, Inventory, Appointments)"
      class="w-full bg-transparent focus:outline-none text-lg"
      onkeyup="searchEverything()"
      autocomplete="off"
    >
  </div>

  <div id="searchResults"
       class="absolute left-1/2 -translate-x-1/2 mt-2 max-w-3xl w-full 
              bg-white shadow-2xl rounded-xl hidden max-h-96 overflow-y-auto 
              z-[999] border border-gray-200 animate-fade">
  </div>
</div>

<script>
function highlight(text, query) {
  const regex = new RegExp(`(${query})`, "gi");
  return text.replace(regex, "<span class='bg-yellow-200 font-semibold'>$1</span>");
}

function searchEverything() {
  const input = document.getElementById("globalSearchInput");
  const query = input.value.trim();
  const box = document.getElementById("searchResults");

  if (query.length < 2) {
    box.classList.add("hidden");
    box.innerHTML = "";
    return;
  }

  box.innerHTML = `
    <div class="p-4 text-gray-500 text-center animate-pulse">
      Searching...
    </div>
  `;
  box.classList.remove("hidden");

  fetch("search_admin.php?query=" + encodeURIComponent(query))
    .then(res => res.json())
    .then(data => {
      box.innerHTML = "";

      if (!Array.isArray(data) || data.length === 0) {
        box.innerHTML = `
          <div class="p-4 text-gray-600 italic text-center">
            No results found
          </div>
        `;
        return;
      }

      data.forEach(item => {
        const icon = {
          "Patient": "🧑‍⚕️",
          "Staff": "👨‍💼",
          "Inventory": "📦",
          "Appointment": "📅"
        }[item.category] || "🔍";

        box.innerHTML += `
          <div 
            onclick="window.location='${item.link}'"
            class="p-4 border-b hover:bg-gray-50 cursor-pointer transition flex gap-3"
          >
            <div class="text-2xl">${icon}</div>
            <div>
              <div class="text-xs font-semibold text-green-700 uppercase">${item.category}</div>
              <div class="text-lg font-medium text-gray-900">
                ${highlight(item.title, query)}
              </div>
              <div class="text-sm text-gray-600">
                ${highlight(item.description, query)}
              </div>
            </div>
          </div>
        `;
      });
    })
    .catch(() => {
      box.innerHTML = `
        <div class="p-4 text-red-600 text-center">
          Error loading results
        </div>
      `;
    });
}
</script>