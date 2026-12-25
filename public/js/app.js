// ES6 JavaScript: let/const, arrow functions, template literals, DOM & Events
document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Navigation Toggle
    const navToggle = document.getElementById('navToggle');
    const navLinks = document.getElementById('navLinks');
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', () => {
            navLinks.classList.toggle('open');
        });
    }

    // 2. Helper function for showing validation errors
    const setError = (id, msg) => {
        const el = document.getElementById(id);
        if (el) el.textContent = msg;
    };

    // 3. Client-side Validation: Registration Form
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', (e) => {
            let valid = true;
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const phone = document.getElementById('phone').value.trim();
            const pass = document.getElementById('password').value;
            const confirm = document.getElementById('password_confirmation').value;

            const checks = [
                { cond: name.length < 2, id: 'nameError', msg: 'Please enter your full name.' },
                { cond: !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email), id: 'emailError', msg: 'Enter a valid email address.' },
                { cond: !/^[0-9]{10,15}$/.test(phone), id: 'phoneError', msg: 'Enter a 10 to 15 digit phone number.' },
                { cond: pass.length < 6, id: 'passwordError', msg: 'Password must be at least 6 characters.' },
                { cond: pass !== confirm, id: 'confirmError', msg: 'Passwords do not match.' },
            ];

            checks.forEach(({ cond, id, msg }) => {
                setError(id, cond ? msg : '');
                if (cond) valid = false;
            });

            if (!valid) e.preventDefault();
        });
    }

    // 4. Client-side Validation: Complaint Form
    const complaintForm = document.getElementById('complaintForm');
    if (complaintForm) {
        complaintForm.addEventListener('submit', (e) => {
            let valid = true;
            const title = document.getElementById('title').value.trim();
            const desc = document.getElementById('description').value.trim();
            const category = document.getElementById('category_name').value;
            const location = document.getElementById('location').value.trim();

            if (title.length < 5) { setError('titleError', 'Title must be at least 5 characters.'); valid = false; } else { setError('titleError', ''); }
            if (desc.length < 15) { setError('descError', 'Please provide at least 15 characters describing the issue.'); valid = false; } else { setError('descError', ''); }
            if (!category) { setError('categoryError', 'Please select or AI-suggest a category.'); valid = false; } else { setError('categoryError', ''); }
            if (location.length < 3) { setError('locationError', 'Location is required.'); valid = false; } else { setError('locationError', ''); }

            if (!valid) e.preventDefault();
        });
    }

    // 5. AI Complaint Classification via Laravel Backend (API Key stays on Server)
    const aiBtn = document.getElementById('aiClassifyBtn');
    const aiResultBox = document.getElementById('aiResultBox');

    if (aiBtn && aiResultBox) {
        aiBtn.addEventListener('click', async () => {
            const title = document.getElementById('title').value.trim();
            const description = document.getElementById('description').value.trim();

            if (title.length < 3 || description.length < 10) {
                aiResultBox.classList.remove('hidden');
                aiResultBox.innerHTML = '<strong>Tip:</strong> Enter a short title and at least 10 characters in the description first.';
                return;
            }

            aiBtn.disabled = true;
            aiBtn.textContent = 'Analyzing with AI...';
            aiResultBox.classList.remove('hidden');
            aiResultBox.textContent = 'Contacting server-side AI classifier...';

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                const response = await fetch(aiBtn.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ title, description }),
                });

                const data = await response.json();
                if (!response.ok || !data.ok) {
                    throw new Error(data.message || 'Classification failed.');
                }

                const { category, priority, reason, source } = data.suggestion;

                // Update dropdowns and hidden input dynamically
                const categorySelect = document.getElementById('category_name');
                const prioritySelect = document.getElementById('priority');
                const aiHidden = document.getElementById('ai_suggested_category');

                if (categorySelect) categorySelect.value = category;
                if (prioritySelect) prioritySelect.value = priority;
                if (aiHidden) aiHidden.value = category;

                aiResultBox.innerHTML = `
                    <strong>AI Suggested Category:</strong> ${category} &bull;
                    <strong>Priority:</strong> ${priority}<br>
                    <span>${reason}</span><br>
                    <small class="muted">Engine: ${source}</small>
                `;
            } catch (err) {
                aiResultBox.innerHTML = `<span style="color:#dc2626;">Error: ${err.message}</span>`;
            } finally {
                aiBtn.disabled = false;
                aiBtn.innerHTML = '&#10024; Suggest Category with AI';
            }
        });
    }
});
