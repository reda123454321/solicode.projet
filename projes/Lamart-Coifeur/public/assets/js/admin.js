/* LAMARTI Admin dashboard interactions. Server-side RBAC remains authoritative. */
(() => {
    'use strict';

    const csrfToken = window.LAMARTI_CSRF || '';
    const api = async (route, options = {}) => {
        const response = await fetch('api.php?route=' + encodeURIComponent(route), {
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken,
                ...(options.headers || {})
            },
            ...options
        });
        const result = await response.json();
        if (!response.ok || result.success === false) {
            throw new Error(result.message || 'The request could not be completed.');
        }
        return result;
    };

    const feedback = (id, message, isError = false) => {
        const element = document.getElementById(id);
        if (!element) return;
        element.textContent = message;
        element.classList.toggle('is-error', isError);
    };

    const loadOverview = async () => {
        const result = await api('admin/overview');
        const values = [
            ['Clients', result.data.clients],
            ['Active Barbers', result.data.barbers],
            ['Active services', result.data.services],
            ['Pending appointments', result.data.pending_appointments]
        ];
        const container = document.querySelector('#admin-stats');
        container.replaceChildren();
        values.forEach(([label, value]) => {
            const card = document.createElement('article');
            card.className = 'app-card';
            const caption = document.createElement('span');
            caption.textContent = label;
            const number = document.createElement('strong');
            number.textContent = value;
            card.append(caption, number);
            container.append(card);
        });
    };

    const loadAppointments = async () => {
        const result = await api('admin/appointments');
        const body = document.querySelector('#admin-appointments');
        body.replaceChildren();
        if (!result.data.length) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 6;
            cell.textContent = 'No appointments have been submitted.';
            row.append(cell);
            body.append(row);
            return;
        }

        result.data.forEach((appointment) => {
            const row = document.createElement('tr');
            [appointment.client_name, appointment.service_name, appointment.barber_name, appointment.starts_at].forEach((value) => {
                const cell = document.createElement('td');
                cell.textContent = value;
                row.append(cell);
            });

            const statusCell = document.createElement('td');
            statusCell.textContent = appointment.status.replace('_', ' ');
            row.append(statusCell);

            const actionCell = document.createElement('td');
            const select = document.createElement('select');
            ['pending', 'confirmed', 'completed', 'cancelled', 'no_show'].forEach((status) => {
                const option = document.createElement('option');
                option.value = status;
                option.textContent = status.replace('_', ' ');
                option.selected = status === appointment.status;
                select.append(option);
            });
            select.addEventListener('change', async () => {
                try {
                    await api('admin/appointments/' + appointment.id + '/status', {
                        method: 'PATCH',
                        body: JSON.stringify({ status: select.value })
                    });
                    await loadAppointments();
                    await loadOverview();
                } catch (error) {
                    window.alert(error.message);
                }
            });
            actionCell.append(select);
            row.append(actionCell);
            body.append(row);
        });
    };

    const loadModeration = async () => {
        const container = document.querySelector('#admin-community-posts');
        if (!container) return;
        const result = await api('admin/community/posts');
        container.replaceChildren();
        if (!result.data.length) {
            container.textContent = 'There are no posts awaiting moderation.';
            return;
        }

        result.data.forEach((post) => {
            const item = document.createElement('article');
            item.className = 'admin-moderation-item';
            const content = document.createElement('p');
            content.textContent = post.body || '[Media post]';
            const meta = document.createElement('small');
            meta.textContent = post.author_name + ' · ' + post.created_at + ' · ' + post.status;
            const actions = document.createElement('div');
            actions.className = 'admin-moderation-actions';

            const publish = document.createElement('button');
            publish.className = 'button button-gold';
            publish.type = 'button';
            publish.textContent = 'Publish';
            publish.addEventListener('click', () => moderate(post.id, 'published'));

            const hide = document.createElement('button');
            hide.className = 'button-outline';
            hide.type = 'button';
            hide.textContent = 'Hide';
            hide.addEventListener('click', () => moderate(post.id, 'hidden'));

            const remove = document.createElement('button');
            remove.className = 'button-outline';
            remove.type = 'button';
            remove.textContent = 'Remove';
            remove.addEventListener('click', () => moderate(post.id, 'removed'));

            actions.append(publish, hide, remove);
            item.append(content, meta, actions);
            container.append(item);
        });
    };

    const moderate = async (postId, status) => {
        try {
            await api('admin/community/posts/' + postId + '/moderation', {
                method: 'PATCH',
                body: JSON.stringify({ status })
            });
            await loadModeration();
            await loadOverview();
        } catch (error) {
            window.alert(error.message);
        }
    };

    const bindCreateForm = (formId, route, feedbackId, successMessage) => {
        const form = document.getElementById(formId);
        form?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            const payload = Object.fromEntries(new FormData(form).entries());
            payload.is_active = form.querySelector('[name="is_active"]')?.checked ? 1 : 0;
            button.disabled = true;
            try {
                await api(route, { method: 'POST', body: JSON.stringify(payload) });
                feedback(feedbackId, successMessage);
                form.reset();
                await loadOverview();
            } catch (error) {
                feedback(feedbackId, error.message, true);
            } finally {
                button.disabled = false;
            }
        });
    };

    const bindBarberScheduleForm = (formId, endpoint, feedbackId, successMessage, transform = (value) => value) => {
        const form = document.getElementById(formId);
        form?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            const payload = transform(Object.fromEntries(new FormData(form).entries()));
            const barberId = payload.barber_id;
            delete payload.barber_id;
            if (payload.starts_at?.includes('T')) payload.starts_at = payload.starts_at.replace('T', ' ') + ':00';
            if (payload.ends_at?.includes('T')) payload.ends_at = payload.ends_at.replace('T', ' ') + ':00';
            button.disabled = true;
            try {
                await api('admin/barbers/' + barberId + '/' + endpoint, {
                    method: 'POST',
                    body: JSON.stringify(payload)
                });
                feedback(feedbackId, successMessage);
                form.reset();
            } catch (error) {
                feedback(feedbackId, error.message, true);
            } finally {
                button.disabled = false;
            }
        });
    };

    document.querySelector('#logout-button')?.addEventListener('click', async () => {
        try {
            await api('auth/logout', { method: 'POST', body: '{}' });
            window.location.href = 'account.php';
        } catch (error) {
            window.alert(error.message);
        }
    });

    bindCreateForm('service-form', 'admin/services', 'service-feedback', 'Service saved.');
    bindCreateForm('barber-form', 'admin/barbers', 'barber-feedback', 'Barber profile saved.');
    bindBarberScheduleForm('availability-form', 'availability', 'availability-feedback', 'Working hours saved.');
    bindBarberScheduleForm('timeoff-form', 'time-off', 'timeoff-feedback', 'Time off saved.');

    const loadAdminUsers = async () => {
        const panel = document.querySelector('#admin-access-panel');
        const select = document.querySelector('#admin-user-select');
        if (!panel || !select) return;

        try {
            const result = await api('admin/users');
            select.innerHTML = '<option value="">Choose an Admin</option>';
            result.data.forEach((admin) => {
                const option = document.createElement('option');
                option.value = admin.id;
                option.textContent = admin.full_name + ' — ' + admin.email + (Number(admin.is_super_admin) === 1 ? ' (Super-admin)' : '');
                option.dataset.permissions = admin.permissions || '';
                option.dataset.superAdmin = admin.is_super_admin;
                select.append(option);
            });
            select.addEventListener('change', () => {
                const selected = select.selectedOptions[0];
                const keys = (selected?.dataset.permissions || '').split(',').filter(Boolean);
                panel.querySelectorAll('input[name="permissions"]').forEach((checkbox) => {
                    checkbox.checked = Number(selected?.dataset.superAdmin) === 1 || keys.includes(checkbox.value);
                    checkbox.disabled = Number(selected?.dataset.superAdmin) === 1;
                });
            });
        } catch (error) {
            panel.hidden = true;
        }
    };

    document.querySelector('#admin-permissions-form')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const adminId = form.querySelector('[name="admin_id"]').value;
        const permissions = Array.from(form.querySelectorAll('input[name="permissions"]:checked')).map((input) => input.value);
        try {
            await api('admin/users/' + adminId + '/permissions', {
                method: 'POST',
                body: JSON.stringify({ permissions })
            });
            feedback('admin-permissions-feedback', 'Admin permissions updated.');
            await loadAdminUsers();
        } catch (error) {
            feedback('admin-permissions-feedback', error.message, true);
        }
    });

    const loadMedia = async () => {
        const container = document.querySelector('#admin-media-list');
        if (!container) return;
        const result = await api('admin/media');
        container.replaceChildren();
        result.data.forEach((asset) => {
            const item = document.createElement('div');
            item.className = 'admin-media-item';
            const link = document.createElement('a');
            link.href = 'media.php?id=' + encodeURIComponent(asset.id);
            link.target = '_blank';
            link.rel = 'noopener';
            link.textContent = 'Open ' + asset.category + ' #' + asset.id;
            const meta = document.createElement('small');
            meta.textContent = asset.mime_type + ' · ' + Math.round(Number(asset.file_size) / 1024) + ' KB · ' + asset.created_at;
            item.append(link, meta);
            container.append(item);
        });
        if (!result.data.length) container.textContent = 'No media has been uploaded yet.';
    };

    document.querySelector('#media-form')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        feedback('media-feedback', 'Uploading media…');
        try {
            const response = await fetch('api.php?route=admin%2Fmedia', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-CSRF-Token': csrfToken },
                body: new FormData(form)
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Upload failed.');
            feedback('media-feedback', result.message);
            form.reset();
            await loadMedia();
        } catch (error) {
            feedback('media-feedback', error.message, true);
        } finally {
            button.disabled = false;
        }
    });

    Promise.all([loadOverview(), loadAppointments(), loadModeration(), loadMedia(), loadAdminUsers()]).catch((error) => {
        window.alert(error.message);
    });
})();
