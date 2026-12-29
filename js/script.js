// SwasthyaCare custom JavaScript (plain JS, no libraries)

document.addEventListener('DOMContentLoaded', function () {
    // 1. Symptom helper on the home page
    // Maps each chip to a department ID (only suggests a department, never a diagnosis)
    const symptomMap = {
        fever: 1,      // General medicine
        child: 2,      // Child health
        heart: 3,      // Heart
        skin: 4,       // Skin
        bones: 5,      // Bones and joints
        pregnancy: 6   // Women's health
    };

    const symptomChips = document.querySelectorAll('#symptomChips [data-symptom]');
    symptomChips.forEach(function (chip) {
        const key = chip.getAttribute('data-symptom');
        if (symptomMap[key]) {
            chip.setAttribute('href', 'doctors.php?department=' + symptomMap[key]);
        }
    });

    // 2. Live validation on the booking form (green border = valid, red border = invalid)
    const bookingForm = document.getElementById('bookingForm');
    if (bookingForm) {
        const nameInput = document.getElementById('patient_name');
        const phoneInput = document.getElementById('phone');
        const ageInput = document.getElementById('age');
        const dateInput = document.getElementById('appointment_date');
        const deptSelect = document.getElementById('department_id');
        const doctorSelect = document.getElementById('doctor_id');

        function setFieldState(input, errorId, isValid, message) {
            const errorEl = document.getElementById(errorId);
            if (isValid) {
                input.classList.add('is-valid');
                input.classList.remove('is-invalid');
                if (errorEl) errorEl.textContent = '';
            } else {
                input.classList.add('is-invalid');
                input.classList.remove('is-valid');
                if (errorEl) errorEl.textContent = message;
            }
        }

        if (nameInput) {
            nameInput.addEventListener('input', function () {
                const value = nameInput.value.trim();
                const ok = /^[A-Za-z ]{3,60}$/.test(value);
                setFieldState(nameInput, 'nameError', ok, 'Enter 3 to 60 letters and spaces only.');
            });
        }

        if (phoneInput) {
            phoneInput.addEventListener('input', function () {
                const value = phoneInput.value.trim();
                const ok = /^9[78][0-9]{8}$/.test(value);
                setFieldState(phoneInput, 'phoneError', ok, 'Enter 10 digits starting with 98 or 97.');
            });
        }

        if (ageInput) {
            ageInput.addEventListener('input', function () {
                const num = Number(ageInput.value);
                const ok = ageInput.value !== '' && Number.isInteger(num) && num >= 1 && num <= 120;
                setFieldState(ageInput, 'ageError', ok, 'Enter a valid age between 1 and 120.');
            });
        }

        if (dateInput) {
            dateInput.addEventListener('change', function () {
                const value = dateInput.value;
                if (!value) {
                    setFieldState(dateInput, 'dateError', false, 'Please choose a date.');
                    return;
                }
                const picked = new Date(value + 'T00:00:00');
                const today = new Date();
                today.setHours(0, 0, 0, 0);

                if (picked < today) {
                    setFieldState(dateInput, 'dateError', false, 'Date cannot be in the past.');
                } else if (picked.getDay() === 6) {
                    setFieldState(dateInput, 'dateError', false, 'Clinic is closed on Saturday. Please pick another day.');
                } else {
                    setFieldState(dateInput, 'dateError', true, '');
                }
            });
        }

        // 3. When the department changes, fetch() matching doctors from get_doctors.php
        if (deptSelect && doctorSelect) {
            deptSelect.addEventListener('change', function () {
                const deptId = deptSelect.value;
                doctorSelect.innerHTML = '<option value="">Loading doctors...</option>';

                fetch('get_doctors.php?department_id=' + encodeURIComponent(deptId))
                    .then(function (response) {
                        return response.json();
                    })
                    .then(function (doctors) {
                        doctorSelect.innerHTML = '<option value="">Choose a doctor</option>';
                        doctors.forEach(function (doc) {
                            const option = document.createElement('option');
                            option.value = doc.id;
                            option.textContent = doc.name;
                            doctorSelect.appendChild(option);
                        });
                    })
                    .catch(function () {
                        doctorSelect.innerHTML = '<option value="">Could not load doctors</option>';
                    });
            });
        }
    }

    // 4. Ask for confirmation before deleting any appointment
    const deleteForms = document.querySelectorAll('.delete-form');
    deleteForms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!confirm('Delete this appointment?')) {
                event.preventDefault();
            }
        });
    });
});
