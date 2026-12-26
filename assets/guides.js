(() => {
  const grid = document.querySelector('#guide-grid');
  const controls = document.querySelector('.guide-filters');
  const search = document.querySelector('#guide-search');
  const category = document.querySelector('#guide-category');
  const results = document.querySelector('#guide-results');
  if (!grid || !controls || !search || !category || !results) return;
  const cards = [...grid.querySelectorAll('.guide-card')];
  const categories = [...new Set(cards.map(card => card.dataset.category).filter(Boolean))].sort();
  for (const name of categories) category.add(new Option(name, name));
  function filter() {
    const terms = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
    let count = 0;
    for (const card of cards) {
      const matches = terms.every(term => card.textContent.toLowerCase().includes(term)) &&
        (!category.value || card.dataset.category === category.value);
      card.hidden = !matches;
      if (matches) count++;
    }
    results.textContent = count === 0 ? 'No guides match your search. Try a different topic or category.' :
      `${count} guide${count === 1 ? '' : 's'} found`;
  }
  search.addEventListener('input', filter);
  category.addEventListener('change', filter);
  controls.hidden = false;
  results.hidden = false;
  filter();
})();
