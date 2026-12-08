import './stimulus_bootstrap.js';

/*
 * Main JavaScript entry point for Knowledge Learning.
 * AssetMapper loads the styles through the Twig importmap.
 */

// Load common styles.
import './styles/app.css';

// Load visitor homepage styles.
import './styles/visitor.css';

// Load registration page styles.
import './styles/register.css';

// Load login page styles.
import './styles/login.css';

// Load member homepage styles.
import './styles/member.css';

// Load training catalogue styles.
import './styles/formations.css';

// Load shopping cart styles.
import './styles/cart.css';

// Load purchased formations page styles.
import './styles/mes_formations.css';

// Load lesson page styles.
import './styles/lesson.css';

// Load certificates page styles.
import './styles/certificates.css';

// Load account page styles.
import './styles/account.css';

// Load shared administration styles.
import './styles/admin.css';

// Load administrator dashboard styles.
import './styles/admin_dashboard.css';

// Load administration formations page styles.
import './styles/admin_formations.css';

// Load administration users page styles.
import './styles/admin_users.css';

// Load administration purchases page styles.
import './styles/admin_purchases.css';

/* =========================================
   LESSON FORM - DEPENDENT SELECT FIELDS
   ========================================= */

// Filter cursus options according to the selected theme.
function filterLessonCursus() {
    const themeSelect = document.getElementById('lesson_theme');
    const cursusSelect = document.getElementById('lesson_cursus');

    // Run only on the lesson creation or editing form.
    if (!themeSelect || !cursusSelect) {
        return;
    }

    const selectedTheme = themeSelect.value;
    const selectedCursus = cursusSelect.value;

    // Track whether the selected cursus belongs to the selected theme.
    let validSelection = false;

    // Filter all cursus options.
    Array.from(cursusSelect.options).forEach((option) => {

        // Keep the placeholder available.
        if (option.value === '') {
            return;
        }

        const belongsToTheme =
            selectedTheme !== '' &&
            option.dataset.themeId === selectedTheme;

        // Hide and disable cursus belonging to other themes.
        option.hidden = !belongsToTheme;
        option.disabled = !belongsToTheme;

        if (belongsToTheme && option.value === selectedCursus) {
            validSelection = true;
        }
    });

    // Reset the cursus selection when it no longer matches the theme.
    cursusSelect.value = validSelection ? selectedCursus : '';

    // Disable cursus selection until a theme is selected.
    cursusSelect.disabled = selectedTheme === '';
}

// Update cursus options when the administrator changes the theme.
document.addEventListener('change', (event) => {
    if (event.target.id === 'lesson_theme') {
        filterLessonCursus();
    }
});

// Initialize the form after a normal page load.
document.addEventListener('DOMContentLoaded', filterLessonCursus);

// Initialize the form after Turbo navigation.
document.addEventListener('turbo:load', filterLessonCursus);

// Reinitialize the form after Turbo renders a response.
document.addEventListener('turbo:render', filterLessonCursus);

// Initialize immediately if the document is already available.
filterLessonCursus();

console.log('Knowledge Learning assets loaded.');