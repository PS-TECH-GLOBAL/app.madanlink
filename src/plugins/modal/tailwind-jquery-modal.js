$(document).ready(function() {
    // Modal functionality
    const Modal = {
        open: function(modalId) {
            const modal = $('#' + modalId);
            const content = modal.find('.modal-content');
            
            modal.removeClass('hidden');
            content.addClass('modal-enter');
            
            // Trigger animation
            setTimeout(() => {
                content.removeClass('modal-enter').addClass('modal-enter-active');
            }, 10);
            
            // Prevent body scroll
            $('body').addClass('overflow-hidden');
        },
        
        close: function(modalId) {
            const modal = $('#' + modalId);
            const content = modal.find('.modal-content');
            
            content.removeClass('modal-enter-active').addClass('modal-exit modal-exit-active');
            
            // Hide after animation
            setTimeout(() => {
                modal.addClass('hidden');
                content.removeClass('modal-exit modal-exit-active modal-enter modal-enter-active');
                $('body').removeClass('overflow-hidden');
            }, 200);
        },
        
        closeAll: function() {
            $('.modal').each(function() {
                if (!$(this).hasClass('hidden')) {
                    Modal.close($(this).attr('id'));
                }
            });
        }
    };
    
    // Open modal buttons
    $('.openModal').on('click', function() {
        Modal.open('modal1');
    });
    
    $('#openModal2').on('click', function() {
        Modal.open('modal2');
    });
    
    // Close modal buttons
    $('.close-modal').on('click', function() {
        const modalId = $(this).closest('.modal').attr('id');
        Modal.close(modalId);
    });
    
    // Close on backdrop click
    $('[data-close-modal]').on('click', function() {
        const modalId = $(this).closest('.modal').attr('id');
        Modal.close(modalId);
    });
    
    // Prevent modal content click from closing modal
    $('.modal-content').on('click', function(e) {
        e.stopPropagation();
    });
    
    // Close on Escape key
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape') {
            Modal.closeAll();
        }
    });
});