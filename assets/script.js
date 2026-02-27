jQuery(document).ready(function($) {
    
    console.log('CA Legislator Lookup script loaded');
    console.log('AJAX URL:', caLegislatorLookup.ajaxUrl);
    
    $('#ca-legislator-form').on('submit', function(e) {
        e.preventDefault();
        
        console.log('Form submitted');
        
        // Get form values
        var address = $('#ca-address').val().trim();
        var city = $('#ca-city').val().trim();
        var zip = $('#ca-zip').val().trim();
        
        console.log('Address:', address, 'City:', city, 'ZIP:', zip);
        
        // Validate
        if (!address || !city || !zip) {
            showError('Please fill in all fields.');
            return;
        }
        
        // Validate ZIP code
        if (!/^\d{5}$/.test(zip)) {
            showError('Please enter a valid 5-digit ZIP code.');
            return;
        }
        
        // Show loading, hide results and errors
        $('#ca-legislator-loading').show();
        $('#ca-legislator-results').hide();
        $('#ca-legislator-error').hide();
        $('.ca-lookup-button').prop('disabled', true);
        
        console.log('Making AJAX request...');
        
        // Make AJAX request
        $.ajax({
            url: caLegislatorLookup.ajaxUrl,
            type: 'POST',
            data: {
                action: 'lookup_legislators',
                nonce: caLegislatorLookup.nonce,
                address: address,
                city: city,
                zip: zip
            },
            success: function(response) {
                console.log('AJAX response received:', response);
                
                $('#ca-legislator-loading').hide();
                $('.ca-lookup-button').prop('disabled', false);
                
                if (response.success) {
                    displayResults(response.data.legislators);
                } else {
                    var errorMsg = response.data.message || 'An error occurred. Please try again.';
                    showError(errorMsg);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', status, error);
                console.error('Response:', xhr.responseText);
                
                $('#ca-legislator-loading').hide();
                $('.ca-lookup-button').prop('disabled', false);
                showError('A network error occurred. Please check your connection and try again.<br><br>Error details: ' + error);
            }
        });
    });
    
    function displayResults(legislators) {
        var html = '';
        
        // Display Assembly member
        if (legislators.assembly) {
            html += createLegislatorCard(legislators.assembly, 'State Assembly Member');
        }
        
        // Display Senator
        if (legislators.senate) {
            html += createLegislatorCard(legislators.senate, 'State Senator');
        }
        
        if (html === '') {
            showError('No California State legislators found for this address.');
            return;
        }
        
        $('#ca-results-content').html(html);
        $('#ca-legislator-results').slideDown();
    }
    
    function createLegislatorCard(legislator, type) {
        var html = '<div class="legislator-card">';
        html += '<div class="legislator-header">';
        html += '<div class="legislator-title">';
        
        if (legislator.name) {
            html += '<h5>' + escapeHtml(legislator.name) + '</h5>';
            html += '<p class="office-title">' + escapeHtml(legislator.office) + '</p>';
        } else {
            html += '<h5>' + escapeHtml(legislator.office) + '</h5>';
        }
        
        html += '</div>';
        html += '</div>';
        html += '</div>';
        
        return html;
    }
    
    function showError(message) {
        $('#ca-legislator-error').html(message).slideDown();
        $('#ca-legislator-results').hide();
    }
    
    function getInitials(name) {
        var parts = name.split(' ');
        if (parts.length >= 2) {
            return parts[0].charAt(0) + parts[parts.length - 1].charAt(0);
        }
        return parts[0].charAt(0);
    }
    
    function escapeHtml(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }
});
