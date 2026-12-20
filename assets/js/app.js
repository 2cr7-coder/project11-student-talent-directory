/* ==========================================================================
   assets/js/app.js
   --------------------------------------------------------------------------
   @file assets/js/app.js
   @author Youssef Hazem
   @part Front-end behaviour: form validation, live search, delete modal and counters.

   All of the project's JavaScript lives here. It is loaded at the end of the
   page, after the HTML, so every element it looks for already exists.

   What it does:
     1. Bootstrap-style form validation (plus two rules HTML cannot express:
        a letters-only name and "tick at least one skill / club")
     2. Live search: the table reloads 400 ms after the admin stops typing
     3. Filters submit themselves when the admin changes a dropdown
     4. Fills in the delete-confirmation modal before it opens
     5. Counters for the ticked skills and clubs, and for the bio length
   ========================================================================== */

(function () {
    'use strict';

    /* ---------------------------------------------------------------------
       1. Form validation
       ---------------------------------------------------------------------
       Every form marked .needs-validation is checked in the browser first.
       If a field is wrong we stop the submit and let Bootstrap paint the
       field red with the message from .invalid-feedback.
       The server checks everything again in PHP: this layer is convenience,
       not security.
    --------------------------------------------------------------------- */
    var forms = document.querySelectorAll('.needs-validation');

    Array.prototype.forEach.call(forms, function (form) {
        form.addEventListener('submit', function (event) {
            var valid = true;

            // --- name: letters (any language), spaces, apostrophes, hyphens
            var nameField = form.querySelector('[data-name-field]');
            if (nameField) {
                var nameValue = nameField.value.trim();
                var nameOk = false;

                try {
                    // Unicode-aware: accepts Arabic names as well as English.
                    nameOk = /^[\p{L}\p{M}][\p{L}\p{M}' .-]{1,99}$/u.test(nameValue);
                } catch (error) {
                    // Older browser without Unicode property escapes: fall back
                    // to "at least two characters and no digits".
                    nameOk = nameValue.length >= 2 && !/\d/.test(nameValue);
                }

                nameField.setCustomValidity(nameOk ? '' : 'invalid');
                if (!nameOk) {
                    valid = false;
                }
            }

            // --- at least one skill and one club must be ticked
            var groups = form.querySelectorAll('[data-require-one]');
            Array.prototype.forEach.call(groups, function (group) {
                var checked = group.querySelectorAll('input[type="checkbox"]:checked').length > 0;
                var errorBox = document.getElementById(
                    group.id === 'skillGroup' ? 'skillError' : 'clubError'
                );

                if (!checked) {
                    valid = false;
                    group.classList.add('is-invalid-group');
                    if (errorBox) {
                        errorBox.textContent = group.getAttribute('data-require-one');
                        errorBox.hidden = false;
                    }
                } else {
                    group.classList.remove('is-invalid-group');
                    if (errorBox) {
                        errorBox.hidden = true;
                    }
                }
            });

            // --- native HTML checks (required, type=email, pattern, maxlength)
            if (!form.checkValidity()) {
                valid = false;
            }

            form.classList.add('was-validated');

            if (!valid) {
                event.preventDefault();
                event.stopPropagation();

                var firstBad = form.querySelector(':invalid, .is-invalid-group');
                if (firstBad) {
                    firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (typeof firstBad.focus === 'function') {
                        firstBad.focus({ preventScroll: true });
                    }
                }
            }
        }, false);
    });

    /* ---------------------------------------------------------------------
       2. Live search on the table
       ---------------------------------------------------------------------
       Typing in the search box submits the filter form after a short pause,
       so the table filters without the admin pressing "Filter".
    --------------------------------------------------------------------- */
    var searchBox = document.querySelector('[data-live-search]');

    if (searchBox) {
        var timer = null;

        searchBox.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(function () {
                var form = searchBox.closest('form');
                if (form) {
                    form.submit();
                }
            }, 400);
        });
    }

    /* ---------------------------------------------------------------------
       3. Dropdown filters apply immediately
    --------------------------------------------------------------------- */
    Array.prototype.forEach.call(document.querySelectorAll('[data-auto-submit]'), function (select) {
        select.addEventListener('change', function () {
            var form = select.closest('form');
            if (form) {
                form.submit();
            }
        });
    });

    /* ---------------------------------------------------------------------
       4. Delete confirmation modals
       ---------------------------------------------------------------------
       One modal is reused for every row. The button that opens it carries the
       id and the name in data- attributes; Bootstrap fires 'show.bs.modal'
       and we copy them into the form inside the modal, so nothing is deleted
       until the admin presses "Yes, delete".
    --------------------------------------------------------------------- */
    var deleteModal = document.getElementById('deleteModal');

    if (deleteModal) {
        deleteModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            if (!button) {
                return;
            }

            var id = button.getAttribute('data-student-id');
            var name = button.getAttribute('data-student-name');

            var nameTarget = deleteModal.querySelector('#deleteStudentName');
            var idTarget = deleteModal.querySelector('#deleteStudentId');

            if (nameTarget && name) {
                nameTarget.textContent = name;
            }
            if (idTarget && id) {
                idTarget.value = id;
            }
        });

        // Clear the id again when the modal closes, so a stale id can never be
        // submitted by a second click.
        deleteModal.addEventListener('hidden.bs.modal', function () {
            var idTarget = deleteModal.querySelector('#deleteStudentId');
            if (idTarget) {
                idTarget.value = '';
            }
        });
    }

    // Same idea for the skill/club modal on skills.php and clubs.php.
    var entityModal = document.getElementById('entityDeleteModal');

    if (entityModal) {
        entityModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            if (!button) {
                return;
            }

            var id = button.getAttribute('data-entity-id');
            var name = button.getAttribute('data-entity-name');

            var nameTarget = entityModal.querySelector('#entityDeleteName');
            var idTarget = entityModal.querySelector('#entityDeleteId');

            if (nameTarget && name) {
                nameTarget.textContent = name;
            }
            if (idTarget && id) {
                idTarget.value = id;
            }
        });
    }

    /* ---------------------------------------------------------------------
       5. Small live counters
    --------------------------------------------------------------------- */
    function countChecked(inputs, outputId) {
        var output = document.getElementById(outputId);
        if (!output) {
            return;
        }

        function update() {
            var checked = 0;
            Array.prototype.forEach.call(inputs, function (input) {
                if (input.checked) {
                    checked += 1;
                }
            });
            output.textContent = String(checked);
        }

        Array.prototype.forEach.call(inputs, function (input) {
            input.addEventListener('change', update);
        });

        update();
    }

    countChecked(document.querySelectorAll('input[name="skills[]"]'), 'skillCount');
    countChecked(document.querySelectorAll('input[name="clubs[]"]'), 'clubCount');

    // Bio character counter
    var bio = document.getElementById('bio');
    var bioCount = document.getElementById('bioCount');

    if (bio && bioCount) {
        function updateBio() {
            bioCount.textContent = String(bio.value.length);
        }

        bio.addEventListener('input', updateBio);
        updateBio();
    }
})();
