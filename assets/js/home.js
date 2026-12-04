const courseCards = [...document.querySelectorAll('.course-card')];
const searchInput = document.querySelector('#course-search');
const regionFilter = document.querySelector('#region-filter');
const categoryFilter = document.querySelector('#category-filter');

function filterCourses() {
    document.querySelectorAll('[data-region-value]').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.regionValue === regionFilter.value)));
    const query = searchInput.value.trim().toLocaleLowerCase();
    let count = 0;
    courseCards.forEach(card => {
        const searchable = card.dataset.search.toLocaleLowerCase();
        const matches = searchable.includes(query)
            && (regionFilter.value === 'all' || card.dataset.region === regionFilter.value)
            && (categoryFilter.value === 'all' || card.dataset.category === categoryFilter.value);
        card.hidden = !matches;
        if (matches) count++;
    });
    document.querySelectorAll('[data-course-section]').forEach(section => {
        section.hidden = ![...section.querySelectorAll('.course-card')].some(card => !card.hidden);
    });
    const thailand = regionFilter.value === 'Thailand';
    const results = document.querySelector('#course-results');
    results.textContent = `${count} ${count === 1 ? 'course' : 'courses'}`;
    results.hidden = thailand && count === 0;
    const empty = document.querySelector('#course-empty');
    empty.hidden = count !== 0;
    empty.querySelector('h3').textContent = thailand ? 'Coming soon' : 'No courses found';
    empty.querySelector('p').textContent = thailand
        ? 'Thailand courses will be available soon.'
        : 'Try another search or clear the filters to see all courses.';
}

searchInput.addEventListener('input', filterCourses);

regionFilter.addEventListener('change', filterCourses);

categoryFilter.addEventListener('change', filterCourses);

document.querySelector('#reset-filters').addEventListener('click', () => {
    searchInput.value = '';
    regionFilter.value = regionFilter.dataset.defaultRegion || 'all';
    categoryFilter.value = 'all';
    regionFilter.dispatchEvent(new Event('change'));
    categoryFilter.dispatchEvent(new Event('change'));
    filterCourses();
    searchInput.focus();
});

filterCourses();

document.querySelectorAll('[data-region-value]').forEach(button => {
    button.addEventListener('click', () => {
        regionFilter.value = button.dataset.regionValue;
        regionFilter.dispatchEvent(new Event('change'));
    });
});
