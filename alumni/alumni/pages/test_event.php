<?php
require_once '../config/config.php';
require_once '../includes/session.php';

// Mock event data for testing
$event = [
    'id' => 1,
    'title' => 'Alumni Reunion 2025',
    'description' => 'Join us for the annual alumni reunion event! This is a test event to verify the event page functionality.',
    'event_date' => '2025-10-15 18:00:00',
    'location' => 'Main Campus Hall',
    'organizer' => 'Alumni Association',
    'contact_email' => 'events@alumni.edu',
    'contact_phone' => '+1234567890',
    'banner_image' => 'reunion2025.jpg',
    'max_attendees' => 200,
    'is_active' => 1
];

// Check if user is attending (mock data)
$is_attending = false;
$attendees_count = 42; // Mock count

// Mock comments
$comments = [
    [
        'id' => 1,
        'user_id' => 1,
        'user_name' => 'John Doe',
        'comment' => 'Looking forward to this event!',
        'created_at' => '2025-08-07 10:30:00',
        'is_author' => true,
        'replies' => [
            [
                'id' => 2,
                'user_id' => 2,
                'user_name' => 'Jane Smith',
                'comment' => 'Me too! It will be great to see everyone.',
                'created_at' => '2025-08-07 11:15:00',
                'is_author' => false
            ]
        ]
    ]
];

$page_title = $event['title'] . ' | ' . SITE_NAME;
?>

<?php include '../template/header.php'; ?>

