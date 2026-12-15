(() => {
    const categorySelect = document.querySelector('#leaderboard-category[data-autosubmit="true"]');
    if (categorySelect) {
        categorySelect.addEventListener('change', () => {
            const form = categorySelect.closest('form');
            if (form) {
                form.submit();
            }
        });
    }

    const track = document.querySelector('#leaderboard-track');
    const limitSelect = document.querySelector('#leaderboard-limit');
    const previousButton = document.querySelector('#leaderboard-previous');
    const nextButton = document.querySelector('#leaderboard-next');
    const range = document.querySelector('#leaderboard-range');

    if (!track || !limitSelect || !previousButton || !nextButton || !range) {
        return;
    }

    const cards = [...track.querySelectorAll('[data-leaderboard-index]')];
    let page = 0;

    const updatePage = () => {
        const limit = Number(limitSelect.value);
        const start = page * limit;
        const end = Math.min(start + limit, cards.length);

        cards.forEach((card, index) => {
            card.hidden = index < start || index >= end;
        });

        track.scrollTop = 0;
        previousButton.disabled = page === 0;
        nextButton.disabled = end >= cards.length;
        range.textContent = cards.length === 0
            ? 'Aucun joueur à afficher.'
            : `Affichage ${start + 1} à ${end} sur ${cards.length}`;
    };

    previousButton.addEventListener('click', () => {
        if (page > 0) {
            page--;
            updatePage();
        }
    });
    nextButton.addEventListener('click', () => {
        if ((page + 1) * Number(limitSelect.value) < cards.length) {
            page++;
            updatePage();
        }
    });
    limitSelect.addEventListener('change', () => {
        page = 0;
        updatePage();
    });

    updatePage();
})();
