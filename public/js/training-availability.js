document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-availability-editor]').forEach((editor) => {
        const rows = editor.querySelector('[data-availability-rows]');
        const template = editor.querySelector('[data-availability-template]');
        const addButton = editor.querySelector('[data-add-availability]');

        if (!rows || !template || !addButton) {
            return;
        }

        const reindex = () => {
            rows.querySelectorAll('[data-availability-row]').forEach((row, index) => {
                row.querySelectorAll('[name]').forEach((field) => {
                    field.name = field.name.replace(/availability\[\d+\]/, `availability[${index}]`);
                });
                row.querySelectorAll('[id]').forEach((field) => {
                    field.id = field.id
                        .replace(/Day\d+(Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Sunday)$/, `Day${index}$1`)
                        .replace(/(Start|End)\d+$/, `$1${index}`);
                });
                row.querySelectorAll('label[for]').forEach((label) => {
                    label.htmlFor = label.htmlFor
                        .replace(/Day\d+(Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Sunday)$/, `Day${index}$1`)
                        .replace(/(Start|End)\d+$/, `$1${index}`);
                });
            });
        };

        const updateOvernight = (row) => {
            const start = row.querySelector('input[name$="[start]"]')?.value;
            const end = row.querySelector('input[name$="[end]"]')?.value;
            const hint = row.querySelector('[data-overnight-hint]');

            if (hint) {
                hint.hidden = !(start && end && end < start);
            }
        };

        ['input', 'change'].forEach((type) => {
            rows.addEventListener(type, (event) => {
                const row = event.target.closest('[data-availability-row]');

                if (row) {
                    updateOvernight(row);
                }
            });
        });

        rows.querySelectorAll('[data-availability-row]').forEach(updateOvernight);

        const comment = editor.querySelector('textarea[name="availability_comment"]');
        const readState = () => JSON.stringify({
            rows: [...rows.querySelectorAll('[data-availability-row]')].map((row) => ({
                days: [...row.querySelectorAll('input[type="checkbox"]:checked')].map((checkbox) => checkbox.value),
                start: row.querySelector('input[name$="[start]"]')?.value || '',
                end: row.querySelector('input[name$="[end]"]')?.value || '',
            })),
            comment: comment?.value || '',
        });
        const savedRows = rows.cloneNode(true);
        const savedState = readState();
        const savedComment = comment?.value || '';

        const restoreSavedState = () => {
            rows.querySelectorAll('input').forEach((input) => input._flatpickr?.destroy());
            rows.replaceChildren(...savedRows.cloneNode(true).childNodes);
            rows.querySelectorAll('[data-availability-row]').forEach(updateOvernight);

            if (comment) {
                comment.value = savedComment;
            }

            window.CZVRFormControls?.refresh(rows);
        };

        editor.closest('.modal')?.addEventListener('hide.bs.modal', (event) => {
            if (readState() === savedState) {
                return;
            }

            if (!window.confirm('Discard your unsaved changes?')) {
                event.preventDefault();

                return;
            }

            restoreSavedState();
        });

        addButton.addEventListener('click', () => {
            const index = rows.querySelectorAll('[data-availability-row]').length;
            rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index)));
            const newRow = rows.querySelector('[data-availability-row]:last-child');
            window.CZVRFormControls?.refresh(newRow);
            newRow?.querySelector('input[type="checkbox"]')?.focus();
        });

        rows.addEventListener('click', (event) => {
            const presetButton = event.target.closest('[data-days-preset]');

            if (presetButton) {
                const presets = {
                    weekdays: ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
                    weekend: ['saturday', 'sunday'],
                    all: ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'],
                };
                const selectedDays = presets[presetButton.dataset.daysPreset] || [];
                presetButton.closest('[data-availability-row]')
                    ?.querySelectorAll('input[type="checkbox"]')
                    .forEach((checkbox) => {
                        checkbox.checked = selectedDays.includes(checkbox.value);
                    });

                return;
            }

            const removeButton = event.target.closest('[data-remove-availability]');

            if (!removeButton || rows.querySelectorAll('[data-availability-row]').length === 1) {
                return;
            }

            removeButton.closest('[data-availability-row]')?.remove();
            reindex();
        });
    });
});