<div class="container py-4">
    <!-- Event Header -->
    <div class="event-header mb-4">
        <h1 class="display-4"><?php echo htmlspecialchars($event['title']); ?></h1>
        <p class="lead"><?php echo date('F j, Y \a\t g:i A', strtotime($event['event_date'])); ?></p>
    </div>

    <!-- Event Banner -->
    <div class="event-banner mb-4">
        <img src="../assets/img/event-banner.jpg" alt="<?php echo htmlspecialchars($event['title']); ?>" 
             class="img-fluid rounded shadow">
    </div>

    <div class="row">
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- Event Description -->
            <div class="card mb-4">
                <div class="card-body">
                    <h3 class="card-title">About This Event</h3>
                    <div class="event-description">
                        <?php echo nl2br(htmlspecialchars($event['description'])); ?>
                    </div>
                </div>
            </div>

            <!-- Comments Section -->
            <div class="card mb-4">
                <div class="card-body">
                    <h3 class="card-title">Discussion</h3>
                    <div id="comments-container">
                        <?php foreach ($comments as $comment): ?>
                            <div class="comment mb-3">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <div class="avatar-circle">
                                            <?php echo strtoupper(substr($comment['user_name'], 0, 1)); ?>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <div class="comment-header">
                                            <strong><?php echo htmlspecialchars($comment['user_name']); ?></strong>
                                            <small class="text-muted ms-2">
                                                <?php echo date('M j, Y g:i A', strtotime($comment['created_at'])); ?>
                                            </small>
                                            <?php if ($comment['is_author']): ?>
                                                <button class="btn btn-sm btn-outline-danger btn-delete-comment float-end" 
                                                        data-comment-id="<?php echo $comment['id']; ?>">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                        <div class="comment-body mt-2">
                                            <?php echo nl2br(htmlspecialchars($comment['comment'])); ?>
                                        </div>
                                        <div class="comment-actions mt-2">
                                            <button class="btn btn-sm btn-outline-secondary btn-reply" 
                                                    data-comment-id="<?php echo $comment['id']; ?>">
                                                <i class="fas fa-reply"></i> Reply
                                            </button>
                                        </div>

                                        <!-- Replies -->
                                        <?php if (!empty($comment['replies'])): ?>
                                            <div class="replies mt-3 ms-4">
                                                <?php foreach ($comment['replies'] as $reply): ?>
                                                    <div class="comment mb-3">
                                                        <div class="d-flex">
                                                            <div class="flex-shrink-0">
                                                                <div class="avatar-circle">
                                                                    <?php echo strtoupper(substr($reply['user_name'], 0, 1)); ?>
                                                                </div>
                                                            </div>
                                                            <div class="flex-grow-1 ms-3">
                                                                <div class="comment-header">
                                                                    <strong><?php echo htmlspecialchars($reply['user_name']); ?></strong>
                                                                    <small class="text-muted ms-2">
                                                                        <?php echo date('M j, Y g:i A', strtotime($reply['created_at'])); ?>
                                                                    </small>
                                                                    <?php if (isset($reply['is_author']) && $reply['is_author']): ?>
                                                                        <button class="btn btn-sm btn-outline-danger btn-delete-comment float-end" 
                                                                                data-comment-id="<?php echo $reply['id']; ?>">
                                                                            <i class="fas fa-trash"></i>
                                                                        </button>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <div class="comment-body mt-2">
                                                                    <?php echo nl2br(htmlspecialchars($reply['comment'])); ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Comment Form -->
                    <div class="mt-4">
                        <h5>Leave a Comment</h5>
                        <form id="comment-form">
                            <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                            <input type="hidden" name="parent_id" id="parent_id" value="0">
                            <div class="mb-3">
                                <textarea class="form-control" name="comment" rows="3" 
                                          placeholder="Share your thoughts..." required></textarea>
                            </div>
                            <div id="reply-to" class="mb-2" style="display: none;">
                                <small>Replying to: <span id="reply-to-user"></span>
                                    <button type="button" class="btn-close btn-sm" id="cancel-reply"></button>
                                </small>
                            </div>
                            <button type="submit" class="btn btn-primary">Post Comment</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Event Details -->
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Event Details</h5>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="far fa-calendar-alt me-2"></i>Date & Time</span>
                            <span class="text-end">
                                <?php echo date('F j, Y', strtotime($event['event_date'])); ?><br>
                                <small><?php echo date('g:i A', strtotime($event['event_date'])); ?></small>
                            </span>
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            <?php echo htmlspecialchars($event['location']); ?>
                        </li>
                        <li class="list-group-item">
                            <i class="fas fa-user-tie me-2"></i>
                            Organized by <?php echo htmlspecialchars($event['organizer']); ?>
                        </li>
                        <?php if (!empty($event['contact_email'])): ?>
                            <li class="list-group-item">
                                <i class="fas fa-envelope me-2"></i>
                                <a href="mailto:<?php echo htmlspecialchars($event['contact_email']); ?>">
                                    <?php echo htmlspecialchars($event['contact_email']); ?>
                                </a>
                            </li>
                        <?php endif; ?>
                        <?php if (!empty($event['contact_phone'])): ?>
                            <li class="list-group-item">
                                <i class="fas fa-phone me-2"></i>
                                <?php echo htmlspecialchars($event['contact_phone']); ?>
                            </li>
                        <?php endif; ?>
                        <?php if (!empty($event['max_attendees'])): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-users me-2"></i>Attendees</span>
                                <span class="badge bg-primary rounded-pill">
                                    <?php echo $attendees_count; ?>/<?php echo $event['max_attendees']; ?>
                                </span>
                            </li>
                        <?php endif; ?>
                    </ul>

                    <!-- RSVP Button -->
                    <div class="d-grid gap-2 mt-3">
                        <button class="btn btn-<?php echo $is_attending ? 'outline-danger' : 'primary'; ?> btn-lg" 
                                id="rsvp-button">
                            <i class="far fa-<?php echo $is_attending ? 'calendar-minus' : 'calendar-check'; ?> me-2"></i>
                            <?php echo $is_attending ? 'Cancel RSVP' : 'RSVP Now'; ?>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Share Event -->
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Share This Event</h5>
                    <div class="d-flex justify-content-between">
                        <button class="btn btn-outline-primary btn-sm">
                            <i class="fab fa-facebook-f me-1"></i> Share
                        </button>
                        <button class="btn btn-outline-info btn-sm">
                            <i class="fab fa-twitter me-1"></i> Tweet
                        </button>
                        <button class="btn btn-outline-success btn-sm" id="copy-link">
                            <i class="fas fa-link me-1"></i> Copy Link
                        </button>
                    </div>
                </div>
            </div>

            <!-- Attendees -->
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="card-title mb-0">Attendees (<?php echo $attendees_count; ?>)</h5>
                        <?php if ($attendees_count > 0): ?>
                            <button class="btn btn-sm btn-link" id="view-all-attendees">View All</button>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($attendees_count > 0): ?>
                        <div class="attendees-grid">
                            <?php 
                            // Mock attendees
                            $attendees = array_slice([
                                ['name' => 'John D.', 'avatar' => 'JD'],
                                ['name' => 'Jane S.', 'avatar' => 'JS'],
                                ['name' => 'Mike T.', 'avatar' => 'MT'],
                                ['name' => 'Sarah K.', 'avatar' => 'SK'],
                                ['name' => 'Alex P.', 'avatar' => 'AP'],
                            ], 0, min(5, $attendees_count));
                            
                            foreach ($attendees as $attendee): ?>
                                <div class="attendee" title="<?php echo htmlspecialchars($attendee['name']); ?>">
                                    <div class="avatar-circle">
                                        <?php echo $attendee['avatar']; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <?php if ($attendees_count > 5): ?>
                                <div class="attendee-more" title="And <?php echo ($attendees_count - 5); ?> more">
                                    +<?php echo ($attendees_count - 5); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No attendees yet. Be the first to RSVP!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Attendees Modal -->
