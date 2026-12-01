/* Community feed, comments, reactions and reporting. */
(() => {
    'use strict';

    const feed = document.querySelector('#community-feed');
    const csrfToken = window.LAMARTI_CSRF || '';
    const role = window.LAMARTI_USER_ROLE || null;

    const request = async (route, options = {}) => {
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

    const createText = (tag, className, value) => {
        const element = document.createElement(tag);
        if (className) element.className = className;
        element.textContent = value;
        return element;
    };

    const loadComments = async (postId, container) => {
        const result = await request('community/posts/' + postId + '/comments');
        container.replaceChildren();
        result.data.forEach((comment) => {
            const item = document.createElement('p');
            const author = createText('strong', '', comment.author_name + ': ');
            const body = document.createTextNode(comment.body);
            item.append(author, body);
            container.append(item);
        });
        if (!result.data.length) container.textContent = 'No comments yet.';
    };

    const renderPost = (post) => {
        const card = document.createElement('article');
        card.className = 'app-card community-post';
        const header = document.createElement('div');
        header.className = 'community-post-header';
        header.append(
            createText('strong', '', post.author_name),
            createText('time', '', post.published_at || '')
        );
        const body = createText('p', 'community-post-body', post.body || '');
        const actions = document.createElement('div');
        actions.className = 'community-post-actions';
        const like = createText('button', 'button-outline', 'Like · ' + post.likes_count);
        like.type = 'button';
        const commentToggle = createText('button', 'button-outline', 'Comments · ' + post.comments_count);
        commentToggle.type = 'button';
        const report = createText('button', 'community-report-button', 'Report');
        report.type = 'button';
        actions.append(like, commentToggle);
        if (role === 'client') actions.append(report);

        const comments = document.createElement('div');
        comments.className = 'community-comments';
        comments.hidden = true;

        like.addEventListener('click', async () => {
            try {
                await request('community/posts/' + post.id + '/like', { method: 'POST', body: '{}' });
                like.textContent = 'Liked · ' + (Number(post.likes_count) + 1);
                like.disabled = true;
            } catch (error) {
                window.alert(error.message);
            }
        });

        commentToggle.addEventListener('click', async () => {
            comments.hidden = !comments.hidden;
            if (!comments.hidden && !comments.dataset.loaded) {
                try {
                    await loadComments(post.id, comments);
                    comments.dataset.loaded = 'true';
                } catch (error) {
                    comments.textContent = error.message;
                }
            }
        });

        if (role === 'client') {
            const form = document.createElement('form');
            form.className = 'community-comment-form';
            const input = document.createElement('input');
            input.name = 'body';
            input.maxLength = 2000;
            input.required = true;
            input.placeholder = 'Write a comment…';
            const submit = createText('button', 'button-gold', 'Send');
            submit.type = 'submit';
            form.append(input, submit);
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                try {
                    await request('community/posts/' + post.id + '/comments', {
                        method: 'POST',
                        body: JSON.stringify({ body: input.value })
                    });
                    input.value = '';
                    comments.dataset.loaded = '';
                    await loadComments(post.id, comments);
                    comments.dataset.loaded = 'true';
                } catch (error) {
                    window.alert(error.message);
                }
            });
            comments.append(form);
            report.addEventListener('click', async () => {
                const reason = window.prompt('Why are you reporting this post?');
                if (!reason) return;
                try {
                    await request('community/posts/' + post.id + '/report', {
                        method: 'POST',
                        body: JSON.stringify({ reason })
                    });
                    window.alert('Your report was sent to the moderation team.');
                } catch (error) {
                    window.alert(error.message);
                }
            });
        }

        card.append(header, body, actions, comments);
        return card;
    };

    const loadFeed = async () => {
        try {
            const result = await request('community/posts');
            feed.replaceChildren();
            if (!result.data.length) {
                feed.append(createText('p', 'app-note', 'The community is getting ready. Check back soon.'));
                return;
            }
            result.data.forEach((post) => feed.append(renderPost(post)));
        } catch (error) {
            feed.textContent = error.message;
        }
    };

    document.querySelector('#community-post-form')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            const body = new FormData(form).get('body');
            const result = await request('community/posts', {
                method: 'POST',
                body: JSON.stringify({ body })
            });
            document.querySelector('#community-feedback').textContent = result.message;
            form.reset();
        } catch (error) {
            document.querySelector('#community-feedback').textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });

    loadFeed();
})();
