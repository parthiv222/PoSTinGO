(() => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    async function sendAction(data) {
        const response = await fetch('api/post_action.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                'X-CSRF-Token': csrfToken
            },
            body: new URLSearchParams(data).toString(),
            credentials: 'same-origin'
        });
        const result = await response.json();
        if (!response.ok) {
            throw new Error(result.error || 'The action could not be completed.');
        }
        return result;
    }

    document.querySelectorAll('[data-post-card]').forEach((card) => {
        const postId = card.dataset.postId;
        const errorOutput = card.querySelector('.feed-action-error');

        card.querySelectorAll('[data-action]').forEach((button) => {
            button.addEventListener('click', async () => {
                const action = button.dataset.action;
                button.disabled = true;
                errorOutput.textContent = '';
                try {
                    const result = await sendAction({ action, post_id: postId });
                    button.classList.toggle('is-active', result.active);
                    button.setAttribute('aria-pressed', String(result.active));
                    if (action === 'like') {
                        card.querySelector('.like-count').textContent = String(result.count);
                    } else {
                        button.querySelector('.action-label').textContent = result.active ? 'Saved' : 'Save';
                    }
                } catch (error) {
                    errorOutput.textContent = error.message;
                } finally {
                    button.disabled = false;
                }
            });
        });

        card.querySelector('[data-focus-comment]')?.addEventListener('click', () => {
            card.querySelector('[data-comment-form] input[name="comment"]')?.focus();
        });

        card.querySelector('[data-comment-form]')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const input = form.elements.comment;
            const comment = input.value.trim();
            if (!comment) {
                errorOutput.textContent = 'Enter a comment before posting.';
                return;
            }

            const button = form.querySelector('button');
            button.disabled = true;
            errorOutput.textContent = '';
            try {
                const result = await sendAction({ action: 'comment', post_id: postId, comment });
                const row = document.createElement('p');
                row.className = 'comment-item';
                const author = document.createElement('strong');
                author.textContent = result.comment.username;
                const text = document.createElement('span');
                text.textContent = result.comment.text;
                const time = document.createElement('time');
                time.textContent = result.comment.created_at;
                time.title = result.comment.created_at_raw;
                row.append(author, text, time);
                card.querySelector('.comment-list').append(row);
                const count = card.querySelector('.comment-count');
                count.textContent = String(Number.parseInt(count.textContent, 10) + 1);
                input.value = '';
            } catch (error) {
                errorOutput.textContent = error.message;
            } finally {
                button.disabled = false;
            }
        });
    });
})();
