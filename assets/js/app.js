document.addEventListener('DOMContentLoaded', () => {
    const notice = document.getElementById('notice');
    const selectors = document.querySelectorAll('.task-status');

    function showNotice(message, success) {
        if (!notice) return;
        notice.textContent = message;
        notice.className = 'notice mb-4 ' + (success ? 'notice-success' : 'notice-error');
    }

    selectors.forEach((select) => {
        select.addEventListener('change', async () => {
            const previousValue = select.dataset.previousValue || select.value;
            select.disabled = true;

            const body = new URLSearchParams();
            body.set('task_id', select.dataset.taskId);
            body.set('status', select.value);
            body.set('csrf_token', window.TASK_MANAGER.csrfToken);

            try {
                const response = await fetch(window.TASK_MANAGER.updateUrl, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: body.toString()
                });
                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Could not update task.');
                }
                select.dataset.previousValue = select.value;
                showNotice(result.message, true);
            } catch (error) {
                select.value = previousValue;
                showNotice(error.message, false);
            } finally {
                select.disabled = false;
            }
        });
        select.dataset.previousValue = select.value;
    });
});
