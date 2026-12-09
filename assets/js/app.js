(() => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    async function sendForm(url, data) {
        const body = new URLSearchParams(data);
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                'X-CSRF-Token': csrfToken
            },
            body: body.toString(),
            credentials: 'same-origin'
        });
        const result = await response.json();
        if (!response.ok) {
            throw new Error(result.error || 'The request could not be completed.');
        }
        return result;
    }

    document.querySelectorAll('[data-follow-user]').forEach((button) => {
        button.addEventListener('click', async () => {
            const userId = button.dataset.followUser;
            button.disabled = true;
            try {
                const result = await sendForm('api/follow_action.php', { user_id: userId });
                button.dataset.following = String(result.following);
                button.textContent = result.following ? 'Following' : 'Follow';
                button.classList.toggle('is-following', result.following);
                button.setAttribute('aria-pressed', String(result.following));
                const count = document.querySelector(`[data-follower-count="${CSS.escape(userId)}"]`);
                if (count) count.textContent = String(result.followers);
            } catch (error) {
                window.alert(error.message);
            } finally {
                button.disabled = false;
            }
        });
    });

    document.querySelectorAll('[data-notification-read]').forEach((button) => {
        button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                await sendForm('api/notification_action.php', {
                    action: 'read',
                    notification_id: button.dataset.notificationRead
                });
                button.closest('.notification-card')?.classList.remove('is-unread');
                button.remove();
                document.querySelectorAll('.nav-count').forEach((badge) => {
                    const count = Math.max(0, Number.parseInt(badge.textContent, 10) - 1);
                    if (count === 0) badge.remove();
                    else badge.textContent = String(count);
                });
            } catch (error) {
                window.alert(error.message);
                button.disabled = false;
            }
        });
    });

    document.querySelectorAll('[data-mark-all-read]').forEach((button) => {
        button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                await sendForm('api/notification_action.php', { action: 'read_all' });
                document.querySelectorAll('.notification-card.is-unread').forEach((card) => {
                    card.classList.remove('is-unread');
                    card.querySelector('[data-notification-read]')?.remove();
                });
                document.querySelectorAll('.nav-count').forEach((badge) => badge.remove());
            } catch (error) {
                window.alert(error.message);
            } finally {
                button.disabled = false;
            }
        });
    });

    const markAllReadButton = document.querySelector('[data-mark-all-read]');
    if (markAllReadButton && document.querySelector('.notification-card.is-unread')) {
        markAllReadButton.click();
    }
})();
