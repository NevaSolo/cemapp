$(document).ready(function() {
    $.ajax({
        url: '/dashboard',
        method: 'GET',
        success: function(response) {
            if (response.notificationCount > 0) {
                $('#notification-icon').text(response.notificationCount);
            }
        }
    });
});
