jQuery(document).ready(function($) {
    // Copy password reset link
    $('.jrvt-copy-reset-link').on('click', function(e) {
        e.preventDefault();
        var $this = $(this);
        var resetLink = $this.data('reset-link');
        var originalText = $this.text();

        navigator.clipboard.writeText(resetLink).then(function() {
            $this.text('Copied!');
            setTimeout(function() { $this.text(originalText); }, 2000);
        }).catch(function(err) {
            console.error('Could not copy text: ', err);
            $this.text('Error Copying');
             setTimeout(function() { $this.text(originalText); }, 2000);
        });
    });

    // REWRITTEN USER SEARCH
    var targetUserInput = $('#target_user_login');
    if (targetUserInput.length) {
        targetUserInput.autocomplete({
            source: function(request, response) {
                $.ajax({
                    url: jrvt_merge_vars.ajax_url,
                    dataType: "json",
                    data: {
                        action: 'jrvt_user_search',
                        term: request.term,
                        nonce: jrvt_merge_vars.search_nonce
                    },
                    success: function(data) {
                        response(data);
                    }
                });
            },
            minLength: 2,
            select: function(event, ui) {
                fetchUserDetails(ui.item.value);
            }
        });

        targetUserInput.on('blur', function() {
            var searchTerm = $(this).val();
            if (searchTerm) {
                fetchUserDetails(searchTerm);
            }
        });
    }

    function fetchUserDetails(searchTerm) {
        var targetDetailsContainer = $('#jrvt-target-user-details');
        targetDetailsContainer.html('<p>Loading...</p>');
        $('#target_user_id').val('0');

        $.post(jrvt_merge_vars.ajax_url, {
            action: 'jrvt_get_user_details',
            search_term: searchTerm,
            nonce: jrvt_merge_vars.nonce
        }, function(response) {
            if (response.success) {
                targetDetailsContainer.html(response.data.html);
                $('#target_user_id').val(response.data.userId);
                targetUserInput.val(response.data.userLogin); 
            } else {
                targetDetailsContainer.html('<p class="error-message">' + response.data.message + '</p>');
                $('#target_user_id').val('0');
            }
        });
    }

    // Confirmation Modal
    $('#jrvt-merge-form').on('submit', function(e) {
        e.preventDefault();
        var sourceUserLogin = $('#jrvt-source-user-info').data('user-login');
        var targetUserLogin = $('#target_user_login').val();
        var targetUserId = $('#target_user_id').val();

        if (!targetUserId || targetUserId === '0') {
            alert('Please select a valid target user before merging.');
            return;
        }
        $('#jrvt-confirm-source-user').text(sourceUserLogin);
        $('#jrvt-confirm-target-user').text(targetUserLogin);
        $('#jrvt-merge-confirmation-modal').show();
    });

    // Final confirm button in modal
    $('#jrvt-final-merge-button').on('click', function() {
        // THE FIX: Use the HTMLFormElement's prototype submit method.
        // This is the correct way to submit a form programmatically and avoids naming conflicts.
        HTMLFormElement.prototype.submit.call($('#jrvt-merge-form')[0]);
    });

    // Close modal
    $('.jrvt-modal-close').on('click', function() {
        $('#jrvt-merge-confirmation-modal').hide();
    });
    
    $(window).on('click', function(e) {
        if ($(e.target).is('#jrvt-merge-confirmation-modal')) {
             $('#jrvt-merge-confirmation-modal').hide();
        }
    });
});