<div class="modal fade" id="attendeesModal" tabindex="-1" aria-labelledby="attendeesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="attendeesModalLabel">Attendees (<?php echo $attendees_count; ?>)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if ($attendees_count > 0): ?>
                    <ul class="list-group list-group-flush">
                        <?php 
                        // Mock attendees list
                        $all_attendees = [
                            ['name' => 'John Doe', 'course' => 'Computer Science', 'year' => '2020'],
                            ['name' => 'Jane Smith', 'course' => 'Business Administration', 'year' => '2019'],
                            ['name' => 'Mike Johnson', 'course' => 'Engineering', 'year' => '2021'],
                            ['name' => 'Sarah Williams', 'course' => 'Medicine', 'year' => '2018'],
                            ['name' => 'Alex Brown', 'course' => 'Law', 'year' => '2020'],
                        ];
                        
                        foreach ($all_attendees as $attendee): ?>
                            <li class="list-group-item">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-circle me-3">
                                        <?php 
                                        $initials = '';
                                        $name_parts = explode(' ', $attendee['name']);
                                        foreach ($name_parts as $part) {
                                            $initials .= strtoupper(substr($part, 0, 1));
                                            if (strlen($initials) >= 2) break;
                                        }
                                        echo $initials;
                                        ?>
                                    </div>
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($attendee['name']); ?></h6>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($attendee['course']); ?>, Class of <?php echo $attendee['year']; ?>
                                        </small>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted">No attendees yet.</p>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Share Modal -->
<div class="modal fade" id="shareModal" tabindex="-1" aria-labelledby="shareModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="shareModalLabel">Share This Event</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="share-link" class="form-label">Link to share</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="share-link" 
                               value="<?php echo 'http://' . $_SERVER['HTTP_HOST'] . '/UNREConnect/pages/view_event.php?id=' . $event['id']; ?>" 
                               readonly>
                        <button class="btn btn-outline-secondary" type="button" id="copy-share-link">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
                <div class="text-center">
                    <p>Or share via:</p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="#" class="btn btn-outline-primary">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="btn btn-outline-info">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="btn btn-outline-success">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                        <a href="#" class="btn btn-outline-secondary">
                            <i class="fas fa-envelope"></i>
                        </a>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php include '../template/footer.php'; ?>

<style>
/* Custom styles for the event page */
.event-banner img {
    width: 100%;
    height: 300px;
    object-fit: cover;
}

.avatar-circle {
    width: 40px;
    height: 40px;
    background-color: #0d6efd;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 0.9rem;
}

.comment {
    padding: 15px;
    border-radius: 8px;
    background-color: #f8f9fa;
    margin-bottom: 15px;
}

.comment .comment {
    background-color: #f1f3f5;
    margin-top: 15px;
}

.attendees-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.attendee {
    width: 40px;
    height: 40px;
    cursor: default;
}

