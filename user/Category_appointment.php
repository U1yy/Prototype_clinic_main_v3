<?php
// Partial: Category buttons for appointment form
// Output a category grid (no <html> wrapper) so this file can be included into the main appointment page.
$categories = [
  'Vaccine', 'Check up', 'Reschedule', 'Pediatric Care',
  'Follow up check up', 'Emergency', 'Screening', 'Other'
];
?>

<div class="category-section">
  <h2>Choose Category:</h2>
  <div class="category-grid">
    <?php foreach ($categories as $cat): ?>
      <button type="button" class="category-button" onclick="selectCategory('<?php echo addslashes($cat); ?>', this)"><?php echo htmlspecialchars($cat); ?></button>
    <?php endforeach; ?>
  </div>
  <input type="hidden" name="category" id="selectedCategory">
</div>

<script>
function selectCategory(category, btn) {
    // Set the hidden input value
    document.getElementById('selectedCategory').value = category;

    // Remove 'active' class from all buttons
    document.querySelectorAll('.category-button').forEach(b => b.classList.remove('active'));

    // Add 'active' class to the clicked button
    btn.classList.add('active');
}
</script>
