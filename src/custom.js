//initiate plugins

$('.dropify').dropify();

$(document).ready(function () {
    // Initialize all tag inputs
    $('.tag-input').each(function () {
        initializeTagInput($(this));
    });

    initializePasswordToggles();
});

// Initialize DataTable only if not already initialized and doesn't have custom init
$(document).ready(function() {
    if ($('#dataTable').length && !$.fn.DataTable.isDataTable('#dataTable') && !$('#dataTable').data('custom-init')) {
        let table = new DataTable('#dataTable', {
            columnDefs: [
                { orderable: false, targets: 'no-sort' } // add class no-sort if you don't want a column to have sorting..
            ]
        });
    }
});


//initiate tooltip plugin
$("[data-title]").HoverMe({
    position: 'top',
    color: '#101828',
    textColor: '#fff'
});


// Dark mode toggle functionality removed as per request - Defaulting to Dark Mode
function initTheme() {
    const html = document.documentElement;
    html.classList.add('dark');
}

// Initialize theme on page load (Force Dark)
initTheme();

// Account dropdown
$(document).on('click', '.account-menu-toggle', function (event) {
    event.stopPropagation();
    const $toggle = $(this);
    const $menu = $toggle.siblings('.account-menu');
    const isOpen = !$menu.hasClass('hidden');

    $('.account-menu').addClass('hidden');
    $('.account-menu-toggle').attr('aria-expanded', 'false');

    if (!isOpen) {
        $menu.removeClass('hidden');
        $toggle.attr('aria-expanded', 'true');
    }
});

$(document).on('click', function (event) {
    if (!$(event.target).closest('.account-menu, .account-menu-toggle').length) {
        $('.account-menu').addClass('hidden');
        $('.account-menu-toggle').attr('aria-expanded', 'false');
    }
});

function initializePasswordToggles(context) {
    const $context = context ? $(context) : $(document);

    $context.find('input[type="password"], input.password-toggle-target').each(function () {
        const $input = $(this);

        if ($input.data('password-toggle-ready')) {
            return;
        }

        $input.addClass('password-toggle-target password-toggle-field');
        $input.wrap('<div class="password-toggle-wrapper"></div>');

        const $button = $('<button type="button" class="password-toggle-btn" aria-label="Show password"><i class="fa fa-eye" aria-hidden="true"></i></button>');

        $button.on('click', function () {
            const isPassword = $input.attr('type') === 'password';
            $input.attr('type', isPassword ? 'text' : 'password');
            $(this).attr('aria-label', isPassword ? 'Hide password' : 'Show password');
            $(this).find('i').toggleClass('fa-eye fa-eye-slash');
        });

        $input.after($button);
        $input.data('password-toggle-ready', true);
    });
}


// Permission toggles functionality
$(document).on('click', '.change-status', function () {
    $(this).toggleClass('active');
    var isActive = $(this).hasClass('active');
    var id = $(this).data('this-id');
    var status = 0;

    if (isActive) {
        status = 2; // or 2, depending on your system
    } else {
        status = 1;
    }

    // AJAX request to update status
    $.ajax({
        type: 'POST',
        url: '', // Replace with your actual URL
        data: {
            id: id,
            status: status
        },
        success: function (data) {
            console.log(data);
            alertify.success("Changes saved.", 5);
        },
        error: function (data) {
            console.log(data);
            $(this).toggleClass('active');

            alertify.error("Something went wrong, Please try again.", 5);
        }.bind(this) // Bind 'this' context for error handling
    });
});

//delete row...
$(document).on('click', '.delete-this', function () {
    var id = $(this).data('this-id');
    if (confirm("Do you want to delete this item?")) {
        window.location = "?delete-this=" + id;
        return true;
    } else {
        return false;
    }
});

//prevent video and image from download...
$('video').bind('contextmenu', function () { return false; });
$('img').bind('contextmenu', function () { return false; });

$(document).on('keyup', '.max-chars', function () {
    var maxChars = $(this).data('max'),
        thisVal = $(this).val();

    if (thisVal.length > maxChars) {
        alert("Maximum " + maxChars + " characters are allowed.");
        $(this).val(thisVal.substring(0, maxChars));
        return false;
    }
});

// POS & Tablet UX: auto-select non-empty input values on focus/click/tap so typing replaces them cleanly
(function () {
    const selectableSelector = 'input[type="text"], input[type="number"], input[type="tel"], input[type="email"], input[type="search"], input[type="date"], textarea';

    $(document).on('focus', selectableSelector, function () {
        const el = this;
        if (el.readOnly || el.disabled || $(el).is('[data-no-autoselect]')) {
            return;
        }
        if ($(el).val() !== '') {
            $(el).data('selectOnMouseUp', true);
            setTimeout(function () {
                try {
                    el.select();
                } catch (err) {
                    // Ignore input types that do not support select()
                }
            }, 0);
        }
    });

    $(document).on('mouseup', selectableSelector, function (e) {
        const $el = $(this);
        if ($el.data('selectOnMouseUp')) {
            $el.removeData('selectOnMouseUp');
            e.preventDefault();
        }
    });

    // Enter key advances through standard forms (excluding textareas, tag inputs, and invoice/quick-add forms)
    $(document).on('keydown', 'form:not([data-custom-enter]) input:not([type="hidden"]):not([type="submit"]):not([type="button"]):not([type="file"]):not(.tag-input-field), form:not([data-custom-enter]) select', function (e) {
        if (e.key !== 'Enter') {
            return;
        }
        const $form = $(this).closest('form');
        const formId = $form.attr('id') || '';
        if (formId === 'quickAddCustomerForm' || formId === 'quickAddProductForm') {
            return;
        }
        const $focusables = $form.find('input:not([type="hidden"]):not([type="file"]):not([disabled]):visible, select:not([disabled]):visible, button[type="submit"]:not([disabled]):visible');
        const idx = $focusables.index(this);
        if (idx > -1 && idx + 1 < $focusables.length) {
            const $next = $focusables.eq(idx + 1);
            if (!$next.is('button[type="submit"]')) {
                e.preventDefault();
                $next.focus();
            }
        }
    });
})();