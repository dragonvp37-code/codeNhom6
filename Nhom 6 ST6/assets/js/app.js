document.addEventListener('DOMContentLoaded', function () {
    const board = document.getElementById('board-view');
    const list = document.getElementById('list-view');
    document.querySelectorAll('[data-view]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!board || !list) return;
            const showBoard = button.dataset.view === 'board';
            board.hidden = !showBoard;
            list.hidden = showBoard;
            document.querySelectorAll('[data-view]').forEach(function (item) {
                item.classList.toggle('btn-primary', item === button);
                item.classList.toggle('btn-outline', item !== button);
            });
        });
    });

    const counter = document.getElementById('notification-count');
    if (counter) {
        const updateNotifications = async function () {
            try {
                const response = await fetch('api/notifications.php', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!response.ok) return;
                const data = await response.json();
                counter.textContent = data.unread;
                counter.hidden = data.unread < 1;
            } catch (error) {
                // Không làm gián đoạn giao diện nếu máy chủ tạm thời không phản hồi.
            }
        };
        updateNotifications();
        setInterval(updateNotifications, 7000);
    }
});