.attendee-more {
    width: 40px;
    height: 40px;
    background-color: #e9ecef;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
    color: #6c757d;
}

#reply-to {
    background-color: #f8f9fa;
    padding: 5px 10px;
    border-radius: 4px;
    border-right: 3px solid #0d6efd;
}

.btn-delete-comment {
    opacity: 0.5;
    transition: opacity 0.2s;
}

.comment:hover .btn-delete-comment {
    opacity: 1;
}
</style>

<script>
$(document).ready(function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Handle RSVP button click
    $('#rsvp-button').click(function() {
        // In a real implementation, this would be an AJAX call
        const $btn = $(this);
        const isAttending = $btn.find('i').hasClass('fa-calendar-check');
        
        // Toggle button state
        if (isAttending) {
            $btn.html('<i class="far fa-calendar-check me-2"></i> RSVP Now');
            $btn.removeClass('btn-outline-danger').addClass('btn-primary');
            showToast('You have unregistered from this event', 'info');
        } else {
            $btn.html('<i class="far fa-calendar-minus me-2"></i> Cancel RSVP');
            $btn.removeClass('btn-primary').addClass('btn-outline-danger');
            showToast('You have successfully registered for this event!', 'success');
        }
    });

    // Handle reply button click
    $('.btn-reply').click(function() {
        const commentId = $(this).data('comment-id');
        const userName = $(this).closest('.comment').find('.comment-header strong').text().trim();
        
        $('#parent_id').val(commentId);
        $('#reply-to-user').text(userName);
        $('#reply-to').show();
        $('html, body').animate({
            scrollTop: $('#comment-form').offset().top - 20
        }, 500);
        $('textarea[name="comment"]').focus();
    });

    // Handle cancel reply
    $('#cancel-reply').click(function() {
        $('#parent_id').val(0);
        $('#reply-to').hide();
    });

    // Handle comment form submission
    $('#comment-form').submit(function(e) {
        e.preventDefault();
        
        // In a real implementation, this would be an AJAX call
        const commentText = $('textarea[name="comment"]').val().trim();
        if (commentText === '') return;
        
        // Show success message
        showToast('Comment posted successfully!', 'success');
        
        // Reset form
        $('textarea[name="comment"]').val('');
        $('#parent_id').val(0);
        $('#reply-to').hide();
    });

    // Handle delete comment
    $('.btn-delete-comment').click(function() {
        if (confirm('Are you sure you want to delete this comment?')) {
            // In a real implementation, this would be an AJAX call
            $(this).closest('.comment').fadeOut(300, function() {
                $(this).remove();
                showToast('Comment deleted', 'info');
            });
        }
    });

    // Handle copy link
    $('#copy-link, #copy-share-link').click(function() {
        const link = $('#share-link').val();
        navigator.clipboard.writeText(link).then(function() {
            showToast('Link copied to clipboard!', 'success');
        }, function() {
            // Fallback for older browsers
            $('#share-link').select();
            document.execCommand('copy');
            showToast('Link copied to clipboard!', 'success');
        });
    });

    // View all attendees
    $('#view-all-attendees').click(function() {
        $('#attendeesModal').modal('show');
    });

    // Share modal
    $('.btn-share').click(function() {
        $('#shareModal').modal('show');
    });

    // Toast notification helper
    function showToast(message, type = 'success') {
        const toast = `
            <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
                <div class="toast show" role="alert" aria-live="assertive" aria-atomic="true">
                    <div class="toast-header bg-${type} text-white">
                        <strong class="me-auto">${type.charAt(0).toUpperCase() + type.slice(1)}</strong>
                        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                    <div class="toast-body">
                        ${message}
                    </div>
                </div>
            </div>
        `;
        
        // Remove any existing toasts
        $('.toast-container').remove();
        
        // Add new toast
        $('body').append(`<div class="toast-container">${toast}</div>`);
        
        // Auto-remove after 3 seconds
        setTimeout(() => {
            $('.toast').removeClass('show').addClass('hide');
            setTimeout(() => $('.toast-container').remove(), 300);
        }, 3000);
    }
});
</script>
