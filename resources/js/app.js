import Sortable from 'sortablejs';

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function relabelBadges(list, priorities) {
    Object.entries(priorities).forEach(([taskId, priority]) => {
        list.querySelector(`[data-task-id="${taskId}"] [data-priority]`).textContent = priority;
    });
}

async function saveOrder(list) {
    const tasks = [...list.querySelectorAll('[data-task-id]')].map((item) => item.dataset.taskId);

    try {
        const response = await fetch(list.dataset.reorderUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ project_id: list.dataset.projectId, tasks }),
        });

        if (!response.ok) {
            throw new Error(`Reordering failed with status ${response.status}.`);
        }

        const { priorities } = await response.json();

        relabelBadges(list, priorities);
    } catch (error) {
        // The page no longer reflects the database, so rebuild it from the server.
        console.error(error);
        window.location.reload();
    }
}

function enableDragAndDrop() {
    const list = document.querySelector('[data-task-list]');

    if (!list) {
        return;
    }

    Sortable.create(list, {
        animation: 150,
        handle: '[data-drag-handle]',
        ghostClass: 'opacity-40',
        onEnd: (event) => {
            if (event.oldIndex !== event.newIndex) {
                saveOrder(list);
            }
        },
    });
}

function enableInlineEditing() {
    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-edit-toggle]');

        if (toggle) {
            const form = document.getElementById(toggle.dataset.editToggle);
            form.hidden = !form.hidden;

            if (form.hidden) {
                form.reset();
            } else {
                form.querySelector('[name="name"]').focus();
            }

            return;
        }

        const cancel = event.target.closest('[data-edit-cancel]');

        if (cancel) {
            const form = cancel.closest('form');
            form.reset();
            form.hidden = true;
        }
    });
}

function confirmDestructiveSubmits() {
    document.addEventListener('submit', (event) => {
        const message = event.target.dataset.confirm;

        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });
}

/**
 * Switch projects on selection, leaving the submit button for browsers
 * without JavaScript.
 */
function enableProjectSwitcher() {
    document.querySelectorAll('[data-auto-submit]').forEach((select) => {
        select.addEventListener('change', () => select.form.requestSubmit());
        select.form.querySelector('[data-submit-fallback]')?.remove();
    });
}

enableDragAndDrop();
enableInlineEditing();
confirmDestructiveSubmits();
enableProjectSwitcher();
