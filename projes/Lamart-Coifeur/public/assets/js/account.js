/* LAMARTI account, booking and client dashboard interactions. */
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

    const showMessage = (element, message, isError = false) => {
        if (!element) return;
        element.textContent = message;
        element.classList.toggle('is-error', isError);
    };

    const loginForm = document.querySelector('#login-form');
    const registerForm = document.querySelector('#register-form');
    const authFeedback = document.querySelector('#auth-feedback');

    document.querySelectorAll('[data-auth-tab]').forEach((tab) => {
        tab.addEventListener('click', () => {
            const register = tab.dataset.authTab === 'register';
            loginForm.hidden = register;
            registerForm.hidden = !register;
            document.querySelectorAll('[data-auth-tab]').forEach((item) => {
                item.classList.toggle('is-active', item === tab);
            });
            showMessage(authFeedback, '');
        });
    });

    const submitAuth = async (form, route) => {
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        showMessage(authFeedback, 'Please wait…');
        try {
            const payload = Object.fromEntries(new FormData(form).entries());
            await api(route, { method: 'POST', body: JSON.stringify(payload) });
            window.location.reload();
        } catch (error) {
            showMessage(authFeedback, error.message, true);
        } finally {
            button.disabled = false;
        }
    };

    loginForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        submitAuth(loginForm, 'auth/login');
    });

    registerForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        submitAuth(registerForm, 'auth/register');
    });

    document.querySelector('#logout-button')?.addEventListener('click', async () => {
        try {
            await api('auth/logout', { method: 'POST', body: '{}' });
            window.location.href = 'account.php';
        } catch (error) {
            window.alert(error.message);
        }
    });

    const serviceSelect = document.querySelector('#service-select');
    const barberSelect = document.querySelector('#barber-select');
    const appointmentList = document.querySelector('#appointment-list');
    const bookingForm = document.querySelector('#booking-form');
    const bookingFeedback = document.querySelector('#booking-feedback');
    const appointmentDate = document.querySelector('#appointment-date');
    const appointmentTime = document.querySelector('#appointment-time');

    const loadAvailability = async () => {
        if (!appointmentDate || !appointmentTime || !serviceSelect.value || !barberSelect.value || !appointmentDate.value) return;
        appointmentTime.innerHTML = '<option value="">Checking available times…</option>';
        try {
            const query = new URLSearchParams({
                barber_id: barberSelect.value,
                service_id: serviceSelect.value,
                date: appointmentDate.value
            });
            const response = await fetch('api.php?route=availability&' + query.toString(), { credentials: 'same-origin' });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Could not load available times.');
            appointmentTime.innerHTML = '<option value="">Choose a time</option>';
            result.data.forEach((time) => {
                const option = document.createElement('option');
                option.value = time;
                option.textContent = time;
                appointmentTime.append(option);
            });
            if (!result.data.length) appointmentTime.innerHTML = '<option value="">No times available on this date</option>';
        } catch (error) {
            appointmentTime.innerHTML = '<option value="">Availability unavailable</option>';
            showMessage(bookingFeedback, error.message, true);
        }
    };

    [serviceSelect, barberSelect, appointmentDate].forEach((field) => {
        field?.addEventListener('change', loadAvailability);
    });

    const loadOptions = async () => {
        if (!serviceSelect || !barberSelect) return;
        try {
            const [services, barbers] = await Promise.all([api('services'), api('barbers')]);
            serviceSelect.innerHTML = '<option value="">Choose a service</option>';
            services.data.forEach((service) => {
                const option = document.createElement('option');
                option.value = service.id;
                option.textContent = service.name_en + (service.price !== null ? ' — ' + service.price + ' MAD' : '');
                serviceSelect.append(option);
            });
            barberSelect.innerHTML = '<option value="">Choose a Barber</option>';
            barbers.data.forEach((barber) => {
                const option = document.createElement('option');
                option.value = barber.id;
                option.textContent = barber.display_name;
                barberSelect.append(option);
            });
        } catch (error) {
            showMessage(bookingFeedback, error.message, true);
        }
    };

    const loadNotifications = async () => {
        const container = document.querySelector('#notification-list');
        if (!container) return;
        try {
            const result = await api('notifications');
            container.replaceChildren();
            if (!result.data.length) {
                container.textContent = 'No notifications yet.';
                return;
            }

            result.data.forEach((notification) => {
                const item = document.createElement('article');
                item.className = 'notification-item';
                const details = document.createElement('div');
                const title = document.createElement('strong');
                title.textContent = notification.event_key.replaceAll('_', ' ');
                const meta = document.createElement('small');
                meta.textContent = notification.channel.toUpperCase() + ' · ' + notification.created_at;
                details.append(title, meta);
                item.append(details);

                if (notification.channel === 'in_app' && notification.status !== 'read') {
                    const markRead = document.createElement('button');
                    markRead.type = 'button';
                    markRead.className = 'button-outline';
                    markRead.textContent = 'Mark read';
                    markRead.addEventListener('click', async () => {
                        try {
                            await api('notifications/' + notification.id + '/read', { method: 'PATCH', body: '{}' });
                            loadNotifications();
                        } catch (error) {
                            window.alert(error.message);
                        }
                    });
                    item.append(markRead);
                } else {
                    const state = document.createElement('span');
                    state.className = 'status-pill';
                    state.textContent = notification.status;
                    item.append(state);
                }

                container.append(item);
            });
        } catch (error) {
            container.textContent = error.message;
        }
    };

    const loadAppointments = async () => {
        if (!appointmentList) return;
        try {
            const result = await api('appointments');
            appointmentList.replaceChildren();
            if (!result.data.length) {
                appointmentList.textContent = 'No appointments yet.';
                return;
            }
            result.data.forEach((appointment) => {
                const item = document.createElement('article');
                item.className = 'appointment-item';
                const details = document.createElement('div');
                const title = document.createElement('strong');
                title.textContent = appointment.service_name;
                const meta = document.createElement('p');
                meta.textContent = appointment.barber_name + ' · ' + appointment.starts_at;
                const status = document.createElement('span');
                status.className = 'status-pill';
                status.textContent = appointment.status.replace('_', ' ');
                details.append(title, meta);
                item.append(details, status);

                if (appointment.status === 'pending') {
                    const cancel = document.createElement('button');
                    cancel.type = 'button';
                    cancel.className = 'button-outline';
                    cancel.textContent = 'Cancel request';
                    cancel.addEventListener('click', async () => {
                        if (!window.confirm('Cancel this pending appointment request?')) return;
                        try {
                            await api('appointments/' + appointment.id + '/cancel', {
                                method: 'POST',
                                body: '{}'
                            });
                            await loadAppointments();
                            await loadNotifications();
                        } catch (error) {
                            window.alert(error.message);
                        }
                    });
                    item.append(cancel);
                }

                appointmentList.append(item);
            });
        } catch (error) {
            appointmentList.textContent = error.message;
        }
    };

    bookingForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = bookingForm.querySelector('button[type="submit"]');
        const payload = Object.fromEntries(new FormData(bookingForm).entries());
        payload.starts_at = payload.appointment_date + ' ' + payload.appointment_time + ':00';
        delete payload.appointment_date;
        delete payload.appointment_time;
        button.disabled = true;
        showMessage(bookingFeedback, 'Checking availability…');
        try {
            const result = await api('appointments', { method: 'POST', body: JSON.stringify(payload) });
            showMessage(bookingFeedback, result.message + ' Reference #' + result.appointment.id);
            bookingForm.reset();
            loadAppointments();
        } catch (error) {
            showMessage(bookingFeedback, error.message, true);
        } finally {
            button.disabled = false;
        }
    });

    loadOptions();
    loadAppointments();
    loadNotifications();
})();
