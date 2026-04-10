// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Recipients filter and selection for the course message form.
 *
 * @module     local_coursemessage/recipients_filter
 * @copyright  2026 Moodle Estudio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Initialise the recipients filter.
 */
export const init = () => {
    const roleFilter = document.getElementById('id_rolefilter');
    const userSearch = document.getElementById('id_usersearch');
    const recipientsList = document.getElementById('recipients-list');
    const selectedCount = document.getElementById('selected-count');
    const btnSelectAll = document.getElementById('btn-selectall');
    const btnDeselectAll = document.getElementById('btn-deselectall');

    if (!recipientsList) {
        return;
    }

    /**
     * Update visibility of recipient items based on role filter and search text.
     */
    const updateVisibility = () => {
        const role = roleFilter ? roleFilter.value : '';
        const search = userSearch ? userSearch.value.toLowerCase() : '';
        let count = 0;

        recipientsList.querySelectorAll('.recipient-item').forEach((item) => {
            const cb = item.querySelector('.recipient-cb');
            const roles = (item.getAttribute('data-roles') || '').split(',');
            const fullname = item.getAttribute('data-fullname') || '';

            const roleMatch = !role || roles.indexOf(role) !== -1;
            const searchMatch = !search || fullname.indexOf(search) !== -1;

            item.style.display = (roleMatch && searchMatch) ? '' : 'none';

            if (cb && cb.checked) {
                count++;
            }
        });

        if (selectedCount) {
            selectedCount.textContent = count + ' seleccionado(s)';
        }
    };

    if (roleFilter) {
        roleFilter.addEventListener('change', updateVisibility);
    }
    if (userSearch) {
        userSearch.addEventListener('input', updateVisibility);
    }

    if (btnSelectAll) {
        btnSelectAll.addEventListener('click', () => {
            recipientsList.querySelectorAll('.recipient-item').forEach((item) => {
                if (item.style.display !== 'none') {
                    const cb = item.querySelector('.recipient-cb');
                    if (cb) {
                        cb.checked = true;
                    }
                }
            });
            updateVisibility();
        });
    }

    if (btnDeselectAll) {
        btnDeselectAll.addEventListener('click', () => {
            recipientsList.querySelectorAll('.recipient-cb').forEach((cb) => {
                cb.checked = false;
            });
            updateVisibility();
        });
    }

    recipientsList.addEventListener('change', (e) => {
        if (e.target.classList.contains('recipient-cb')) {
            updateVisibility();
        }
    });

    updateVisibility();
};
